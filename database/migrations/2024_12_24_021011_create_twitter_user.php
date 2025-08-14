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
        Schema::create('twitter_user', function (Blueprint $table) {
            $table->id();
            $table->string('twitter_id')->unique();
            $table->string('name');
            $table->string('nickname');
            $table->string('avatar');
            $table->string('email')->nullable();
            $table->string('token');
            $table->string('refresh_token');
            $table->integer('expires_in');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('twitter_user');
    }
};
