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
        Schema::table('task_group_chat_file', function (Blueprint $table) {
            $table->softDeletes();
        });
        Schema::table('task_group_invite_file', function (Blueprint $table) {
            $table->softDeletes();
        });
        Schema::table('account', function (Blueprint $table) {
            $table->softDeletes();
        });
        Schema::table('bot', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('task_group_chat_file', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
        Schema::table('task_group_invite_file', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
        Schema::table('account', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
        Schema::table('bot', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
