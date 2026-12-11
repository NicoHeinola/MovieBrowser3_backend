<?php

namespace App\Exceptions;

use App\Enums\ApiErrorCode;
use Illuminate\Contracts\Debug\ShouldntReport;

/**
 * Cinemeta's catalog didn't answer or answered with something unusable. Sites going down is normal, so it isn't
 * reported; the service logs what Cinemeta answered.
 */
class CinemetaUnavailableException extends ApiException implements ShouldntReport
{
    public function __construct()
    {
        parent::__construct(ApiErrorCode::CinemetaUnavailable, 502, "Cinemeta didn't answer.");
    }
}
