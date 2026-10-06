<?php

namespace App\Events;

use App\Models\JivoMessage;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Уведомляет клиентов Reverb о новом или обновлённом сообщении чата.
 */
class JivoMessageCreated implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    /**
     * Создаёт событие сообщения чата.
     *
     * @param  JivoMessage  $message  Сообщение для публикации.
     */
    public function __construct(public JivoMessage $message) {}

    /**
     * Возвращает канал конкретного чата.
     *
     * @return array<int, Channel> Каналы публикации события.
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('jivo-chat.'.$this->message->jivo_chat_id),
        ];
    }

    /**
     * Задаёт имя события на клиенте.
     */
    public function broadcastAs(): string
    {
        return 'message.created';
    }

    /**
     * Формирует безопасную структуру сообщения для клиента.
     *
     * @return array<string, mixed> Данные сообщения.
     */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->message->id,
            'type' => $this->message->type,
            'text' => $this->message->text,
            'button_id' => $this->message->button_id,
            'file' => $this->message->file,
            'fileName' => $this->message->fileName,
            'file_size' => $this->message->file_size,
            'mime_type' => $this->message->mime_type,
            'thumb' => $this->message->thumb,
            'latitude' => $this->message->latitude,
            'longitude' => $this->message->longitude,
            'direction' => $this->message->direction,
            'delivered' => $this->message->delivered,
            'sender_name' => $this->message->sender_name,
            'agent_id' => $this->message->agent_id,
            'timestamp' => $this->message->timestamp,
            'created_at' => $this->message->created_at?->toIso8601String(),
        ];
    }
}
