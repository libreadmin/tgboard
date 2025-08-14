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
        Schema::create('task_group_invite_file', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('interval_start')->comment("执行时间间隔时间");
            $table->unsignedInteger('interval_end')->comment("执行时间间隔时间");
            $table->char('md5');
            $table->unsignedBigInteger('size')->default(0)->comment("文件大小");
            $table->string('name')->default('')->comment("文件名");
            $table->string('path')->default('')->comment("文件路径");
            $table->string('mime')->default('')->comment("文件类型");
            $table->string('group')->default('');
            $table->json('account_ids');
            $table->unsignedBigInteger('process_id')->default(0);
            $table->unsignedTinyInteger('process_status')->default(0);
            $table->unsignedTinyInteger('start_hour')->default(0)->comment("执行时间范围, 开始时间");
            $table->unsignedTinyInteger('end_hour')->default(24)->comment("执行时间范围，结束时间");
            $table->timestamp('start_time')->nullable();
            $table->timestamp('end_time')->nullable();
            $table->integer('execute_time')->default(0);
            $table->timestamps();
        });

        Schema::create('task_group_invite_file_item', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('file_id');
            $table->unsignedBigInteger('account_id');
            $table->string('invite_account')->comment("被邀请人");
            $table->unsignedTinyInteger('status')->default(0);
            $table->timestamp('run_time')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_group_invite_file');
        Schema::dropIfExists('task_group_invite_file_item');
    }
};
