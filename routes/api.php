<?php

use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route; 
//Laravel 提供的 Route 类，用于定义路由规则和处理请求

    // 当收到 GET /api/tasks 请求
    //会去 TaskController 的 index 方法来处理请求
    Route::get('/tasks', [TaskController::class, 'index']);

    // 当收到 POST /api/tasks 请求
    //会去 TaskController 的 store 方法来处理请求
    Route::post('/tasks', [TaskController::class, 'store']);

    // 当收到 PATCH /api/tasks/{task} 请求
    //会去 TaskController 的 update 方法来处理请求
    Route::patch('/tasks/{task}', [TaskController::class, 'update']);

    // 当收到 DELETE /api/tasks/{task} 请求
    //会去 TaskController 的 destroy 方法来处理请求
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy']);

    // 当收到 GET /api/tasks/{task} 请求
    //会去 TaskController 的 show 方法来处理请求
    Route::get('/tasks/{task}', [TaskController::class, 'show']);