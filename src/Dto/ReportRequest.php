<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Dto;

use BeSmartAndPro\TikTokBusinessSdk\Enum\ReportLevel;
use BeSmartAndPro\TikTokBusinessSdk\Internal\Validate;
use DateTimeImmutable;
use InvalidArgumentException;

/** Single-advertiser BASIC auction report in the advertiser's time zone. */
final readonly class ReportRequest
{
    /**
     * @param list<string> $dimensions
     * @param list<string> $metrics
     */
    public function __construct(
        public string $advertiserId,
        public string $startDate,
        public string $endDate,
        public ReportLevel $level,
        public array $dimensions,
        public array $metrics,
        public Pagination $pagination = new Pagination(),
    ) {
        Validate::text($advertiserId, 'advertiserId');
        Validate::strings($dimensions, 'dimensions');
        Validate::strings($metrics, 'metrics');

        foreach ([$startDate, $endDate] as $date) {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

            if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
                throw new InvalidArgumentException('Dates must be valid calendar dates in YYYY-MM-DD format.');
            }
        }

        if ($startDate > $endDate) {
            throw new InvalidArgumentException('Start date must not be after end date.');
        }
    }

    /** @return array<string, string|int> */
    public function query(): array
    {
        return [
            'advertiser_id' => $this->advertiserId,
            'report_type' => 'BASIC',
            'service_type' => 'AUCTION',
            'data_level' => $this->level->value,
            'dimensions' => json_encode($this->dimensions, JSON_THROW_ON_ERROR),
            'metrics' => json_encode($this->metrics, JSON_THROW_ON_ERROR),
            'start_date' => $this->startDate,
            'end_date' => $this->endDate,
            'page' => $this->pagination->page,
            'page_size' => $this->pagination->pageSize,
        ];
    }
}
