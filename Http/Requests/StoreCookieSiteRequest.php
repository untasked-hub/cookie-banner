<?php

namespace App\Http\Requests;

use App\Models\CookieSite;
use App\Rules\DomainHost;
use App\Services\SiteOnboardingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCookieSiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * A domain is the only thing an agent must know: the display name is derived
     * from the host when it is omitted.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'min:2', 'max:120'],
            'domain' => ['required', 'string', 'min:3', 'max:255', new DomainHost(app(SiteOnboardingService::class))],
            'compliance_mode' => ['nullable', 'string', Rule::in(CookieSite::COMPLIANCE_MODES)],
        ];
    }
}
