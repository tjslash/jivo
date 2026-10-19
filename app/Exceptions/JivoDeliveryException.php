<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Временная ошибка доставки сообщения в Jivo, при которой отправку нужно повторить.
 */
class JivoDeliveryException extends RuntimeException
{
    /**
     * Создаёт исключение доставки.
     *
     * @param  string  $message  Описание ошибки.
     * @param  Throwable|null  $previous  Исходное исключение.
     */
    public function __construct(string $message, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
