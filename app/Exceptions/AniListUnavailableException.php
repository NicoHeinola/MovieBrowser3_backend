<?php

namespace App\Exceptions;

use App\Enums\ApiErrorCode;
use Illuminate\Contracts\Debug\ShouldntReport;

/**
 * AniList didn't answer, answered with an error or turned the request away for asking too often. Sites going down is
 * normal, so it isn't reported; the service logs what AniList answered.
 */
class AniListUnavailableException extends ApiException implements ShouldntReport
{
    public function __construct()
    {
        parent::__construct(ApiErrorCode::AniListUnavailable, 502, "AniList didn't answer.");
    }
}
