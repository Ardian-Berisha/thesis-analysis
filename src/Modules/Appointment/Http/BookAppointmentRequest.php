<?php

declare(strict_types=1);

namespace Src\Modules\Appointment\Http;

use Illuminate\Foundation\Http\FormRequest;

final class BookAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'integer'],
            'doctor_id' => ['required', 'integer'],
            'slot_id' => ['required', 'integer'],
        ];
    }
}
