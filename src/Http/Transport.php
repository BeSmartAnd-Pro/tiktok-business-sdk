<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Http;

use BeSmartAndPro\TikTokBusinessSdk\Exception\ApiException;
use BeSmartAndPro\TikTokBusinessSdk\Exception\AuthenticationException;
use BeSmartAndPro\TikTokBusinessSdk\Exception\HttpException;
use BeSmartAndPro\TikTokBusinessSdk\Exception\InvalidResponseException;
use BeSmartAndPro\TikTokBusinessSdk\Exception\RateLimitException;
use BeSmartAndPro\TikTokBusinessSdk\Exception\TransportException;
use BeSmartAndPro\TikTokBusinessSdk\Internal\JsonObject;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;

final readonly class Transport
{
    public function __construct(
        private ClientInterface $client,
        private RequestFactoryInterface $requests,
        private StreamFactoryInterface $streams,
        private ApiConfiguration $configuration = new ApiConfiguration(),
    ) {
    }

    /** @param array<string, string|int> $query */
    public function get(
        string $path,
        #[\SensitiveParameter] string $token,
        #[\SensitiveParameter] array $query = [],
    ): JsonObject {
        return $this->send('GET', $path, $token, $query);
    }

    public function post(
        string $path,
        #[\SensitiveParameter] string|null $token,
        #[\SensitiveParameter] string $json,
    ): JsonObject {
        return $this->send('POST', $path, $token, [], $json);
    }

    /** @param array<string, string|int> $query */
    private function send(
        string $method,
        string $path,
        #[\SensitiveParameter] string|null $token,
        #[\SensitiveParameter] array $query,
        #[\SensitiveParameter] string|null $json = null,
    ): JsonObject {
        $url = $this->configuration->url($path);

        if ($query !== []) {
            $url .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }

        for ($attempt = 0;; $attempt++) {
            $request = $this->requests->createRequest($method, $url)->withHeader('Accept', 'application/json');

            if ($token !== null) {
                $request = $request->withHeader('Access-Token', $token);
            }

            if ($json !== null) {
                $request = $request->withHeader('Content-Type', 'application/json')
                    ->withBody($this->streams->createStream($json));
            }

            try {
                $response = $this->client->sendRequest($request);
            } catch (ClientExceptionInterface) {
                // PSR exceptions may retain a request, URI, token or body. Do not chain them.
                throw new TransportException('HTTP transport failed.');
            }

            $status = $response->getStatusCode();
            $envelope = null;

            try {
                $envelope = JsonObject::decode((string) $response->getBody());
            } catch (InvalidResponseException $exception) {
                if ($status >= 200 && $status < 300) {
                    throw $exception;
                }
            }

            $requestId = null;

            try {
                $requestId = $envelope?->optionalString('request_id');
            } catch (InvalidResponseException $exception) {
                if ($status >= 200 && $status < 300) {
                    throw $exception;
                }
            }

            $code = null;

            if ($envelope !== null) {
                try {
                    $code = $envelope->integer('code');
                } catch (InvalidResponseException) {
                    if ($status >= 200 && $status < 300) {
                        throw new InvalidResponseException('Missing or invalid response code.', requestId: $requestId);
                    }
                }
            }

            $limited = $status === 429 || in_array($code, [40100, 40132, 40133], true);

            if (
                $method === 'GET' && $attempt < $this->configuration->maxRetries
                && ($limited || in_array($status, [502, 503, 504], true))
                && $path !== 'report/integrated/get/'
            ) {
                $delay = $this->retryDelay($response, $attempt);

                if ($delay !== null) {
                    usleep($delay);
                    continue;
                }
            }

            if ($limited) {
                throw new RateLimitException('TikTok rate limit exceeded.', $code, $requestId, $status);
            }

            if ($status === 401 || $status === 403 || in_array($code, [40101, 40102, 40104, 40105, 40110], true)) {
                throw new AuthenticationException('TikTok authorization failed.', $code, $requestId, $status);
            }

            if ($status < 200 || $status >= 300) {
                throw new HttpException('Unexpected HTTP status: ' . $status, $code, $requestId, $status);
            }

            if ($code !== 0) {
                throw new ApiException('TikTok API rejected the request.', $code, $requestId, $status);
            }

            // Rebind the request ID before mapping nested response fields.
            return JsonObject::decode($envelope->toJson(), $requestId)->object('data');
        }
    }

    /** @return array<string, string> */
    public function __debugInfo(): array
    {
        return ['credentials' => '[redacted]'];
    }

    private function retryDelay(ResponseInterface $response, int $attempt): int|null
    {
        $header = $response->getHeaderLine('Retry-After');

        if ($header === '') {
            return 100_000 * (2 ** $attempt);
        }

        if (ctype_digit($header)) {
            $seconds = (int) $header;
        } else {
            $date = \DateTimeImmutable::createFromFormat('D, d M Y H:i:s \G\M\T', $header, new \DateTimeZone('UTC'));
            $seconds = $date === false ? -1 : max(0, $date->getTimestamp() - time());
        }

        if ($seconds < 0 || $seconds > 30) {
            return null;
        }

        return $seconds * 1_000_000;
    }
}
