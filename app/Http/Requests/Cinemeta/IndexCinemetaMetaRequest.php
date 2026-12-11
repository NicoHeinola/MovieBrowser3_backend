<?php

namespace App\Http\Requests\Cinemeta;

use App\Enums\CinemetaCatalog;
use App\Enums\CinemetaGenre;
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
            // Cinemeta searches only its top catalog, and its year catalog uses the genre for the year
            'filter.search' => ['sometimes', 'string', 'max:100', Rule::prohibitedIf(fn (): bool => $this->input('filter.catalog') !== CinemetaCatalog::Top->value)],
            'filter.genre' => ['sometimes', Rule::enum(CinemetaGenre::class), Rule::prohibitedIf(fn (): bool => $this->input('filter.catalog') === CinemetaCatalog::Year->value)],
            'page' => ['sometimes', 'array'],
            'page.number' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
