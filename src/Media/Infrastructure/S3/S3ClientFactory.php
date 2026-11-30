<?php

declare(strict_types=1);

namespace App\Media\Infrastructure\S3;

use Aws\S3\S3Client;

final class S3ClientFactory
{
    public static function create(
        string $endpoint,
        bool $pathStyle,
        string $region,
        string $accessKey,
        string $secretKey,
    ): S3Client {
        $config = [
            'version' => '2006-03-01',
            'region' => '' !== $region ? $region : 'us-east-1',
            'retries' => 3,
            'http' => [
                'connect_timeout' => 2.0,
                'timeout' => 30.0,
            ],
        ];

        if ('' !== $accessKey && '' !== $secretKey) {
            $config['credentials'] = [
                'key' => $accessKey,
                'secret' => $secretKey,
            ];
        }

        if ('' !== $endpoint) {
            $config['endpoint'] = $endpoint;
            $config['use_path_style_endpoint'] = $pathStyle;
        }

        return new S3Client($config);
    }
}
