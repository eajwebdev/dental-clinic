<?php

namespace App\Http\Requests;

use App\Data\NewBooking;
use App\Support\PhMobile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['phone' => PhMobile::normalize($this->string('phone')->toString())]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'service_id' => ['nullable', 'integer', Rule::exists('services', 'id')->where('is_active', true)],
            'doctor_id' => ['nullable', 'integer', Rule::exists('doctors', 'id')->where('is_active', true)],
            'date' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'regex:'.PhMobile::PATTERN],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'is_new_patient' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'consent' => ['accepted'],
            'confirm_duplicate' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.*' => 'Please enter your full name.',
            'phone.*' => 'Enter an 11-digit mobile number, like 0917 123 4567.',
            'email.*' => 'That email address does not look right.',
            'consent.accepted' => 'Please agree to the privacy notice and clinic policies to continue.',
        ];
    }

    public function toNewBooking(): NewBooking
    {
        $data = $this->validated();

        return new NewBooking(
            date: $data['date'],
            time: $data['time'],
            patientName: $data['name'],
            patientPhone: $data['phone'],
            patientEmail: $data['email'] ?? null,
            serviceId: isset($data['service_id']) ? (int) $data['service_id'] : null,
            doctorId: isset($data['doctor_id']) ? (int) $data['doctor_id'] : null,
            isNewPatient: (bool) $data['is_new_patient'],
            notes: $data['notes'] ?? null,
            consented: true,
        );
    }
}
