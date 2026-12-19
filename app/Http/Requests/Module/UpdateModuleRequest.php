<?php

namespace App\Http\Requests\Module;

use Illuminate\Foundation\Http\FormRequest;

class UpdateModuleRequest extends FormRequest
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
            'short_desc' => ['nullable', 'string'],
            'long_desc' => ['nullable', 'string'],
            'benefits' => ['nullable', 'string'],
            'planting_steps' => ['nullable', 'string'],
            'care_tips' => ['nullable', 'string'],
            'image' => $this->hasFile('image')
                ? ['nullable', 'image', 'mimes:jpeg,jpg,png,webp,gif', 'max:5120']
                : ['nullable', 'string', 'max:500'],
        ];
    }
}
