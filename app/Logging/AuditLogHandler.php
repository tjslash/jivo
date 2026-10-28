<?php

namespace App\Logging;

use App\Jobs\PersistAuditLog;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\LogRecord;
use UnexpectedValueException;

class AuditLogHandler extends AbstractProcessingHandler
{
    /**
     * Записывает запись аудита в очередь для последующего сохранения.
     *
     * @param  LogRecord  $record  Запись журнала.
     */
    protected function write(LogRecord $record): void
    {
        $context = $record->context;

        foreach (['user_id', 'department_id', 'entity_type', 'entity_id', 'payload'] as $key) {
            if (! array_key_exists($key, $context)) {
                throw new UnexpectedValueException("В контексте аудита отсутствует поле {$key}.");
            }
        }

        $userId = $context['user_id'];
        $departmentId = $context['department_id'];
        $entityType = $context['entity_type'];
        $entityId = $context['entity_id'];
        $payload = $context['payload'];

        if (
            ($userId !== null && ! is_numeric($userId))
            || ($departmentId !== null && ! is_numeric($departmentId))
            || ($entityType !== null && ! is_string($entityType))
            || ($entityId !== null && ! is_int($entityId) && ! is_string($entityId))
            || ! is_array($payload)
        ) {
            throw new UnexpectedValueException('Контекст аудита имеет неверную структуру.');
        }

        PersistAuditLog::dispatch(
            is_numeric($userId) ? (int) $userId : null,
            is_numeric($departmentId) ? (int) $departmentId : null,
            $record->message,
            $entityType,
            $entityId,
            $payload,
            $record->datetime->format(DATE_ATOM),
        );
    }
}
