<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFolderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'parent_id' => ['required', 'integer', 'exists:folders,id'],
            'name' => [
                'required',
                'string',
                'max:255',
                'not_regex:#[\\\\/]#',
                Rule::unique('folders', 'name')->where(
                    fn ($q) => $q->where('parent_id', $this->input('parent_id')),
                ),
            ],
        ];
    }
}
