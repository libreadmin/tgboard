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
        Schema::create('task_group_message_export', function (Blueprint $table) {
            $table->id();
            $table->string('account_id')->default('');
            $table->string('dialog_id')->default('');
            $table->unsignedBigInteger('process_id')->default(0);
            $table->unsignedTinyInteger('process_status')->default(0);
            $table->timestamp('start_time')->nullable();
            $table->timestamp('end_time')->nullable();
            $table->integer('execute_time')->default(0);
            $table->string('file_path')->default('');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_group_message_export');
    }
};
