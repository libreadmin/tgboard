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
            $table->unsignedInteger('interval_start')->comment("执行时间间隔时间")->after('group');;
            $table->unsignedInteger('interval_end')->comment("执行时间间隔时间")->after('interval_start');;
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('task_group_chat_file', function (Blueprint $table) {
            $table->dropColumn('interval_start');
            $table->dropColumn('interval_end');
        });
    }
};
