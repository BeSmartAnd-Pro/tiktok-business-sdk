<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Dto;

/** @template T */
final readonly class Page
{
    /** @param list<T> $items */
    public function __construct(public array $items, public PageInfo $pageInfo, public string|null $requestId)
    {
    }
}
