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
        Schema::create('task_group_chat_file', function (Blueprint $table) {
            $table->id();
            $table->char('md5');
            $table->unsignedBigInteger('size')->default(0)->comment("文件大小");
            $table->string('name')->default('')->comment("文件名");
            $table->string('path')->default('')->comment("文件路径");
            $table->string('mime')->default('')->comment("文件类型");
            $table->string('group')->default('');
            $table->json('account_ids');
            $table->unsignedBigInteger('process_id')->default(0);
            $table->unsignedTinyInteger('process_status')->default(0);
            $table->timestamp('start_time')->nullable();
            $table->timestamp('end_time')->nullable();
            $table->integer('execute_time')->default(0);
            $table->timestamps();
        });

        Schema::create('task_group_chat_record', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('file_id');
            $table->unsignedBigInteger('account_id');
            $table->unsignedTinyInteger('message_type');
            $table->unsignedTinyInteger('is_send');
            $table->timestamp('send_time')->nullable();
            $table->text('content');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_group_chat_file');
        Schema::dropIfExists('task_group_chat_record');
    }
};
