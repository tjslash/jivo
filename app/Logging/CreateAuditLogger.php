<?php

namespace App\Logging;

use Monolog\Logger;

class CreateAuditLogger
{
    /**
     * Создаёт Monolog-канал для постановки записей аудита в очередь.
     *
     * @param  array<string, mixed>  $config  Конфигурация канала аудита.
     */
    public function __invoke(array $config): Logger
    {
        return new Logger('audit', [
            new AuditLogHandler($config['level'] ?? 'info'),
        ]);
    }
}
