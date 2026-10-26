<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveSmsTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageEmail() ?? false;
    }

    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:100'], 'event_type' => ['required', Rule::in(['confirmed', 'rescheduled', 'cancelled', 'not_completed', 'information'])],
            'body' => ['required', 'string', 'max:335'], 'row_version' => [$this->isMethod('POST') ? 'sometimes' : 'required', 'integer', 'min:1']];
    }
}
