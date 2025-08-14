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
        Schema::table('task_group_chat_record', function (Blueprint $table) {
            $table->text('error')->nullable()->after('content');;
        });
        Schema::table('task_group_invite_file_item', function (Blueprint $table) {
            $table->text('error')->nullable()->after('status');;
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('task_group_chat_record', function (Blueprint $table) {
            $table->dropColumn('error');
        });
        Schema::table('task_group_invite_file_item', function (Blueprint $table) {
            $table->dropColumn('error');
        });
    }
};
