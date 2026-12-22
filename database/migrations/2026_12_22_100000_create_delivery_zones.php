<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_zones', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->decimal('fee', 10, 2)->default(0);                 // এই এলাকার ডেলিভারি চার্জ
            $table->decimal('min_order', 10, 2)->default(0);           // ন্যূনতম অর্ডার (খাবারের সাবটোটাল)
            $table->decimal('free_over', 10, 2)->nullable();           // এর বেশি অর্ডারে ডেলিভারি ফ্রি (ফাঁকা = কখনো না)
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('delivery_zone', 80)->nullable();           // অর্ডারের সময়ের জোনের নাম (পরে বদলালেও ঠিক থাকে)
        });

        // ওয়েবসাইট থেকে করা রিজার্ভেশন কোন অ্যাকাউন্টের তা জানতে
        if (Schema::hasTable('reservations')) {
            Schema::table('reservations', function (Blueprint $table) {
                $table->foreignId('web_account_id')->nullable()->constrained('web_accounts')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('reservations') && Schema::hasColumn('reservations', 'web_account_id')) {
            Schema::table('reservations', fn (Blueprint $t) => $t->dropConstrainedForeignId('web_account_id'));
        }
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('delivery_zone'));
        Schema::dropIfExists('delivery_zones');
    }
};
