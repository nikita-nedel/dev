<?php

declare(strict_types=1);

namespace App\Media\Application\Port;

interface ObjectStorageInterface
{
    /**
     * @param resource $stream
     */
    public function writeStream(
        string $key,
        mixed $stream,
        string $mimeType,
        string $cacheControl,
    ): void;

    public function delete(string $key): void;

    public function exists(string $key): bool;
}
