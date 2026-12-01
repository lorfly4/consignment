<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\Settlement;
use App\Models\SupplierPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SettlementService
{
    public function __construct(
        private readonly DocumentNumber $numbers,
        private readonly AuditTrail $audit,
    ) {}

    public function create(array $data, int $userId): Settlement
    {
        return DB::transaction(function () use ($data, $userId) {
            $sales = Sale::query()
                ->where('status', 'completed')
                ->whereBetween('sold_at', [$data['period_start'].' 00:00:00', $data['period_end'].' 23:59:59'])
                ->whereHas('items', fn ($query) => $query->where('supplier_id', $data['supplier_id'])->whereDoesntHave('settlements'))
                ->with(['items' => fn ($query) => $query->where('supplier_id', $data['supplier_id'])->whereDoesntHave('settlements')])
                ->lockForUpdate()
                ->get();

            if ($sales->isEmpty()) {
                throw ValidationException::withMessages(['supplier_id' => 'Tidak ada penjualan valid yang belum diselesaikan pada periode ini.']);
            }

            $salesTotal = $sales->sum(fn ($sale) => $sale->items->sum(fn ($item) => $item->unit_price * $item->quantity));
            $commissionTotal = $sales->sum(fn ($sale) => $sale->items->sum('commission_amount'));
            $settlementReturns = DB::table('returns')
                ->where('supplier_id', $data['supplier_id'])
                ->where('type', 'supplier_return')
                ->where('status', 'approved')
                ->whereBetween('created_at', [$data['period_start'].' 00:00:00', $data['period_end'].' 23:59:59'])
                ->whereNotIn('id', DB::table('settlement_returns')->select('return_id'))
                ->get(['id', 'total_amount']);
            $returnsTotal = $settlementReturns->sum('total_amount');
            $amountDue = max(0, $salesTotal - $commissionTotal - $returnsTotal);

            $settlement = Settlement::create([
                'document_no' => $this->numbers->next('SET'),
                'supplier_id' => $data['supplier_id'],
                'created_by' => $userId,
                'period_start' => $data['period_start'],
                'period_end' => $data['period_end'],
                'sales_total' => $salesTotal,
                'commission_total' => $commissionTotal,
                'returns_total' => $returnsTotal,
                'amount_due' => $amountDue,
                'status' => 'pending_approval',
            ]);

            foreach ($sales as $sale) {
                $settlement->saleItems()->attach($sale->items->pluck('id')->all());
            }
            if ($settlementReturns->isNotEmpty()) {
                DB::table('settlement_returns')->insert(
                    $settlementReturns->map(fn ($return) => ['settlement_id' => $settlement->id, 'return_id' => $return->id])->all(),
                );
            }
            $this->audit->record('created', $settlement, null, $settlement->toArray());

            return $settlement;
        });
    }

    public function approve(Settlement $settlement): void
    {
        DB::transaction(function () use ($settlement) {
            $locked = Settlement::query()->whereKey($settlement->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending_approval') {
                throw ValidationException::withMessages(['settlement' => 'Settlement tidak lagi menunggu persetujuan.']);
            }
            $before = $locked->toArray();
            $locked->update(['status' => $locked->amount_due === 0 ? 'paid' : 'approved']);
            $this->audit->record('approved', $locked, $before, $locked->fresh()->toArray());
        });
    }

    public function pay(Settlement $settlement, array $data, int $userId): SupplierPayment
    {
        return DB::transaction(function () use ($settlement, $data, $userId) {
            $locked = Settlement::query()->whereKey($settlement->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, ['approved', 'partially_paid'], true)) {
                throw ValidationException::withMessages(['settlement' => 'Pembayaran hanya dapat dicatat untuk settlement yang disetujui.']);
            }

            $remaining = $locked->amount_due - $locked->amount_paid;
            $reserved = SupplierPayment::query()
                ->where('settlement_id', $locked->id)
                ->where('status', 'pending_approval')
                ->sum('amount');
            $remaining -= $reserved;
            if ((int) $data['amount'] > $remaining) {
                throw ValidationException::withMessages([
                    'amount' => 'Pembayaran melebihi sisa tagihan sebesar Rp '.number_format($remaining, 0, ',', '.').'.',
                ]);
            }

            $payment = SupplierPayment::create([
                'document_no' => $this->numbers->next('PAY'),
                'settlement_id' => $locked->id,
                'created_by' => $userId,
                'amount' => $data['amount'],
                'method' => $data['method'],
                'reference' => $data['reference'] ?? null,
                'paid_at' => $data['paid_at'],
                'status' => 'pending_approval',
            ]);
            $this->audit->record('payment_pending_approval', $payment, null, $payment->toArray());

            return $payment;
        });
    }

    public function approvePayment(SupplierPayment $payment, int $approverId): void
    {
        DB::transaction(function () use ($payment, $approverId) {
            $lockedPayment = SupplierPayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($lockedPayment->status !== 'pending_approval') {
                throw ValidationException::withMessages(['payment' => 'Pembayaran ini tidak lagi menunggu persetujuan.']);
            }

            $settlement = Settlement::query()->whereKey($lockedPayment->settlement_id)->lockForUpdate()->firstOrFail();
            $remaining = $settlement->amount_due - $settlement->amount_paid;
            if ($lockedPayment->amount > $remaining) {
                throw ValidationException::withMessages(['payment' => 'Sisa settlement berubah; pembayaran tidak dapat disetujui.']);
            }

            $paymentBefore = $lockedPayment->toArray();
            $settlementBefore = $settlement->toArray();
            $lockedPayment->update(['status' => 'approved', 'approved_by' => $approverId]);
            $paid = $settlement->amount_paid + $lockedPayment->amount;
            $settlement->update([
                'amount_paid' => $paid,
                'status' => $paid === $settlement->amount_due ? 'paid' : 'partially_paid',
            ]);
            $this->audit->record('payment_approved', $lockedPayment, $paymentBefore, $lockedPayment->fresh()->toArray());
            $this->audit->record('payment_recorded', $settlement, $settlementBefore, $settlement->fresh()->toArray());
        });
    }
}
