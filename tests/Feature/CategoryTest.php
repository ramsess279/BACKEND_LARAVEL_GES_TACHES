<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class CategoryTest extends TestCase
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
    public function user_can_list_their_categories()
    {
        Category::factory()->count(3)->create(['user_id' => $this->user->id]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/categories');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'success',
                     'data' => [
                         'data' => [
                             '*' => ['id', 'name', 'user_id']
                         ]
                     ]
                 ])
                 ->assertJson(['success' => true]);
    }

    /** @test */
    public function user_can_create_category()
    {
        $data = ['name' => 'Work'];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/categories', $data);

        $response->assertStatus(201)
                 ->assertJson([
                     'success' => true,
                     'data' => [
                         'name' => 'Work',
                         'user_id' => $this->user->id,
                     ],
                 ]);

        $this->assertDatabaseHas('categories', [
            'name' => 'Work',
            'user_id' => $this->user->id,
        ]);
    }

    /** @test */
    public function user_cannot_create_duplicate_category_name()
    {
        Category::factory()->create(['user_id' => $this->user->id, 'name' => 'Work']);

        $data = ['name' => 'Work'];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->postJson('/api/categories', $data);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['name']);
    }

    /** @test */
    public function user_can_view_their_category()
    {
        $category = Category::factory()->create(['user_id' => $this->user->id]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/categories/' . $category->id);

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'data' => ['id' => $category->id],
                 ]);
    }

    /** @test */
    public function user_cannot_view_others_category()
    {
        $otherUser = User::factory()->create();
        $category = Category::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->getJson('/api/categories/' . $category->id);

        $response->assertStatus(404)
                 ->assertJson(['success' => false]);
    }

    /** @test */
    public function user_can_update_their_category()
    {
        $category = Category::factory()->create(['user_id' => $this->user->id]);

        $data = ['name' => 'Updated Name'];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->putJson('/api/categories/' . $category->id, $data);

        $response->assertStatus(200)
                 ->assertJson(['success' => true]);

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Updated Name',
        ]);
    }

    /** @test */
    public function user_can_delete_their_category()
    {
        $category = Category::factory()->create(['user_id' => $this->user->id]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->deleteJson('/api/categories/' . $category->id);

        $response->assertStatus(200)
                 ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    /** @test */
    public function unauthenticated_user_cannot_access_categories()
    {
        $response = $this->getJson('/api/categories');

        $response->assertStatus(401);
    }
}