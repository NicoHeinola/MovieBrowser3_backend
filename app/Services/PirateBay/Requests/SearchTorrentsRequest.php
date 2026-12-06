<?php

namespace App\Services\PirateBay\Requests;

use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * The torrents matching a search term, at most 100, the most seeded first.
 */
final class SearchTorrentsRequest extends Request
{
    protected Method $method = Method::GET;

    /**
     * @param  list<int>  $categories  The site's category numbers; any of them matches
     */
    public function __construct(
        private readonly string $search,
        private readonly array $categories,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/q.php';
    }

    /**
     * @return array<string, string>
     */
    protected function defaultQuery(): array
    {
        return [
            'q' => $this->search,
            'cat' => implode(',', $this->categories),
        ];
    }
}
