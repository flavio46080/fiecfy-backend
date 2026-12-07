<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
        ];
    }

    // mensagens em português (o Laravel vem em inglês)
    public function messages(): array
    {
        return [
            'name.required'     => 'Informe seu nome.',
            'email.required'    => 'Informe seu e-mail.',
            'email.email'       => 'Esse e-mail não parece válido.',
            'email.unique'      => 'Esse e-mail já está cadastrado.',
            'password.required' => 'Informe uma senha.',
            'password.min'      => 'A senha precisa ter pelo menos 6 caracteres.',
        ];
    }
}