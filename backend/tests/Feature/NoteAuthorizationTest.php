<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Note;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Bob is logged in and tries to reach Alice's note (IDOR).
 * Every attempt must look exactly like a request for a missing note.
 */
class NoteAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $alice;

    private User $bob;

    private Note $note;

    protected function setUp(): void
    {
        parent::setUp();

        $this->alice = User::factory()->create();
        $this->bob = User::factory()->create();
        $this->note = Note::factory()->for($this->alice)->create();

        Sanctum::actingAs($this->bob);
    }

    public function test_user_cannot_view_foreign_note(): void
    {
        $response = $this->getJson("/api/notes/{$this->note->id}");

        $response->assertNotFound();
    }

    public function test_user_cannot_update_foreign_note(): void
    {
        $updateData = [
            'title' => 'Updated Title',
            'content' => 'Updated content.',
        ];

        $response = $this->putJson("/api/notes/{$this->note->id}", $updateData);

        $response->assertNotFound();
        $this->assertDatabaseHas('notes', [
            'id' => $this->note->id,
            'title' => $this->note->title,
            'content' => $this->note->content,
        ]);
    }

    public function test_user_cannot_delete_foreign_note(): void
    {
        $response = $this->deleteJson("/api/notes/{$this->note->id}");

        $response->assertNotFound();
        $this->assertModelExists($this->note);
    }

    public function test_foreign_note_update_with_invalid_data_returns_404_not_422(): void
    {
        $updateData = [
            'title' => '', // Invalid: title is required
            'content' => 'Updated content.',
        ];

        $response = $this->putJson("/api/notes/{$this->note->id}", $updateData);

        $response->assertNotFound();
        $this->assertDatabaseHas('notes', [
            'id' => $this->note->id,
            'title' => $this->note->title,
            'content' => $this->note->content,
        ]);
    }

    public function test_foreign_note_response_is_identical_to_missing_note(): void
    {
        $responseForeignNote = $this->getJson("/api/notes/{$this->note->id}");
        $responseMissingNote = $this->getJson('/api/notes/999999'); // Non-existent note

        $responseForeignNote->assertNotFound();
        $responseMissingNote->assertNotFound();

        $this->assertSame(
            $responseMissingNote->json(),
            $responseForeignNote->json(),
            'Response for foreign note should be identical to response for missing note.',
        );
    }
}
