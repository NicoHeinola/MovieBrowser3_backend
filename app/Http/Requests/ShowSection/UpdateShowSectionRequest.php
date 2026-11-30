<?php

namespace App\Http\Requests\ShowSection;

use App\Enums\TagType;
use App\Models\ShowSection\ShowSection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShowSectionRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var ShowSection|null $showSection */
        $showSection = $this->route('show_section');

        return [
            'tag_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('tags', 'id')->where('type', TagType::Show->value),
                Rule::unique('show_sections', 'tag_id')->ignore($showSection?->id),
            ],
            'description' => ['sometimes', 'nullable', 'string'],
            'sort_order' => ['sometimes', 'required', 'integer', 'min:0'],
        ];
    }
}
