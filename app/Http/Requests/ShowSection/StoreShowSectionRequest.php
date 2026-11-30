<?php

namespace App\Http\Requests\ShowSection;

use App\Enums\TagType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShowSectionRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'tag_id' => ['required', 'integer', Rule::exists('tags', 'id')->where('type', TagType::Show->value), Rule::unique('show_sections', 'tag_id')],
            'description' => ['nullable', 'string'],
            'sort_order' => ['required', 'integer', 'min:0'],
        ];
    }
}
