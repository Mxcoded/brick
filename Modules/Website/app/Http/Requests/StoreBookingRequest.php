<?php

namespace Modules\Website\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\Frontdeskcrm\Rules\ValidEmail;
use Modules\Frontdeskcrm\Rules\ValidPhoneNumber;
use Modules\Website\Services\BookingCartService;

class StoreBookingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Public endpoint, allow everyone
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $useCart = ! empty((new BookingCartService)->getCartSummary()['items']);

        $rules = [
            'guest_name' => 'required|string|max:255',
            'guest_email' => 'required|email|max:255',
            'guest_phone' => ['required', 'string', 'max:20', new ValidPhoneNumber],
            'guest_gender' => 'required|in:male,female,other',
            'guest_address' => 'required|string|max:500',
            'guest_nationality' => 'required|string|max:100',
            'guest_dob' => 'nullable|date',
            'guest_id_type' => 'required|string|max:50',
            'guest_id_number' => [
                'required', 'string', 'max:50',
                function ($attribute, $value, $fail) {
                    $type = $this->input('guest_id_type');
                    if ($type === 'NIN' && ! preg_match('/^\d{11}$/', $value)) {
                        $fail('NIN must be exactly 11 digits (e.g., 12345678901).');
                    }
                    if ($type === 'International Passport' && ! preg_match('/^[A-Za-z]\d{7,9}$/', $value)) {
                        $fail('International Passport number must start with a letter followed by 7-9 digits (e.g., A01234567).');
                    }
                    if ($type === 'Drivers License' && ! preg_match('/^[A-Za-z]{3}\d{12}[A-Za-z]$/', $value)) {
                        $fail('Driver\'s License must be 3 letters + 12 digits + 1 letter (e.g., ABC123456789012X).');
                    }
                    if ($type === 'Voters Card' && ! preg_match('/^\d{19}$/', $value)) {
                        $fail('Voter\'s Card number must be 19 digits.');
                    }
                },
            ],
            'adults' => 'required|integer|min:1',
            'children' => 'nullable|integer|min:0',
            'payment_method' => 'required|in:paystack',
            'payment_plan' => 'required|in:deposit,full',
            'special_requests' => 'nullable|string|max:1000',
            'identity_consent' => 'required|accepted',
            'policy_acknowledgement' => 'required|accepted',
        ];

        if (! $useCart) {
            $rules['room_type_id'] = 'required|exists:room_types,id';
            $rules['room_unit_id'] = 'nullable|exists:room_units,id';
            $rules['check_in_date'] = 'required|date|after_or_equal:today';
            $rules['check_out_date'] = 'required|date|after:check_in_date';
        }

        if (! Auth::check() && $this->has('create_account')) {
            $rules['password'] = 'required|string|min:8';
            $rules['guest_email'] = ['required', 'email', 'unique:users,email', new ValidEmail];
            $rules['website'] = 'nullable|string|max:0';
            $rules['register_time'] = 'required|integer';
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'check_out_date.after' => 'The check-out date must be after the check-in date.',
            'room_id.exists' => 'The selected room is invalid.',
            'identity_consent.accepted' => 'Please acknowledge the identity document collection notice.',
            'policy_acknowledgement.accepted' => 'Please acknowledge the cancellation and refund policy.',
        ];
    }
}
