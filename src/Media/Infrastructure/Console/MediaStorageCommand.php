<?php

declare(strict_types=1);

namespace App\Media\Infrastructure\Console;

use Aws\Exception\AwsException;
use Aws\S3\S3Client;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:media:storage',
    description: 'Создаёт и проверяет публичный S3-бакет для медиа',
)]
final class MediaStorageCommand extends Command
{
    public function __construct(
        private readonly S3Client $s3Client,
        private readonly string $bucket,
        private readonly string $region,
        private readonly string $endpoint,
        private readonly string $publicUrl,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('check', null, InputOption::VALUE_NONE, 'Только проверить, ничего не менять')
            ->setHelp(<<<'HELP'
Создаёт бакет и разрешает анонимное чтение объектов.
Идемпотентна: можно запускать повторно.

  bin/console app:media:storage
  bin/console app:media:storage --check
HELP);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $checkOnly = (bool) $input->getOption('check');

        $io->title('S3 media storage');
        $io->writeln(sprintf('Endpoint: %s', '' !== $this->endpoint ? $this->endpoint : 'AWS default'));
        $io->writeln(sprintf('Region: %s', $this->region));
        $io->writeln(sprintf('Bucket: %s', $this->bucket));
        $io->writeln(sprintf('Public URL: %s', '' !== $this->publicUrl ? $this->publicUrl : '(не задан)'));

        if ('' === $this->publicUrl) {
            $io->warning('MEDIA_PUBLIC_URL пуст — ссылки на картинки не будут собираться.');
        }

        try {
            $exists = $this->bucketExists($this->bucket);

            if (!$exists && $checkOnly) {
                $io->error(sprintf('Бакет "%s" не найден. Запусти команду без --check.', $this->bucket));

                return Command::FAILURE;
            }

            if (!$exists) {
                $this->createBucket($this->bucket);
                $io->writeln(sprintf('Создан бакет <info>%s</info>', $this->bucket));
            }

            if (!$checkOnly) {
                $this->allowPublicRead($this->bucket);
            }

            $publicRead = $this->isPublicReadAllowed($this->bucket);

            $io->table(['Bucket', 'Exists', 'Public read'], [
                [$this->bucket, 'yes', $publicRead ? 'yes' : 'no'],
            ]);

            if (!$publicRead) {
                $io->error('Публичное чтение не настроено. Запусти команду без --check.');

                return Command::FAILURE;
            }
        } catch (\Throwable $exception) {
            $message = $exception instanceof AwsException
                ? ($exception->getAwsErrorMessage() ?? $exception->getMessage())
                : $exception->getMessage();

            $io->error($message);

            return Command::FAILURE;
        }

        $io->success($checkOnly ? 'Проверка пройдена.' : 'Хранилище готово.');

        return Command::SUCCESS;
    }

    private function bucketExists(string $name): bool
    {
        try {
            $this->s3Client->headBucket(['Bucket' => $name]);

            return true;
        } catch (AwsException $exception) {
            if (404 === $exception->getStatusCode()) {
                return false;
            }

            throw $exception;
        }
    }

    private function createBucket(string $name): void
    {
        $params = ['Bucket' => $name];

        if ('us-east-1' !== $this->region) {
            $params['CreateBucketConfiguration'] = [
                'LocationConstraint' => $this->region,
            ];
        }

        try {
            $this->s3Client->createBucket($params);
        } catch (AwsException $exception) {
            if ('BucketAlreadyOwnedByYou' === $exception->getAwsErrorCode()) {
                return;
            }

            throw $exception;
        }
    }

    private function allowPublicRead(string $name): void
    {
        $policy = [
            'Version' => '2012-10-17',
            'Statement' => [
                [
                    'Sid' => 'PublicReadGetObject',
                    'Effect' => 'Allow',
                    'Principal' => '*',
                    'Action' => 's3:GetObject',
                    'Resource' => sprintf('arn:aws:s3:::%s/*', $name),
                ],
            ],
        ];

        $this->s3Client->putBucketPolicy([
            'Bucket' => $name,
            'Policy' => json_encode($policy, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
        ]);
    }

    private function isPublicReadAllowed(string $name): bool
    {
        try {
            $result = $this->s3Client->getBucketPolicy(['Bucket' => $name]);
        } catch (AwsException $exception) {
            if (404 === $exception->getStatusCode() || 'NoSuchBucketPolicy' === $exception->getAwsErrorCode()) {
                return false;
            }

            throw $exception;
        }

        try {
            $policy = json_decode((string) $result->get('Policy'), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return false;
        }

        if (!is_array($policy) || !is_array($policy['Statement'] ?? null)) {
            return false;
        }

        foreach ($policy['Statement'] as $statement) {
            if (!is_array($statement) || 'Allow' !== ($statement['Effect'] ?? null)) {
                continue;
            }

            if (!$this->isPublicPrincipal($statement['Principal'] ?? null)) {
                continue;
            }

            if (!in_array('s3:GetObject', (array) ($statement['Action'] ?? []), true)) {
                continue;
            }

            if (!in_array(sprintf('arn:aws:s3:::%s/*', $name), (array) ($statement['Resource'] ?? []), true)) {
                continue;
            }

            return true;
        }

        return false;
    }

    private function isPublicPrincipal(mixed $principal): bool
    {
        if ('*' === $principal) {
            return true;
        }

        if (!is_array($principal)) {
            return false;
        }

        foreach ($principal as $value) {
            if ($this->isPublicPrincipal($value)) {
                return true;
            }
        }

        return false;
    }
}
