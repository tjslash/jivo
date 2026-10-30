<?php

namespace App\Ai\Tools;

use App\Logging\AuditLogger;
use App\Models\JivoChat;
use Illuminate\Support\Str;
use Laravel\Ai\Contracts\Tool;

abstract class SupportBotTool implements Tool
{
    /**
     * @param  JivoChat  $chat  Чат, в котором вызывается инструмент.
     * @param  AuditLogger  $auditLogger  Сервис для записи в журнал аудита.
     */
    public function __construct(
        protected readonly JivoChat $chat,
        protected readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Возвращает стабильное имя инструмента для модели.
     */
    public function name(): string
    {
        return Str::snake(class_basename(static::class));
    }

    /**
     * Фиксирует вызов инструмента в журнале аудита.
     *
     * @param  array<string, mixed>  $arguments  Аргументы вызова.
     * @param  mixed  $result  Результат вызова.
     */
    protected function audit(array $arguments, mixed $result): void
    {
        $this->auditLogger->record('bot.tool_called', $this->chat, [
            'tool' => class_basename(static::class),
            'arguments' => $arguments,
            'result' => $result,
        ], departmentId: $this->chat->department_id);
    }
}
