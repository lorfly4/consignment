<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class DocumentNumber
{
    public function next(string $type): string
    {
        $period = now()->format('Ym');

        DB::table('document_sequences')->insertOrIgnore([
            'document_type' => $type,
            'period' => $period,
            'last_number' => 0,
        ]);
        $sequence = DB::table('document_sequences')
            ->where('document_type', $type)
            ->where('period', $period)
            ->lockForUpdate()
            ->firstOrFail();

        $number = $sequence->last_number + 1;

        DB::table('document_sequences')
            ->where('id', $sequence->id)
            ->update(['last_number' => $number]);

        return sprintf('%s-%s-%04d', strtoupper($type), $period, $number);
    }
}
