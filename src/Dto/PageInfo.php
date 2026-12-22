<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Dto;

use BeSmartAndPro\TikTokBusinessSdk\Exception\InvalidResponseException;
use BeSmartAndPro\TikTokBusinessSdk\Internal\JsonObject;

final readonly class PageInfo
{
    public function __construct(
        public int $page,
        public int $pageSize,
        public int $totalNumber,
        public int $totalPages,
        private string|null $requestId = null,
    ) {
        if ($page < 1 || $pageSize < 1 || $totalNumber < 0 || $totalPages < 0) {
            throw new InvalidResponseException('Invalid response pagination.', requestId: $requestId);
        }
    }

    public static function fromJson(JsonObject $data): self
    {
        return new self(
            $data->integer('page'),
            $data->integer('page_size'),
            $data->integer('total_number'),
            $data->integer('total_page'),
            $data->requestId,
        );
    }

    public function next(): Pagination|null
    {
        return $this->page < $this->totalPages ? new Pagination($this->page + 1, $this->pageSize) : null;
    }
}
