<?php

namespace App\Http\Requests\Cinemeta;

use App\Enums\CinemetaCatalog;
use App\Enums\CinemetaType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexCinemetaMetaRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'filter' => ['required', 'array'],
            'filter.type' => ['required', Rule::enum(CinemetaType::class)],
            'filter.catalog' => ['required', Rule::enum(CinemetaCatalog::class)],
            'page' => ['sometimes', 'array'],
            'page.number' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
