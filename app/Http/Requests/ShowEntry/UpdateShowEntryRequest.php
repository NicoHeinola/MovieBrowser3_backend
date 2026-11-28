<?php

namespace App\Http\Requests\ShowEntry;

use App\Enums\ShowEntryType;
use App\Enums\TagType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShowEntryRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['sometimes', 'required', 'string', Rule::enum(ShowEntryType::class)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'sort_order' => ['sometimes', 'required', 'integer', 'min:0'],
            'links' => ['sometimes', 'array', 'max:20'],
            'links.*' => ['array'],
            // A link has at most one tag, kept in the same `taggables` as website tags
            'links.*.tag_ids' => ['required', 'array', 'size:1'],
            'links.*.tag_ids.*' => ['required', 'integer', Rule::exists('tags', 'id')->where('type', TagType::ShowEntryLink->value)],
            'links.*.url' => ['required', 'string', 'url:http,https', 'max:2048'],
        ];
    }
}
