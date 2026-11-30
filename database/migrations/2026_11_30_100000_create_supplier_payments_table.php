<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_no')->nullable()->unique();           // PAY-00001
            $table->foreignId('purchase_id')->constrained('purchases')->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('method', 20);                                  // cash / bank / bkash ...
            $table->date('paid_on');
            $table->string('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index('paid_on');
        });

        // ক্যাশ রেজিস্টার: সাপ্লায়ারকে ড্রয়ার থেকে নগদ দেওয়া টাকা
        Schema::table('cash_register_sessions', function (Blueprint $table) {
            $table->decimal('cash_supplier_payments', 12, 2)->nullable()->after('cash_expenses');
        });
    }

    public function down(): void
    {
        Schema::table('cash_register_sessions', function (Blueprint $table) {
            $table->dropColumn('cash_supplier_payments');
        });

        Schema::dropIfExists('supplier_payments');
    }
};
