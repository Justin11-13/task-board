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
        Schema::create('tasks', function (Blueprint $table) {
            $table->id(); //task的唯一标识符，自动递增
            $table->string('title', 100); // task的标题最长字数100
            $table->text('description')->nullable(); // 描述可为空
            $table->string('status', 20)->default('todo')->index(); // task的状态，默认值为'todo'，并创建索引以提高查询性能
            //SQLite 不支持enum类型所以用string来代替
            //题目要求date而已， 然后预防time zone问题，所以直接使用date而已
            $table->date('due_date')->nullable(); 
            $table->timestamps(); //时间戳用于记录updated_at和created_at的时间
        });
    }

    /**
     * Reverse the migrations.回滚
     */
    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
