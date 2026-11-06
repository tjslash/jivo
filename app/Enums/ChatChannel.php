<?php

namespace App\Enums;

enum ChatChannel: string
{
    /**
     * Виджет на сайте
     */
    case Widget = 'widget';

    /**
     * Дром.ру
     */
    case Drom = 'drom';

    /**
     * Авито
     */
    case Avito = 'avito';

    /**
     * Возвращает название канала для интерфейса.
     */
    public function label(): string
    {
        return match ($this) {
            self::Widget => 'Сайт',
            self::Drom => 'Дром.ру',
            self::Avito => 'Авито',
        };
    }

    /**
     * Возвращает список каналов для выпадающих списков интерфейса.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (self $channel): array => [
                'value' => $channel->value,
                'label' => $channel->label(),
            ],
            self::cases(),
        );
    }
}
