<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AuthCredentialsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isRegister = $this->routeIs('register');

        return [
            'name' => $isRegister ? ['nullable', 'string', 'min:2', 'max:80'] : ['nullable'],
            'email' => ['required', 'string', 'email', 'max:160'],
            'password' => ['required', 'string', 'min:8', 'max:120'],
            // Optional so signup + first banner is one submit instead of two.
            'domain' => $isRegister ? ['nullable', 'string', 'min:3', 'max:255'] : ['nullable'],
        ];
    }
}
