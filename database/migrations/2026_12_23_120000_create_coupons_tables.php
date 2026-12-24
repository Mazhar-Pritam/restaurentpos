<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();                       // WELCOME10 (সবসময় বড় হাতের)
            $table->string('description', 120)->nullable();
            $table->string('type', 10);                                 // percent | fixed
            $table->decimal('value', 10, 2);                            // ১০ (%) অথবা ৫০ (৳)
            $table->decimal('min_order', 10, 2)->default(0);            // খাবারের সাবটোটালের ন্যূনতম অঙ্ক
            $table->decimal('max_discount', 10, 2)->nullable();         // % কুপনে সর্বোচ্চ ছাড় (৳)
            $table->string('applies_to', 10)->default('any');           // any | delivery | takeaway
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->unsignedInteger('usage_limit')->nullable();         // মোট কতবার (ফাঁকা = সীমাহীন)
            $table->unsignedSmallInteger('per_user_limit')->nullable()->default(1); // জনপ্রতি কতবার
            $table->boolean('first_order_only')->default(false);        // শুধু প্রথম ওয়েব অর্ডারে
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('coupon_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained('coupons')->restrictOnDelete();
            $table->foreignId('web_account_id')->nullable()->constrained('web_accounts')->nullOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->decimal('amount', 10, 2);                           // ওই অর্ডারে আসলে কত ছাড় হয়েছে
            $table->timestamps();

            $table->index(['coupon_id', 'web_account_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('coupon_code', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('coupon_code'));
        Schema::dropIfExists('coupon_redemptions');
        Schema::dropIfExists('coupons');
    }
};
