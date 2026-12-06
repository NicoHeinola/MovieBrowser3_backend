<?php

namespace App\Services\Cinemeta\Requests;

use App\Enums\CinemetaType;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * What Cinemeta knows about one movie or series, by its IMDb id.
 */
final class GetMetaRequest extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly CinemetaType $type,
        private readonly string $imdbId,
    ) {}

    public function resolveEndpoint(): string
    {
        return "/meta/{$this->type->value}/{$this->imdbId}.json";
    }
}
