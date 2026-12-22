<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ওয়েবসাইটের কাস্টমার অ্যাকাউন্ট (স্টাফ users টেবিল থেকে আলাদা, তাই পারমিশন গুলিয়ে যায় না)
        Schema::create('web_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 20)->unique();
            $table->string('email')->nullable()->unique();
            $table->string('password');
            $table->string('address', 255)->nullable();
            $table->timestamps();
        });

        // লগইন টোকেন (hash করে রাখা হয়); একাধিক ডিভাইসে লগইন চলবে
        Schema::create('web_account_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('web_account_id')->constrained('web_accounts')->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('source', 10)->default('pos')->after('order_no');          // pos / web
            $table->foreignId('web_account_id')->nullable()->after('customer_id')
                ->constrained('web_accounts')->nullOnDelete();
            $table->string('customer_name')->nullable();
            $table->string('delivery_phone', 20)->nullable();
            $table->string('delivery_address', 255)->nullable();
            $table->decimal('delivery_fee', 10, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('web_account_id');
            $table->dropColumn(['source', 'customer_name', 'delivery_phone', 'delivery_address', 'delivery_fee']);
        });
        Schema::dropIfExists('web_account_tokens');
        Schema::dropIfExists('web_accounts');
    }
};
