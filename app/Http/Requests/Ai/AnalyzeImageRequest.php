<?php

namespace App\Http\Requests\Ai;

use Illuminate\Foundation\Http\FormRequest;

class AnalyzeImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'base64' => ['required', 'string'],
            'mediaType' => ['required', 'string', 'max:100'],
        ];
    }
}
