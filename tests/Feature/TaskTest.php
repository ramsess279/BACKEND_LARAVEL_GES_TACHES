<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Category;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    private $user;
    private $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->token = JWTAuth::fromUser($this->user);
    }

    /** @test */
    public function user_can_list_their_tasks()
    {
        Task::factory()->count(3)->create(['user_id' => $this->user->id]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/tasks');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'success',
                     'data' => [
                         'data' => [
                             '*' => ['id', 'title', 'status', 'user_id']
                         ]
                     ]
                 ])
                 ->assertJson(['success' => true]);
    }

    /** @test */
    public function user_can_filter_tasks_by_status()
    {
        Task::factory()->create(['user_id' => $this->user->id, 'status' => TaskStatus::TODO]);
        Task::factory()->create(['user_id' => $this->user->id, 'status' => TaskStatus::DONE]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/tasks?status=todo');

        $response->assertStatus(200)
                 ->assertJsonCount(1, 'data.data');
    }

    /** @test */
    public function user_can_filter_tasks_by_category()
    {
        $category = Category::factory()->create(['user_id' => $this->user->id]);
        Task::factory()->create(['user_id' => $this->user->id, 'category_id' => $category->id]);
        Task::factory()->create(['user_id' => $this->user->id, 'category_id' => null]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/tasks?category_id=' . $category->id);

        $response->assertStatus(200)
                 ->assertJsonCount(1, 'data.data');
    }

    /** @test */
    public function user_can_create_task()
    {
        $data = [
            'title' => 'Test Task',
            'description' => 'Description',
            'status' => TaskStatus::TODO->value,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/tasks', $data);

        $response->assertStatus(201)
                 ->assertJson([
                     'success' => true,
                     'data' => [
                         'title' => 'Test Task',
                         'user_id' => $this->user->id,
                     ],
                 ]);

        $this->assertDatabaseHas('tasks', [
            'title' => 'Test Task',
            'user_id' => $this->user->id,
        ]);
    }

    /** @test */
    public function user_can_create_task_with_file()
    {
        Storage::fake('local');

        $file = UploadedFile::fake()->create('test.pdf', 1000);

        $data = [
            'title' => 'Task with File',
            'status' => TaskStatus::TODO->value,
            'file' => $file,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/tasks', $data);

        $response->assertStatus(201)
                 ->assertJson(['success' => true]);

        $task = Task::where('user_id', $this->user->id)->first();
        $this->assertNotNull($task->file_path);
        Storage::assertExists($task->file_path);
    }

    /** @test */
    public function user_can_view_their_task()
    {
        $task = Task::factory()->create(['user_id' => $this->user->id]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/tasks/' . $task->id);

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'data' => ['id' => $task->id],
                 ]);
    }

    /** @test */
    public function user_cannot_view_others_task()
    {
        $otherUser = User::factory()->create();
        $task = Task::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/tasks/' . $task->id);

        $response->assertStatus(404)
                 ->assertJson(['success' => false]);
    }

    /** @test */
    public function user_can_update_their_task()
    {
        $task = Task::factory()->create(['user_id' => $this->user->id]);

        $data = ['title' => 'Updated Title'];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson('/api/tasks/' . $task->id, $data);

        $response->assertStatus(200)
                 ->assertJson(['success' => true]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Updated Title',
        ]);
    }

    /** @test */
    public function user_can_delete_their_task()
    {
        $task = Task::factory()->create(['user_id' => $this->user->id]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->deleteJson('/api/tasks/' . $task->id);

        $response->assertStatus(200)
                 ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    /** @test */
    public function unauthenticated_user_cannot_access_tasks()
    {
        $response = $this->getJson('/api/tasks');

        $response->assertStatus(401);
    }
}