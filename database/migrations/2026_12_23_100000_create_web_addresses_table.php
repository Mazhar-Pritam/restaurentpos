<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // কাস্টমারের সেভ করা ডেলিভারি ঠিকানা (Home, Office ...)
        Schema::create('web_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('web_account_id')->constrained('web_accounts')->cascadeOnDelete();
            $table->string('label', 30);
            $table->string('phone', 20);
            $table->foreignId('delivery_zone_id')->nullable()->constrained('delivery_zones')->nullOnDelete();
            $table->string('address', 150);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('web_addresses');
    }
};
