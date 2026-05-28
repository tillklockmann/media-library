<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Folder;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFolderRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Folder $folder */
        $folder = $this->route('folder');

        return ! $folder->is_root;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Folder $folder */
        $folder = $this->route('folder');

        $targetParentId = $this->has('parent_id')
            ? (int) $this->input('parent_id')
            : $folder->parent_id;

        return [
            'parent_id' => [
                'sometimes',
                'integer',
                'exists:folders,id',
                function (string $attribute, mixed $value, Closure $fail) use ($folder): void {
                    if ((int) $value === $folder->id) {
                        $fail('A folder cannot be moved into itself.');

                        return;
                    }

                    $descendantIds = $folder->descendants()->pluck('id')->all();
                    if (in_array((int) $value, $descendantIds, true)) {
                        $fail('A folder cannot be moved into one of its own descendants.');
                    }
                },
            ],
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                'not_regex:#[\\\\/]#',
                Rule::unique('folders', 'name')
                    ->where(fn ($q) => $q->where('parent_id', $targetParentId))
                    ->ignore($folder->id),
            ],
        ];
    }
}
