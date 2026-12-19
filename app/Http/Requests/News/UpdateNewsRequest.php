<?php

namespace App\Http\Requests\News;

use Illuminate\Foundation\Http\FormRequest;

class UpdateNewsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $userId = $this->input('userId', $this->input('user_id'));
        if (in_array($userId, ['', 'null', 'undefined', null], true)) {
            $this->merge(['userId' => null, 'user_id' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'userId' => ['nullable', 'integer', 'exists:users,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'post_date' => ['required', 'date'],
            'long_desc' => ['required', 'string'],
            'image' => $this->hasFile('image')
                ? ['nullable', 'image', 'mimes:jpeg,jpg,png,webp,gif', 'max:5120']
                : ['nullable', 'string', 'max:500'],
        ];
    }
}
