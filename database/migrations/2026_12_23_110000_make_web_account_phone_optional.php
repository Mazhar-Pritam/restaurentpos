<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ইমেইল দিয়েও অ্যাকাউন্ট খোলা যাবে, তাই ফোন এখন ফাঁকা থাকতে পারে (unique থাকে)
        Schema::table('web_accounts', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('web_accounts', function (Blueprint $table) {
            $table->string('phone', 20)->nullable(false)->change();
        });
    }
};
