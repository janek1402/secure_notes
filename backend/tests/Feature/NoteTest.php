<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_list_notes(): void
    {
        $response = $this->getJson('/api/notes');

        $response->assertUnauthorized();
    }

    public function test_user_sees_only_own_notes(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $aliceNotes = Note::factory()->count(3)->for($alice)->create();
        Note::factory()->count(2)->for($bob)->create();

        Sanctum::actingAs($alice);

        $response = $this->getJson('/api/notes');

        $response->assertOk();
        $this->assertEqualsCanonicalizing(
            $aliceNotes->pluck('id')->all(),
            $response->json('data.*.id'),
        );
    }

    public function test_user_can_create_note(): void
    {
        $alice = User::factory()->create();

        Sanctum::actingAs($alice);

        $noteData = [
            'title' => 'Test Note',
            'content' => 'This is a test note.',
        ];

        $response = $this->postJson('/api/notes', $noteData);

        $response->assertCreated();
        $this->assertDatabaseHas('notes', [
            'title' => 'Test Note',
            'content' => 'This is a test note.',
            'user_id' => $alice->id,
        ]);
    }

    public function test_note_owner_is_taken_from_token_not_request(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        Sanctum::actingAs($alice);

        $noteData = [
            'title' => 'Test Note',
            'content' => 'This is a test note.',
            'user_id' => $bob->id, // Attempt to set owner to Bob
        ];

        $response = $this->postJson('/api/notes', $noteData);

        $response->assertCreated();
        $this->assertDatabaseHas('notes', [
            'title' => 'Test Note',
            'content' => 'This is a test note.',
            'user_id' => $alice->id, // Should be Alice, not Bob
        ]);

        $this->assertDatabaseMissing('notes', ['user_id' => $bob->id]);
    }
}
