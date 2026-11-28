<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateNoteRequest extends FormRequest
{
    /**
     * Ownership check is not done here – it will live in NotePolicy (stage 4).
     */
    public function authorize(): bool
    {
        return true;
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
