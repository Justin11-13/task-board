<?php

namespace Database\Factories;

use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */

    //factory() 方法是 Laravel 提供的一个全局辅助函数，用于生成模型工厂实例。
    //factory() = 自动造加任务来做测试
    //通过工厂实例，我们可以方便地创建模型对象，并为其生成随机数据
    public function definition(): array
    {
            return [
            'title' => fake()->sentence(4),                    // 随机一句英文，大约 4 个词
            'description' => fake()->optional()->paragraph(),  // 有时有一段文字，有时是 null
            'status' => 'todo',
            'due_date' => null,
        ];
    }
}
