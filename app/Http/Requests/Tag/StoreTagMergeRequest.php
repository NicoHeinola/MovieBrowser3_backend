<?php

namespace App\Http\Requests\Tag;

use App\Models\Tag\Tag;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTagMergeRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        /** @var Tag $tag */
        $tag = $this->route('tag');

        return [
            'into_tag_id' => ['required', 'integer', Rule::notIn([$tag->id]), Rule::exists('tags', 'id')->where('type', $tag->type->value)],
        ];
    }
}
