<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('table_id')->constrained('restaurant_tables')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('name');                                   // যার নামে বুকিং
            $table->string('phone', 30);
            $table->unsignedSmallInteger('guests');
            $table->dateTime('reserved_at');
            $table->string('status', 20)->default('booked');          // booked / seated / completed / cancelled / no_show
            $table->string('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['table_id', 'reserved_at']);
            $table->index('reserved_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
