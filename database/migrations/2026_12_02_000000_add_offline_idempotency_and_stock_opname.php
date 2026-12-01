<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->string('idempotency_key', 64)->nullable();
            $table->unique(['created_by', 'idempotency_key'], 'sales_user_idempotency_unique');
        });

        Schema::create('stock_opnames', function (Blueprint $table) {
            $table->id();
            $table->string('document_no')->unique();
            $table->foreignId('location_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('counted_on');
            $table->string('status')->default('pending');
            $table->string('idempotency_key', 64)->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();
            $table->unique(['created_by', 'idempotency_key'], 'opname_user_idempotency_unique');
        });

        Schema::create('stock_opname_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_opname_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->integer('system_quantity');
            $table->unsignedInteger('counted_quantity');
            $table->integer('variance');
            $table->timestamps();
            $table->unique(['stock_opname_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_opname_items');
        Schema::dropIfExists('stock_opnames');

        Schema::table('sales', function (Blueprint $table) {
            $table->dropUnique('sales_user_idempotency_unique');
            $table->dropColumn('idempotency_key');
        });
    }
};
