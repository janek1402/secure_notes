<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateNoteRequest extends FormRequest
{
    /**
     * Only the owner may update; others get 404 before validation runs.
     */
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->route('note'));
    }

    /**
     * "sometimes" lets PATCH send only the fields that change,
     * but a field that is sent must still be valid.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'content' => ['sometimes', 'required', 'string'],
        ];
    }
}
