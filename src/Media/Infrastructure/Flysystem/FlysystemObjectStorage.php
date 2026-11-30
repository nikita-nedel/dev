<?php

declare(strict_types=1);

namespace App\Media\Infrastructure\Flysystem;

use App\Media\Application\Port\ObjectStorageInterface;
use League\Flysystem\FilesystemOperator;

final readonly class FlysystemObjectStorage implements ObjectStorageInterface
{
    public function __construct(
        private FilesystemOperator $storage,
    ) {
    }

    public function writeStream(
        string $key,
        mixed $stream,
        string $mimeType,
        string $cacheControl,
    ): void {
        $this->storage->writeStream($key, $stream, [
            'ContentType' => $mimeType,
            'CacheControl' => $cacheControl,
            'ContentDisposition' => 'inline',
        ]);
    }

    public function delete(string $key): void
    {
        $this->storage->delete($key);
    }

    public function exists(string $key): bool
    {
        return $this->storage->fileExists($key);
    }
}
