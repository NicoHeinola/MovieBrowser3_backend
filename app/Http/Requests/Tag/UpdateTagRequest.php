<?php

namespace App\Http\Requests\Tag;

use App\Models\Tag\Tag;
use App\Rules\UniqueIgnoringCase;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTagRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Tag $tag */
        $tag = $this->route('tag');

        // The type stays: a tag on websites can't move to links
        return [
            'name' => ['sometimes', 'required', 'string', 'max:100', new UniqueIgnoringCase('tags', 'name', $tag->id, ['type' => $tag->type->value])],
            'icon' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
