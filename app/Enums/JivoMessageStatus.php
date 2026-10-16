<?php

namespace App\Enums;

enum JivoMessageStatus: string
{
    /**
     * Отправлено
     */
    case Sended = 'sended';

    /**
     * Доставлено
     */
    case Delivered = 'delivered';

    /**
     * Прочитано
     */
    case Seen = 'seen';

    /**
     * Возвращает следующий статус в цепочке sended -> delivered -> seen.
     *
     * @return self|null Следующий статус или null, если текущий статус финальный.
     */
    public function next(): ?self
    {
        return match ($this) {
            self::Sended => self::Delivered,
            self::Delivered => self::Seen,
            self::Seen => null,
        };
    }

    /**
     * Проверяет допустимость перехода в указанный статус.
     *
     * @param  self  $status  Целевой статус.
     * @return bool Допустим ли переход.
     */
    public function canTransitionTo(self $status): bool
    {
        return $this->next() === $status;
    }
}
