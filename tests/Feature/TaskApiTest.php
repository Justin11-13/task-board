<?php

namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    // ---------- 新增 ----------

    public function test_it_creates_a_task_with_valid_data(): void
    {
        // 动作：送出新增任务的请求
        $response = $this->postJson('/api/tasks', [
            'title' => 'Write report',
            'due_date' => '2030-01-15',
        ]);

        // 检查：状态码 201，返回的资料正确，没传 status 时默认是 todo
        $response->assertCreated()
            ->assertJsonPath('title', 'Write report')
            ->assertJsonPath('status', 'todo')
            ->assertJsonPath('due_date', '2030-01-15');

        // 检查：数据库里真的有这个任务
        $this->assertDatabaseHas('tasks', ['title' => 'Write report']);
    }

    // ---------- 校验 ----------

    public function test_it_rejects_a_missing_or_blank_title(): void
    {
        $this->postJson('/api/tasks', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');

        $this->postJson('/api/tasks', ['title' => '   '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_it_rejects_a_title_longer_than_100_characters(): void
    {
        $this->postJson('/api/tasks', ['title' => str_repeat('a', 101)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');

        // 刚好 100 个字是可以的
        $this->postJson('/api/tasks', ['title' => str_repeat('a', 100)])
            ->assertCreated();
    }

    public function test_it_rejects_an_unknown_status(): void
    {
        $this->postJson('/api/tasks', ['title' => 'Task', 'status' => 'finished'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_it_rejects_a_badly_formatted_due_date(): void
    {
        $this->postJson('/api/tasks', ['title' => 'Task', 'due_date' => '31/12/2030'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('due_date');
    }

    // ---------- 列出 + 筛选 ----------

    public function test_it_lists_tasks_and_filters_by_status(): void
    {
        Task::factory()->create(['title' => 'First', 'status' => 'todo']);
        Task::factory()->create(['title' => 'Second', 'status' => 'done']);

        $this->getJson('/api/tasks')
            ->assertOk()
            ->assertJsonCount(2);

        $this->getJson('/api/tasks?status=done')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.title', 'Second');
    }

    // ---------- 修改 ----------

    public function test_it_updates_only_the_fields_that_are_sent(): void
    {
        $task = Task::factory()->create(['title' => 'Original title', 'status' => 'todo']);

        $this->patchJson("/api/tasks/{$task->id}", ['status' => 'in_progress'])
            ->assertOk()
            ->assertJsonPath('status', 'in_progress')
            ->assertJsonPath('title', 'Original title');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Original title',
            'status' => 'in_progress',
        ]);
    }

    public function test_it_rejects_changing_the_title_to_blank(): void
    {
        $task = Task::factory()->create(['title' => 'Keep me']);

        $this->patchJson("/api/tasks/{$task->id}", ['title' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'Keep me']);
    }

    // ---------- 删除 ----------

    public function test_it_deletes_a_task(): void
    {
        $task = Task::factory()->create();

        $this->deleteJson("/api/tasks/{$task->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    // ---------- 找不到 ----------

    public function test_it_returns_404_for_a_task_that_does_not_exist(): void
    {
        $this->patchJson('/api/tasks/999', ['status' => 'done'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'Task not found.']);

        $this->deleteJson('/api/tasks/999')
            ->assertNotFound();
    }

    // ---------- 逾期判断 ----------

    public function test_a_task_is_overdue_only_when_past_due_and_not_done(): void
    {
        $yesterday = today()->subDay()->toDateString();
        $today = today()->toDateString();

        // 昨天到期、还没完成 → 逾期
        $this->assertTrue(Task::factory()->make(['due_date' => $yesterday, 'status' => 'todo'])->is_overdue);

        // 昨天到期、但已经完成 → 不算逾期
        $this->assertFalse(Task::factory()->make(['due_date' => $yesterday, 'status' => 'done'])->is_overdue);

        // 今天到期 → 今天还没过完，不算逾期
        $this->assertFalse(Task::factory()->make(['due_date' => $today, 'status' => 'todo'])->is_overdue);

        // 没有截止日期 → 永远不会逾期
        $this->assertFalse(Task::factory()->make(['due_date' => null, 'status' => 'todo'])->is_overdue);
    }

    public function test_the_api_includes_is_overdue_in_the_response(): void
    {
        Task::factory()->create(['due_date' => today()->subDay()->toDateString()]);

        $this->getJson('/api/tasks')
            ->assertOk()
            ->assertJsonPath('0.is_overdue', true);
    }
}