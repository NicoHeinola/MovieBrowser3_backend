<?php

namespace App\Services\PirateBay\Requests;

use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * The site's 100 most seeded torrents of one category, a list it makes ahead of time.
 */
final class GetTopTorrentsRequest extends Request
{
    protected Method $method = Method::GET;

    /**
     * @param  int  $category  The site's category number, such as 200 for every video
     */
    public function __construct(private readonly int $category) {}

    public function resolveEndpoint(): string
    {
        return "/precompiled/data_top100_{$this->category}.json";
    }
}
