<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRequestNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->active === true;
    }

    public function rules(): array
    {
        return [
            'enabled' => ['required', 'accepted'],
            'idempotency_key' => ['required', 'uuid'],
            'type' => ['required', Rule::in(['telefone', 'sms', 'email'])],
            'event' => ['required', Rule::in(['confirmed', 'rescheduled', 'cancelled', 'not_completed', 'information'])],
            'recipient' => $this->input('type') === 'email' ? ['required', 'email:rfc', 'max:255', 'not_regex:/[\r\n]/'] : ['sometimes', 'required', 'string', 'max:40', 'regex:/^[+0-9\s().-]+$/D'],
            'sms_template_id' => ['exclude_unless:type,sms', 'sometimes', 'nullable', 'integer', 'exists:sms_templates,id'],
            'sms_template_version' => ['exclude_unless:type,sms', 'required_with:sms_template_id', 'integer', 'min:1'],
            'subject' => ['exclude_unless:type,email', 'required', 'string', 'max:200', 'not_regex:/[\r\n]/'],
            'email_template_id' => ['exclude_unless:type,email', 'required', 'integer', 'exists:email_templates,id'],
            'email_template_version' => ['exclude_unless:type,email', 'required', 'integer', 'min:1'],
            'body' => ['required', 'string', $this->input('type') === 'email' ? 'max:40000' : 'max:765'],
            'appointment_version' => ['required', 'integer', 'min:1'],
            'request_version' => ['required', 'integer', 'min:1'],
        ];
    }
}
