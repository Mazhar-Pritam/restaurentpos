<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_register_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('status', 10)->default('open');                 // open / closed
            $table->dateTime('opened_at');
            $table->decimal('opening_cash', 12, 2);
            $table->foreignId('opened_by')->nullable()->constrained('users')->nullOnDelete();

            // বন্ধ করার সময় এখানে হিসাব জমা রাখা হয় (পরে বদলায় না)
            $table->dateTime('closed_at')->nullable();
            $table->decimal('cash_sales', 12, 2)->nullable();
            $table->decimal('cash_refunds', 12, 2)->nullable();
            $table->decimal('cash_expenses', 12, 2)->nullable();
            $table->decimal('expected_cash', 12, 2)->nullable();
            $table->decimal('counted_cash', 12, 2)->nullable();
            $table->decimal('difference', 12, 2)->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('note')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('opened_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_register_sessions');
    }
};
