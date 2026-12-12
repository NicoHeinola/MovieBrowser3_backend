<?php

namespace App\Http\Requests\AniList;

use App\Enums\AniListGenre;
use App\Enums\AniListSeason;
use App\Enums\AniListSort;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexAniListAnimeRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'filter' => ['sometimes', 'array'],
            // The best match needs a search to match
            'filter.search' => [Rule::requiredIf($this->input('sort') === AniListSort::Relevance->value), 'string', 'max:100'],
            'filter.genres' => ['sometimes', 'array'],
            'filter.genres.*' => [Rule::enum(AniListGenre::class)],
            'filter.exclude_genres' => ['sometimes', 'array'],
            'filter.exclude_genres.*' => [Rule::enum(AniListGenre::class)],
            'filter.min_start_year' => ['sometimes', 'integer', 'min:1900', 'max:2100'],
            'filter.max_start_year' => ['sometimes', 'integer', 'min:1900', 'max:2100'],
            // A season is one of a year: AniList would list that season of every year
            'filter.season' => ['sometimes', Rule::enum(AniListSeason::class)],
            'filter.season_year' => ['required_with:filter.season', 'integer', 'min:1900', 'max:2100'],
            'sort' => ['sometimes', 'string', Rule::in(AniListSort::queryValues())],
            'page' => ['sometimes', 'array'],
            'page.number' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
