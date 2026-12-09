<?php

namespace App\Http\Requests;

class BookAppointmentRequest extends ScheduleRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
        ];
    }
}
