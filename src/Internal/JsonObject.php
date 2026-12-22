<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Internal;

use BeSmartAndPro\TikTokBusinessSdk\Exception\InvalidResponseException;
use JsonException;
use stdClass;

/** A read-only view over a JSON object; unknown fields survive round trips. */
final readonly class JsonObject
{
    private function __construct(private stdClass $value, public string|null $requestId = null)
    {
    }

    public static function decode(#[\SensitiveParameter] string $json, string|null $requestId = null): self
    {
        try {
            $value = json_decode($json, false, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        } catch (JsonException) {
            throw new InvalidResponseException('Response is not valid JSON.', requestId: $requestId);
        }

        if (!$value instanceof stdClass) {
            throw new InvalidResponseException('Expected a JSON object.', requestId: $requestId);
        }

        return new self($value, $requestId);
    }

    public function toJson(): string
    {
        return json_encode($this->value, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
    }

    public function string(string $key): string
    {
        $value = $this->value->{$key} ?? null;

        if (!is_string($value)) {
            $this->invalid($key);
        }

        return $value;
    }

    public function optionalString(string $key): string|null
    {
        if (!isset($this->value->{$key})) {
            return null;
        }

        return $this->string($key);
    }

    public function integer(string $key): int
    {
        $value = $this->value->{$key} ?? null;

        if (!is_int($value)) {
            $this->invalid($key);
        }

        return $value;
    }

    public function object(string $key): self
    {
        $value = $this->value->{$key} ?? null;

        if (!$value instanceof stdClass) {
            $this->invalid($key);
        }

        return new self($value, $this->requestId);
    }

    /** @return list<self> */
    public function objects(string $key): array
    {
        $values = $this->value->{$key} ?? null;

        if (!is_array($values) || !array_is_list($values)) {
            $this->invalid($key);
        }

        $result = [];

        foreach ($values as $value) {
            if (!$value instanceof stdClass) {
                $this->invalid($key);
            }

            $result[] = new self($value, $this->requestId);
        }

        return $result;
    }

    /** @return list<string> */
    public function strings(string $key): array
    {
        $values = $this->value->{$key} ?? null;

        if (!is_array($values) || !array_is_list($values)) {
            $this->invalid($key);
        }

        foreach ($values as $value) {
            if (!is_string($value)) {
                $this->invalid($key);
            }
        }

        return $values;
    }

    /** @return list<int> */
    public function integers(string $key): array
    {
        $values = $this->value->{$key} ?? null;

        if (!is_array($values) || !array_is_list($values)) {
            $this->invalid($key);
        }

        foreach ($values as $value) {
            if (!is_int($value)) {
                $this->invalid($key);
            }
        }

        return $values;
    }

    /** @return array<array-key, string|int|float|bool|null> */
    public function scalars(): array
    {
        $result = [];

        foreach (get_object_vars($this->value) as $key => $value) {
            if (!is_scalar($value) && $value !== null) {
                $this->invalid((string) $key);
            }

            $result[$key] = $value;
        }

        return $result;
    }

    private function invalid(string $key): never
    {
        throw new InvalidResponseException('Missing or invalid response field: ' . $key, requestId: $this->requestId);
    }
}
