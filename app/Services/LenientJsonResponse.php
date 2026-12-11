<?php

namespace App\Services;

use JsonException;
use Saloon\Http\Response;

/**
 * The answer of an outside system, read like Laravel's HTTP client reads one: a body that isn't JSON, such as a bot
 * check's HTML page, has no JSON values instead of throwing. Every connector answers with it, so services check an
 * answer's shape rather than catch parse errors.
 */
class LenientJsonResponse extends Response
{
    public function json(string|int|null $key = null, mixed $default = null): mixed
    {
        try {
            return parent::json($key, $default);
        } catch (JsonException) {
            return $key === null ? [] : $default;
        }
    }

    /**
     * The start of the body, for a log line. It keeps the log short and still shows what the system answered, such as a
     * bot check's page. The cut never splits a UTF-8 character.
     */
    public function getBodyStart(int $length = 200): string
    {
        return mb_substr($this->body(), 0, $length);
    }
}
