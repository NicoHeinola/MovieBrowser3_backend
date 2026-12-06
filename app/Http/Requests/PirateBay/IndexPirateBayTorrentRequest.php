<?php

namespace App\Http\Requests\PirateBay;

use App\Enums\PirateBayKind;
use App\Enums\PirateBaySort;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexPirateBayTorrentRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'filter' => ['sometimes', 'array'],
            'filter.search' => ['nullable', 'string', 'max:255'],
            'filter.kinds' => ['sometimes', 'array'],
            'filter.kinds.*' => [Rule::enum(PirateBayKind::class)],
            'filter.trusted' => ['sometimes', Rule::in(['true', 'false'])],
            'sort' => ['sometimes', 'string', Rule::in(PirateBaySort::queryValues())],
        ];
    }
}
