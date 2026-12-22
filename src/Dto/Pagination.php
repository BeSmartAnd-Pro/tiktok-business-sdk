<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Dto;

use InvalidArgumentException;

final readonly class Pagination
{
    public function __construct(public int $page = 1, public int $pageSize = 100)
    {
        if ($page < 1 || $pageSize < 1 || $pageSize > 1000) {
            throw new InvalidArgumentException('Page must be positive and page size must be within 1..1000.');
        }
    }
}
