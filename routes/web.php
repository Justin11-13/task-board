<?php

use App\Models\Task;
use Illuminate\Support\Facades\Route;

// 首页：任务看板
Route::get('/', function () {
    return view('board', ['statuses' => Task::STATUSES]);
});