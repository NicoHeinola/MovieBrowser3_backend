<?php

namespace App\Services\Cinemeta\Requests;

use App\Enums\CinemetaCatalog;
use App\Enums\CinemetaType;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * One page of a Cinemeta catalog of movies or series, optionally of one genre or of the titles that match a search.
 */
final class GetCatalogRequest extends Request
{
    protected Method $method = Method::GET;

    /**
     * @param  int  $skip  How many titles of the catalog come before the page
     */
    public function __construct(
        private readonly CinemetaType $type,
        private readonly CinemetaCatalog $catalog,
        private readonly ?string $genre,
        private readonly ?string $search,
        private readonly int $skip,
    ) {}

    public function resolveEndpoint(): string
    {
        // Cinemeta takes its filters as a part of the path, such as `/genre=Drama&skip=50.json`
        // A filter that isn't set is left out: no search, no genre, and no skip on the first page
        $setExtras = array_filter(['search' => $this->search, 'genre' => $this->genre, 'skip' => $this->skip]);
        $extras = http_build_query($setExtras, encoding_type: PHP_QUERY_RFC3986);
        $catalogPath = "/catalog/{$this->type->value}/{$this->catalog->getCatalogId()}";

        return $extras === '' ? "{$catalogPath}.json" : "{$catalogPath}/{$extras}.json";
    }
}
