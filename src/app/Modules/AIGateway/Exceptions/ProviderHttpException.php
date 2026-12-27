<?php

namespace App\Modules\AIGateway\Exceptions;

use Illuminate\Http\Client\Response;
use RuntimeException;

class ProviderHttpException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status,
        public readonly ?int $retryAfterSeconds = null,
    ) {
        parent::__construct($message);
    }

    public static function fromResponse(string $providerLabel, Response $response): self
    {
        return new self(
            sprintf('%s API error (%d): %s', $providerLabel, $response->status(), $response->body()),
            $response->status(),
            self::parseRetryAfter($response->header('Retry-After')),
        );
    }

    protected static function parseRetryAfter(?string $value): ?int
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        if (ctype_digit($value)) {
            $seconds = (int) $value;

            return $seconds > 0 ? $seconds : null;
        }

        $timestamp = strtotime($value);

        if ($timestamp === false) {
            return null;
        }

        $seconds = $timestamp - time();

        return $seconds > 0 ? $seconds : null;
    }
}
