<?php

namespace App\Http\Requests\Tag;

use App\Enums\TagType;
use App\Rules\UniqueIgnoringCase;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTagRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(TagType::class)],
            // Each type has its own names, so "Official" can be a website tag and a link tag
            'name' => ['required', 'string', 'max:100', new UniqueIgnoringCase('tags', 'name', where: ['type' => $this->input('type')])],
            'icon' => ['nullable', 'string', 'max:255'],
        ];
    }
}
