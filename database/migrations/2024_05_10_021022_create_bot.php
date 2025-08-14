<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bot', function (Blueprint $table) {
            $table->comment("Telegram bot created from @BotFather");
            $table->id();
            $table->bigInteger('bot_id');
            $table->string('token');
            $table->string('first_name');
            $table->string('username');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态 0 停用 1 正常');
            $table->unique('token');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bot');
    }
};
