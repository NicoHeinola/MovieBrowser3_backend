<?php

namespace App\Http\Requests\Tag;

use App\Enums\TagType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexTagRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            // Only the type is checked here, because TagPolicy reads it. The query builder checks the other filters
            'filter.type' => ['sometimes', 'string', Rule::enum(TagType::class)],
        ];
    }
}
