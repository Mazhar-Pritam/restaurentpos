<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('web_account_id')->constrained('web_accounts')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();   // পেমেন্ট সফল হলে তবেই অর্ডার তৈরি হয়
            $table->string('tran_id', 40)->unique();            // আমাদের লেনদেন নম্বর (অনুমান করা যায় না এমন)
            $table->decimal('amount', 12, 2);                   // যে অঙ্ক চাওয়া হয়েছিল
            $table->string('status', 20)->default('pending');   // pending | paid | failed | cancelled | needs_review | refunded
            $table->json('payload');                            // চেকআউটের যাচাই-করা তথ্য (আইটেম, ঠিকানা, কুপন...)
            $table->string('val_id', 80)->nullable();
            $table->string('bank_tran_id', 80)->nullable();
            $table->string('card_type', 60)->nullable();        // যেমন BKASH-BKash, VISA-Brac bank
            $table->string('failure_reason', 255)->nullable();
            $table->string('admin_note', 255)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('web_payments');
    }
};
