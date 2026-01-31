<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AttachmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'attachments' => 'sometimes|array',
            'attachments.*.attachment' => 'sometimes|file|max:10240', // 10MB max
            'attachments.*.attachment_filename' => 'sometimes|string|max:255',
        ];
    }

    /**
     * Get custom error messages for validator errors.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'attachments.*.attachment.file' => 'The attachment must be a file.',
            'attachments.*.attachment.max' => 'The attachment must not be larger than 10MB.',
            'attachments.*.attachment_filename.string' => 'The attachment filename must be a string.',
            'attachments.*.attachment_filename.max' => 'The attachment filename must not exceed 255 characters.',
        ];
    }
}