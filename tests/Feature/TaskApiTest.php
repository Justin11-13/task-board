<?php

namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;
    // 每个test使用独立的数据库状态，避免之前test的数据影响其他test

    public function test_it_creates_a_task_with_valid_data(): void
    {
        $response = $this->postJson('/api/tasks', [
            'title' => 'Write report',
            'due_date' => '2030-01-15',
        ]);
        // 模拟Frontend发送POST request给API，不需要通过browser操作
        // 没有传入status，用来测试Backend的default status

        $response->assertCreated()
            ->assertJsonPath('title', 'Write report')
            ->assertJsonPath('status', 'todo')
            ->assertJsonPath('due_date', '2030-01-15');
        // assertCreated检查HTTP status code是不是201
        // assertJsonPath检查response里面指定field的value是否正确

        $this->assertDatabaseHas('tasks', ['title' => 'Write report']);
        // 检查数据库里面是否真的有这个task，而不只是API返回成功
    }

    public function test_it_rejects_a_missing_or_blank_title(): void
    {
        $this->postJson('/api/tasks', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');
        // 测试没有传入title的情况
        // assertUnprocessable检查HTTP status code是不是422
        // assertJsonValidationErrors检查指定field是否有validation error

        $this->postJson('/api/tasks', ['title' => '   '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');
        // 测试user只输入空格的情况

        $this->assertDatabaseCount('tasks', 0);
        // 确保validation失败后没有任何task被储存进database
    }

    public function test_it_rejects_a_title_longer_than_100_characters(): void
    {
        $this->postJson('/api/tasks', ['title' => str_repeat('a', 101)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');
        // str_repeat将字符a重复101次，测试超过maximum length的情况

        $this->postJson('/api/tasks', ['title' => str_repeat('a', 100)])
            ->assertCreated();
        // 测试刚好100个characters是否可以成功新增（Boundary Testing）
    }

    public function test_it_rejects_an_unknown_status(): void
    {
        $this->postJson('/api/tasks', ['title' => 'Task', 'status' => 'finished'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
        // finished不属于允许的status，确保Backend会reject invalid status
    }

    public function test_it_rejects_a_badly_formatted_due_date(): void
    {
        $this->postJson('/api/tasks', ['title' => 'Task', 'due_date' => '31/12/2030'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('due_date');
        // Backend只接受Y-m-d的日期格式，所以这个date format应该被reject
    }

    public function test_it_lists_tasks_and_filters_by_status(): void
    {
        Task::factory()->create(['title' => 'First', 'status' => 'todo']);
        Task::factory()->create(['title' => 'Second', 'status' => 'done']);
        // 使用factory生成testing data并直接储存进database
        // 不需要通过POST request来准备test data

        $this->getJson('/api/tasks')
            ->assertOk()
            ->assertJsonCount(2);
        // assertOk检查HTTP status code是不是200
        // assertJsonCount检查response里面是否有两个tasks

        $this->getJson('/api/tasks?status=done')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.title', 'Second');
        // 通过query parameter筛选status为done的task
        // 0.title代表response array里面第一个task的title
    }

    public function test_it_updates_only_the_fields_that_are_sent(): void
    {
        $task = Task::factory()->create(['title' => 'Original title', 'status' => 'todo']);

        $this->patchJson("/api/tasks/{$task->id}", ['status' => 'in_progress'])
            ->assertOk()
            ->assertJsonPath('status', 'in_progress')
            ->assertJsonPath('title', 'Original title');
        // PATCH只传入status，测试没有传入的title是否保持不变
        // {$task->id}将task id加入API URL

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Original title',
            'status' => 'in_progress',
        ]);
        // 确保database里面的status已经更新，但title没有被修改
    }

    public function test_it_rejects_changing_the_title_to_blank(): void
    {
        $task = Task::factory()->create(['title' => 'Keep me']);

        $this->patchJson("/api/tasks/{$task->id}", ['title' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('title');
        // 确保编辑task时也需要通过title validation

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'Keep me']);
        // validation失败后，database里面原本的title应该保持不变
    }

    public function test_it_deletes_a_task(): void
    {
        $task = Task::factory()->create();

        $this->deleteJson("/api/tasks/{$task->id}")
            ->assertNoContent();
        // assertNoContent检查HTTP status code是不是204，而且没有response body

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
        // 检查指定id的task是否真的已经从database删除
    }

    public function test_it_returns_404_for_a_task_that_does_not_exist(): void
    {
        $this->patchJson('/api/tasks/999', ['status' => 'done'])
            ->assertNotFound()
            ->assertExactJson(['message' => 'Task not found.']);
        // 尝试修改不存在的task
        // assertNotFound检查HTTP status code是不是404
        // assertExactJson检查整个JSON response是否完全符合预期

        $this->deleteJson('/api/tasks/999')
            ->assertNotFound();
        // 删除不存在的task也应该返回404
    }

    public function test_a_task_is_overdue_only_when_past_due_and_not_done(): void
    {
        $yesterday = today()->subDay()->toDateString();
        $today = today()->toDateString();
        // 使用Carbon取得昨天和今天的日期，并转换成Y-m-d格式
        // 不使用固定日期，避免以后运行test时日期已经不适用

        $this->assertTrue(Task::factory()->make(['due_date' => $yesterday, 'status' => 'todo'])->is_overdue);
        // make()只创建model object，不会储存进database
        // 昨天到期而且还没完成，所以is_overdue应该是true

        $this->assertFalse(Task::factory()->make(['due_date' => $yesterday, 'status' => 'done'])->is_overdue);
        // 虽然已经超过due date，但是task已经完成，所以不算overdue

        $this->assertFalse(Task::factory()->make(['due_date' => $today, 'status' => 'todo'])->is_overdue);
        // 今天到期不算overdue，因为今天还没有结束

        $this->assertFalse(Task::factory()->make(['due_date' => null, 'status' => 'todo'])->is_overdue);
        // 没有due date的task不会overdue
    }

    public function test_the_api_includes_is_overdue_in_the_response(): void
    {
        Task::factory()->create(['due_date' => today()->subDay()->toDateString()]);

        $this->getJson('/api/tasks')
            ->assertOk()
            ->assertJsonPath('0.is_overdue', true);
        // 确保Backend计算的is_overdue有包含在JSON response里面
        // Frontend才能根据这个value决定是否显示overdue的CSS样式
    }
}