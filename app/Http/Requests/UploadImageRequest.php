<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UploadImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'image' => [
                'required',
                'file',
                'mimes:jpeg,png',
                'max:5120', 
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'image.required' => 'Файл обязателен',
            'image.mimes'    => 'Допустимые форматы: jpeg, png',
            'image.max'      => 'Максимальный размер файла 5MB',
        ];
    }
}
