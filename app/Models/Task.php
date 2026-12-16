<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Task extends Model
{
    /** @use HasFactory<\Database\Factories\TaskFactory> */
    use HasFactory;

    // 任务只能是这 3 种状态，其他地方都从这里拿，不要自己再写一遍
    public const STATUSES = ['todo', 'in_progress', 'done'];
    
    // 如果没有用fillable属性，Laravel会默认使用guarded属性来保护模型的属性不被批量赋值。
    // 为了确保模型的安全性，我们可以使用fillable属性来指定哪些属性是可以被批量赋值的。
    // $task = new Task; 怎样一个一个填就不会
    protected $fillable = [
        'title',
        'description',
        'status',
        'due_date',
    ];

    // 设置默认属性值
    protected $attributes = [
        'status' => 'todo', // 默认值为'todo'
    ];

    protected $appends = ['is_overdue']; 
    // 让 is_overdue 也能出现在 JSON 里,要不然在前端就看不到这个字段了

    // 从数据库读出来时，自动把 due_date 从文字变成日期对象
    // 'date:Y-m-d' 表示返回 JSON 时格式是 2026-12-20（只要日期，不要时间）
    protected function casts(): array
    {
        return [
            'due_date' => 'date:Y-m-d',
        ];
    }

    // 「假字段」is_overdue：数据库里没有，每次读取时当场算
    // 逾期 = 有截止日期 + 还没完成 + 截止日期早于今天
    //可在php artisan tinker中测试= $taslk = App\Models\Task::find(1); $task->is_overdue;
    protected function isOverdue(): Attribute
    {
        return Attribute::get( 
        //get() 方法用于定义一个访问器，读取到is_overdue属性时会执行这个函数，
        //返回值就是is_overdue的值，然后执行后面（）的内容
            fn () => $this->due_date !== null //截止日期不为空
            && $this->status !== 'done' //状态不是done
            && $this->due_date->lt(today())); 
            //lt() （less than）方法用于比较两个日期，判断当前任务的截止日期是否早于今天
            //lt()是Carbon类提供的一个方法，用于比较两个日期时间对象的大小关系。
    }
}
