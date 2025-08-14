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
            $table->unsignedTinyInteger('start_hour')->default(0)->comment("执行时间范围, 开始时间")->after('account_ids');
            $table->unsignedTinyInteger('end_hour')->default(24)->comment("执行时间范围，结束时间")->after('start_hour');
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('task_group_chat_file', function (Blueprint $table) {
            $table->dropColumn('start_hour');
            $table->dropColumn('end_hour');
        });
    }
};
