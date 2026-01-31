<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreShiftRequest extends FormRequest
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
     public function rules()
    {
        return [
            'time_in' => 'required|date_format:H:i',
            'time_out' => 'required|date_format:H:i',
            'is_no_break' => 'boolean',
            'is_remote' => 'boolean',
            'is_traverse' => 'boolean',
            'max_time_in' => 'nullable|date_format:H:i',
            'break_in' => 'required_unless:no_break,true|date_format:H:i',
            'break_out' => 'required_unless:no_break,true|date_format:H:i',
            'description' => 'nullable|string|max:255',
            'min_working_hours' => 'required|numeric|min:1',
            'color' => 'required|string|size:7|regex:/^#[0-9A-Fa-f]{6}$/',
        ];
    }
}
