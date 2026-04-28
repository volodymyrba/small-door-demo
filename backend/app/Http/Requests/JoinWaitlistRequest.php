<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class JoinWaitlistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'slot_id'    => ['required', 'integer', 'exists:appointment_slots,id'],
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
        ];
    }
}
