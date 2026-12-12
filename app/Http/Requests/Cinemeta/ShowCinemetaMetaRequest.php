<?php

namespace App\Http\Requests\Cinemeta;

use App\Enums\CinemetaType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShowCinemetaMetaRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            // An IMDb id doesn't say whether it is a series or a movie, and Cinemeta needs to know
            'type' => ['required', Rule::enum(CinemetaType::class)],
        ];
    }
}
