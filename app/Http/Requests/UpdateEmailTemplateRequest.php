<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmailTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageEmail() ?? false;
    }

    public function rules(): array
    {
        return ['email_signature_id' => ['sometimes', 'nullable', 'integer', Rule::exists('email_signatures', 'id')->whereNull('deleted_at')], 'name' => [$this->isMethod('POST') ? 'required' : 'sometimes', 'string', 'max:100'], 'event_type' => [$this->isMethod('POST') ? 'required' : 'sometimes', Rule::in(['confirmed', 'rescheduled', 'cancelled', 'not_completed', 'information'])], 'subject' => ['required', 'string', 'max:200', 'not_regex:/[\r\n]/'], 'body' => ['required', 'string', 'max:40000'], 'row_version' => [$this->isMethod('POST') ? 'sometimes' : 'required', 'integer', 'min:1']];
    }
}
