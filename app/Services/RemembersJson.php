<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\Cache;
use Saloon\Contracts\Body\HasBody;
use Saloon\Http\Request;

/**
 * For services whose system shouldn't be asked the same thing again and again. Keeps what it sent, not what the app made
 * of that, so an update that reads it differently needs no fresh answer.
 */
trait RemembersJson
{
    /**
     * @param  int  $seconds  How long the answer is kept
     * @param  Closure(): array<mixed>  $fetchJson  Sends the request; when it throws, nothing changes
     * @param  bool  $isRefresh  Fetch even when an answer is still kept, and keep the new one
     * @return array<mixed>
     */
    private function rememberJson(Request $request, int $seconds, Closure $fetchJson, bool $isRefresh = false): array
    {
        $key = 'json.'.$request::class.".{$this->getRequestHash($request)}";

        if (!$isRefresh) {
            return Cache::remember($key, $seconds, $fetchJson);
        }

        $json = $fetchJson();
        Cache::put($key, $json, $seconds);

        return $json;
    }

    /**
     * What makes two requests of one class differ: the endpoint, the query and the body. Hashed, because a cache key has
     * a length limit.
     */
    private function getRequestHash(Request $request): string
    {
        $query = json_encode($request->query()->all());
        // Only requests that send something have a body, such as AniList's GraphQL questions
        $body = $request instanceof HasBody ? json_encode($request->body()->all()) : '';

        return hash('xxh128', $request->resolveEndpoint().$query.$body);
    }
}
