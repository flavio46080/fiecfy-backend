<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AddSongRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'song_id' => ['required', 'integer', 'exists:songs,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'song_id.required' => 'Informe qual música adicionar.',
            'song_id.exists'   => 'Essa música não existe.',
        ];
    }
}