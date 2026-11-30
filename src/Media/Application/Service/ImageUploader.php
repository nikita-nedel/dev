<?php

declare(strict_types=1);

namespace App\Media\Application\Service;

use App\Media\Application\Dto\ProcessedImage;
use App\Media\Application\Port\ImageProcessorInterface;
use App\Media\Application\Port\ObjectStorageInterface;
use App\Media\Domain\Model\MediaAsset;
use App\Media\Domain\Model\MediaScope;
use App\Media\Domain\Model\MediaVariant;
use App\Media\Domain\Repository\MediaAssetRepositoryInterface;
use App\Shared\Domain\Exception\DomainException;
use App\Shared\Domain\Port\TransactionManagerInterface;
use App\Shared\Domain\ValueObject\Uuid;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final readonly class ImageUploader
{
    public const int MAX_SIZE_BYTES = 10 * 1024 * 1024;
    public const int MAX_PIXELS = 40_000_000;
    public const int MIN_SIDE = 32;
    public const int MAX_SIDE = 10_000;

    /** @var list<string> */
    private const array ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public function __construct(
        private ImageProcessorInterface $processor,
        private ObjectStorageInterface $storage,
        private MediaAssetRepositoryInterface $assets,
        private MediaKeyFactory $keyFactory,
        private TransactionManagerInterface $transactions,
    ) {
    }

    public function upload(UploadedFile $file, MediaScope $scope): MediaAsset
    {
        $this->assertValid($file);

        $sourcePath = $file->getPathname();
        $info = @getimagesize($sourcePath);

        if (false === $info) {
            throw new DomainException('Файл не является изображением.');
        }

        $width = (int) $info[0];
        $height = (int) $info[1];
        $mimeType = (string) ($info['mime'] ?? '');

        if (!in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
            throw new DomainException('Поддерживаются только JPEG, PNG и WebP.');
        }

        if ($width < self::MIN_SIDE || $height < self::MIN_SIDE) {
            throw new DomainException(sprintf('Минимальный размер изображения — %d×%d px.', self::MIN_SIDE, self::MIN_SIDE));
        }

        if ($width > self::MAX_SIDE || $height > self::MAX_SIDE || $width * $height > self::MAX_PIXELS) {
            throw new DomainException('Изображение слишком большое по пикселям.');
        }

        $assetId = Uuid::generate();
        $variants = [];
        $uploadedKeys = [];

        try {
            foreach ($scope->presets() as $preset) {
                try {
                    $processed = $this->processor->process($sourcePath, $preset);
                } catch (\RuntimeException $exception) {
                    throw new DomainException('Не удалось обработать изображение: файл повреждён.', 0, $exception);
                }

                try {
                    $key = $this->keyFactory->forPreset($scope, $assetId->value(), $preset);
                    $this->write($key, $processed);
                    $uploadedKeys[] = $key;

                    $variants[] = new MediaVariant(
                        $preset->name,
                        $key,
                        $processed->width,
                        $processed->height,
                        $processed->size,
                        $processed->mimeType,
                    );
                } finally {
                    if (is_file($processed->path)) {
                        unlink($processed->path);
                    }
                }
            }

            if ([] === $variants) {
                throw new \RuntimeException('Не удалось сгенерировать варианты изображения.');
            }

            $primary = $variants[0];

            $asset = MediaAsset::create(
                id: $assetId,
                scope: $scope,
                mimeType: $mimeType,
                width: $primary->width,
                height: $primary->height,
                variants: $variants,
            );

            $this->transactions->transactional(function () use ($asset): void {
                $this->assets->add($asset);
                $this->assets->flush();
            });

            return $asset;
        } catch (\Throwable $exception) {
            $this->cleanUp($uploadedKeys);

            throw $exception;
        }
    }

    public function delete(MediaAsset $asset): void
    {
        foreach ($asset->getVariants() as $variant) {
            $this->storage->delete($variant->key);
        }

        $this->transactions->transactional(function () use ($asset): void {
            $this->assets->remove($asset);
            $this->assets->flush();
        });
    }

    private function assertValid(UploadedFile $file): void
    {
        if (!$file->isValid()) {
            throw new DomainException('Не удалось загрузить файл: ' . $file->getErrorMessage());
        }

        $size = $file->getSize();

        if (false === $size || 0 >= $size) {
            throw new DomainException('Файл пустой.');
        }

        if ($size > self::MAX_SIZE_BYTES) {
            $message = sprintf(
                'Файл больше %d МБ.',
                intdiv(self::MAX_SIZE_BYTES, 1024 * 1024),
            );

            throw new DomainException($message);
        }
    }

    private function write(string $key, ProcessedImage $image): void
    {
        $stream = fopen($image->path, 'rb');

        if (false === $stream) {
            throw new \RuntimeException(sprintf('Не удалось открыть "%s".', $image->path));
        }

        try {
            $this->storage->writeStream(
                $key,
                $stream,
                $image->mimeType,
                'public, max-age=31536000, immutable',
            );
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    /**
     * @param list<string> $keys
     */
    private function cleanUp(array $keys): void
    {
        foreach ($keys as $key) {
            try {
                $this->storage->delete($key);
            } catch (\Throwable) {
            }
        }
    }
}
