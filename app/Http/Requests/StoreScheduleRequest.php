<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreScheduleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'employee_ids' => 'required|exists:employees,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'monday_shift_id' => 'required|exists:shifts,id',
            'tuesday_shift_id' => 'required|exists:shifts,id',
            'wednesday_shift_id' => 'required|exists:shifts,id',
            'thursday_shift_id' => 'required|exists:shifts,id',
            'friday_shift_id' => 'required|exists:shifts,id',
            'saturday_shift_id' => 'required|exists:shifts,id',
            'sunday_shift_id' => 'required|exists:shifts,id'
        ];
    }
}
