<?php

declare(strict_types=1);

namespace App\Catalog\Application\ReadModel;

use App\Catalog\Domain\Model\ProductHistory;
use App\Catalog\Domain\Model\ProductStatus;

final class ProductHistoryRow
{
    private const array FIELD_LABELS = [
        'name' => 'Название',
        'sku' => 'Артикул',
        'category' => 'Категория',
        'price' => 'Цена',
        'description' => 'Описание',
        'status' => 'Статус',
    ];

    /**
     * @return array{
     *     occurredAt: string,
     *     actionLabel: string,
     *     badgeClass: string,
     *     actorLabel: string,
     *     changes: list<array{label: string, from: string|null, to: string}>
     * }
     */
    public static function fromHistory(ProductHistory $history): array
    {
        $changes = [];

        foreach ($history->getChanges() as $field => $change) {
            $changes[] = [
                'label' => self::FIELD_LABELS[$field] ?? $field,
                'from' => array_key_exists('from', $change)
                    ? self::formatValue($field, $change['from'])
                    : null,
                'to' => self::formatValue($field, $change['to'] ?? null),
            ];
        }

        return [
            'occurredAt' => $history->getOccurredAt()->format('d.m.Y H:i'),
            'actionLabel' => $history->getAction()->label(),
            'badgeClass' => $history->getAction()->badgeClass(),
            'actorLabel' => $history->getActorLabel(),
            'changes' => $changes,
        ];
    }

    private static function formatValue(string $field, mixed $value): string
    {
        if (null === $value || '' === $value) {
            return '—';
        }

        if ('status' === $field) {
            $status = ProductStatus::tryFrom((string) $value);

            return $status?->label() ?? (string) $value;
        }

        return (string) $value;
    }
}
