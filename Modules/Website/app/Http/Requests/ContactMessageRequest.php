<?php

namespace Modules\Website\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ContactMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255|regex:/^[\pL\s\-\']+$/u',
            'email' => 'required|email:rfc,dns|max:255',
            'subject' => 'nullable|string|max:255',
            'message' => 'required|string|min:10|max:2000',
            'website_url' => 'nullable|string|max:255',
            'phone_number' => 'nullable|string|max:255',
            '_form_token' => 'nullable|string',
            'g-recaptcha-response' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'Please enter a valid name.',
            'email.email' => 'Please enter a valid email address.',
            'message.min' => 'Your message must be at least 10 characters.',
        ];
    }
}
