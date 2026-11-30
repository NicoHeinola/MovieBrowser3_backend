<?php

namespace App\Http\Requests\Show;

use App\Enums\TagType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShowRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'banner_url' => ['required', 'string', 'max:2048'],
            'card_image_url' => ['required', 'string', 'max:2048'],
            'preview_url' => ['nullable', 'string', 'max:2048'],
            'description' => ['nullable', 'string'],
            'tag_ids' => ['sometimes', 'array', 'max:50'],
            'tag_ids.*' => ['required', 'integer', 'distinct', Rule::exists('tags', 'id')->where('type', TagType::Show->value)],
        ];
    }
}
