<?php

namespace App\Http\Requests;

use App\Rules\DomainHost;
use App\Services\SiteOnboardingService;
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
            'password' => $isRegister
                ? ['required', 'string', 'min:8', 'regex:/\A[^\x00]{1,72}\z/']
                : ['required', 'string', 'max:120'],
            // Optional so signup + first banner is one submit instead of two.
            'domain' => $isRegister ? ['nullable', 'string', 'min:3', 'max:255', new DomainHost(app(SiteOnboardingService::class))] : ['nullable'],
        ];
    }
}
