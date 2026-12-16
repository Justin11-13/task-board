<?php

namespace App\Http\Controllers;

use Illuminate\Validation\Rule;
use App\Models\Task; // 导入 Task Model，用于操作数据库
use Illuminate\Http\Request; // 导入 Request 类，用于获取客户端请求数据

class TaskController extends Controller
{
    // GET /api/tasks：获取任务列表(全部任务或按状态筛选)
    public function index(Request $request)
    {
        // 创建查询对象，暂时不执行 SQL
        $query = Task::query();

        // 判断 Request 是否提供了非空的 status
        if ($request->filled('status')) {

            // 获取 URL 中的 status 值，并添加查询条件
            $query->where('status', $request->query('status'));
        }

        // 根据 ID 升序排列，执行查询并返回结果
        return $query->orderBy('id')->get();
    }

    // POST /api/tasks：新增一个任务
    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'], //SQLite不会自动限制长度，所以这里也要限制
            'description' => ['nullable', 'string'],
            'status' => ['sometimes', Rule::in(Task::STATUSES)], 
            //sometimes 表示 status 字段是可选的，如果提供了就必须在 Task::STATUSES 中，否则验证失败
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            // 可以空但是填的话格式要跟着date_format:Y-m-d 表示 due_date 必须是 YYYY-MM-DD 格式的日期字符串，如果提供了就必须符合这个格式，否则验证失败
        ]);

        $task = Task::create($data);

        return response()->json($task, 201); // 返回新创建的任务对象，并设置 HTTP 状态码为 201（Created）
    }

    // PATCH /api/tasks/{task}：修改任务，只改有传过来的字段
    public function update(Request $request, Task $task)
    {
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'status' => ['sometimes', Rule::in(Task::STATUSES)],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $task->update($data);

        return response()->json($task); 
        // 返回更新后的任务对象，HTTP 状态码默认为 200（OK）
    }

    // DELETE /api/tasks/{task}：删除任务
    public function destroy(Task $task)
    {
        $task->delete();

        return response()->noContent();
    }

    // GET /api/tasks/{task}：获取单个任务
    public function show(Task $task)
    {
        return response()->json($task);             
    }
}