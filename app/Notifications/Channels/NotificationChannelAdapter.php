<?php

namespace App\Notifications\Channels;

use App\Enums\NotificationChannel as NotificationChannelType;
use App\Models\NotificationSetting;
use App\Models\NotificationTemplate;
use App\Models\User;
use App\Notifications\Jivo\ChatLifecycleNotification;
use App\Services\Notifications\NotifierManager;
use App\Services\NotificationTemplateRenderer;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;

abstract class NotificationChannelAdapter
{
    /**
     * Создаёт адаптер канала уведомлений.
     *
     * @param  NotifierManager  $notifierManager  Менеджер отправки уведомлений.
     * @param  NotificationTemplateRenderer  $renderer  Рендерер шаблонов уведомлений.
     */
    public function __construct(
        private readonly NotifierManager $notifierManager,
        private readonly NotificationTemplateRenderer $renderer,
    ) {}

    abstract protected function channel(): NotificationChannelType;

    /**
     * Отправляет уведомление через канал.
     *
     * @param  object  $notifiable  Получатель уведомления.
     * @param  Notification  $notification  Уведомление для отправки.
     */
    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable instanceof User || ! $notification instanceof ChatLifecycleNotification) {
            throw new InvalidArgumentException('Канал поддерживает только оповещения о событиях чата для менеджеров.');
        }

        $setting = $notifiable->notificationSettings()
            ->where('channel', $this->channel()->value)
            ->where('is_active', true)
            ->orderBy('id')
            ->first();

        if (! $setting instanceof NotificationSetting) {
            return;
        }

        $template = NotificationTemplate::query()
            ->where('channel', $this->channel()->value)
            ->where('subject', $notification->templateSubject->value)
            ->orderBy('id')
            ->first();

        if (! $template instanceof NotificationTemplate) {
            Log::warning('Не найден шаблон для оповещения о чате.', [
                'user_id' => $notifiable->id,
                'channel' => $this->channel()->value,
                'subject' => $notification->templateSubject->value,
            ]);

            return;
        }

        $recipient = $this->recipientAddress($notifiable, $setting);

        $this->notifierManager
            ->forChannel($this->channel())
            ->send(
                $recipient,
                $notification->templateSubject->value,
                $this->renderer->render($template, $notification->placeholders($notifiable)),
            );
    }

    /**
     * Возвращает адрес получателя для драйвера канала.
     *
     * @param  User  $user  Пользователь, которому отправляется уведомление.
     * @param  NotificationSetting  $setting  Настройка уведомлений для пользователя.
     * @return string Адрес получателя.
     */
    protected function recipientAddress(User $user, NotificationSetting $setting): string
    {
        $address = $setting->getAttribute('address');

        if (! is_string($address) || trim($address) === '') {
            throw new RuntimeException('Для активного канала оповещений не задан адрес получателя.');
        }

        return $address;
    }
}
