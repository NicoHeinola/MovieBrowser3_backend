<?php

namespace App\Exceptions;

use App\Enums\ApiErrorCode;
use Illuminate\Contracts\Debug\ShouldntReport;

/**
 * The outside catalog (AniList, Cinemeta) has no title with that id, such as one it removed.
 */
class DiscoverTitleNotFoundException extends ApiException implements ShouldntReport
{
    public function __construct()
    {
        parent::__construct(ApiErrorCode::DiscoverTitleNotFound, 404, 'The catalog has no such title.');
    }
}
