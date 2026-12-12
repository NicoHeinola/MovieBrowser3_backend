<?php

namespace App\Http\Requests\AppVersion;

use Illuminate\Foundation\Http\FormRequest;

class ShowAppVersionRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            // Ask GitHub now, instead of reusing its last answer
            'refresh' => ['sometimes', 'boolean'],
        ];
    }
}
