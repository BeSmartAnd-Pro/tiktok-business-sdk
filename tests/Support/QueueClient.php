<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Tests\Support;

use LogicException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class QueueClient implements ClientInterface
{
    /** @var list<RequestInterface> */
    private array $requests = [];

    /** @param list<ResponseInterface|ClientExceptionInterface> $responses */
    public function __construct(private array $responses)
    {
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;
        $response = array_shift($this->responses);

        if ($response instanceof ClientExceptionInterface) {
            throw $response;
        }

        if ($response === null) {
            throw new LogicException('Unexpected additional HTTP request.');
        }

        return $response;
    }

    public function request(int $index = 0): RequestInterface
    {
        return $this->requests[$index] ?? throw new LogicException('Request was not sent.');
    }

    public function count(): int
    {
        return count($this->requests);
    }
}
