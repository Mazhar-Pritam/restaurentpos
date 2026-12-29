<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_password_resets', function (Blueprint $table) {
            $table->id();
            $table->string('email', 150)->index();
            $table->string('token_hash', 64);          // আসল টোকেন শুধু ইমেইলের লিংকে; এখানে শুধু hash
            $table->timestamp('expires_at');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('web_password_resets');
    }
};
