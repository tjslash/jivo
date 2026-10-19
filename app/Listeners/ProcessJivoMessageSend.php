<?php

namespace App\Listeners;

use App\Enums\JivoMessageStatus;
use App\Events\JivoMessageCreated;
use App\Events\JivoMessageSendRequested;
use App\Services\Jivo\JivoChatProcessor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

/**
 * Передаёт запрос на отправку сообщения Jivo в сервис обработки с повторами и dead-letter queue.
 */
class ProcessJivoMessageSend implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Максимальное число попыток отправки.
     */
    public int $tries = 6;

    /**
     * Создаёт экземпляр обработчика.
     *
     * @param  JivoChatProcessor  $processor  Сервис обработки сообщений Jivo.
     */
    public function __construct(protected JivoChatProcessor $processor)
    {
        //
    }

    /**
     * Возвращает паузы между повторными попытками в секундах.
     *
     * @return array<int, int> Нарастающие интервалы повтора.
     */
    public function backoff(): array
    {
        return [10, 30, 60, 300, 900];
    }

    /**
     * Обрабатывает запрос на отправку сообщения Jivo.
     *
     * @param  JivoMessageSendRequested  $event  Событие с данными сообщения.
     */
    public function handle(JivoMessageSendRequested $event): void
    {
        $this->processor->send(
            $event->chat,
            $event->message,
        );
    }

    /**
     * Помечает сообщение недоставленным, когда задача попала в failed_jobs (DLQ).
     *
     * @param  JivoMessageSendRequested  $event  Событие с данными сообщения.
     * @param  Throwable  $exception  Причина окончательного сбоя.
     */
    public function failed(JivoMessageSendRequested $event, Throwable $exception): void
    {
        $message = $event->message->fresh();

        if ($message === null || $message->status !== JivoMessageStatus::Sended) {
            return;
        }

        $message->update(['status' => JivoMessageStatus::Failed]);

        broadcast(new JivoMessageCreated($message->fresh()));
    }
}
