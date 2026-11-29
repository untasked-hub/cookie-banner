<?php

namespace App\Http\Requests;

use App\Models\ConsentEvent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordConsentRequest extends FormRequest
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
        return [
            'action' => ['required', 'string', Rule::in(ConsentEvent::ACTIONS)],
            'accepted_categories' => ['required', 'array', 'min:1', 'max:12'],
            'accepted_categories.*' => ['string', 'max:32'],
            'rejected_categories' => ['nullable', 'array', 'max:12'],
            'rejected_categories.*' => ['string', 'max:32'],
            'device_type' => ['nullable', 'string', Rule::in(ConsentEvent::DEVICES)],
            'country_code' => ['nullable', 'string', 'max:8'],
            'page_path' => ['nullable', 'string', 'max:255'],
        ];
    }
}
