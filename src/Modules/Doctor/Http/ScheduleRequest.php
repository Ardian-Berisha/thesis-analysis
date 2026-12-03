<?php

declare(strict_types=1);

namespace Src\Modules\Doctor\Http;

use Illuminate\Foundation\Http\FormRequest;

final class ScheduleRequest extends FormRequest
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
            'doctor_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
