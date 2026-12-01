<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Media\Application\Port\ObjectStorageInterface;

final class InMemoryObjectStorage implements ObjectStorageInterface
{
    /** @var array<string, string> */
    public array $files = [];

    public function writeStream(string $key, mixed $stream, string $mimeType, string $cacheControl): void
    {
        $contents = stream_get_contents($stream);

        if (false === $contents) {
            throw new \RuntimeException('Cannot read uploaded stream.');
        }

        $this->files[$key] = $contents;
    }

    public function delete(string $key): void
    {
        unset($this->files[$key]);
    }

    public function exists(string $key): bool
    {
        return isset($this->files[$key]);
    }
}
