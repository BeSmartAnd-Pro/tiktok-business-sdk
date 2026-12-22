<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Tests\Support;

use RuntimeException;

final class Fixture
{
    public static function read(string $name): string
    {
        $json = file_get_contents(__DIR__ . '/../Fixtures/' . $name . '.json');

        if ($json === false) {
            throw new RuntimeException('Fixture could not be read.');
        }

        return $json;
    }
}
