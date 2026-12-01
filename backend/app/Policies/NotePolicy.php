<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Note;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Only the owner may access a note. Others get 404 (not 403) so note IDs cannot be probed.
 */
class NotePolicy
{
    private function allowOwnerOnly(User $user, Note $note): Response
    {
        return $user->id === $note->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Note $note): Response
    {
        return $this->allowOwnerOnly($user, $note);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Note $note): Response
    {
        return $this->allowOwnerOnly($user, $note);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Note $note): Response
    {
        return $this->allowOwnerOnly($user, $note);
    }
}
