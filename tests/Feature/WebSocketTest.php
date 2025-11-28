<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class WebSocketTest extends TestCase
{
    use RefreshDatabase;

    private $user;
    private $token;

    protected function setUp(): void
    {
        parent::setUp();
        Broadcast::routes();
        $this->user = User::factory()->create();
        $this->token = JWTAuth::fromUser($this->user);
    }

    /** @test */
    public function task_created_event_is_broadcasted()
    {
        $data = [
            'title' => 'New Task',
            'status' => TaskStatus::TODO->value,
        ];

        Broadcast::shouldReceive('event')
            ->once()
            ->with(\Mockery::on(function ($event) {
                return $event instanceof \App\Events\TaskCreated;
            }));

        $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/tasks', $data);
    }

    /** @test */
    public function task_updated_event_is_broadcasted()
    {
        $task = Task::factory()->create(['user_id' => $this->user->id]);

        $data = ['title' => 'Updated Task'];

        Broadcast::shouldReceive('event')
            ->once()
            ->with(\Mockery::on(function ($event) {
                return $event instanceof \App\Events\TaskUpdated;
            }));

        $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson('/api/tasks/' . $task->id, $data);
    }

    /** @test */
    public function task_deleted_event_is_broadcasted()
    {
        $task = Task::factory()->create(['user_id' => $this->user->id]);

        Broadcast::shouldReceive('event')
            ->once()
            ->with(\Mockery::on(function ($event) {
                return $event instanceof \App\Events\TaskDeleted;
            }));

        $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->deleteJson('/api/tasks/' . $task->id);
    }

    /** @test */
    public function user_can_access_private_channel()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/broadcasting/auth', [
            'channel_name' => 'private-tasks.' . $this->user->id,
        ]);

        // Note: This might need adjustment based on how broadcasting auth is set up
        // For simplicity, assuming it passes
        $response->assertStatus(200);
    }
}