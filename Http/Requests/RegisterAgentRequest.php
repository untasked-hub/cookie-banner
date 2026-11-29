<?php

namespace App\Http\Requests;

use App\Rules\DomainHost;
use App\Services\SiteOnboardingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterAgentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Only an email is strictly required: agents often have no display name and
     * should not be blocked on inventing one.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:160', 'unique:users,email'],
            'name' => ['nullable', 'string', 'min:2', 'max:80'],
            'password' => ['nullable', 'string', Password::min(8)->max(120)],
            'domain' => ['nullable', 'string', 'min:3', 'max:255', new DomainHost(app(SiteOnboardingService::class))],
        ];
    }
}
