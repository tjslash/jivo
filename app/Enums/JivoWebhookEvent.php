<?php

namespace App\Enums;

enum JivoWebhookEvent: string
{
    /**
     * Событие о новом сообщение клиента, на которое бот-провайдеру надопредоставить варианты ответа
     */
    case ClientMessage = 'CLIENT_MESSAGE';

    /**
     * Событие о том, что в данный момент нету ни одного доступного операторав сети, которые могли бы принять чат
     */
    case AgentUnavailable = 'AGENT_UNAVAILABLE';

    /**
     * Событие о закрытие чата
     */
    case ChatClosed = 'CHAT_CLOSED';

    /**
     * Событие об оценке в виджете с результатами оценки пользователя
     */
    case ClientRated = 'CLIENT_RATED';

    /**
     * Событие о наборе текста клиентом в виджете
     */
    case ClientTyping = 'CLIENT_TYPING';

    /**
     * Незавершенное сообщение от клиента
     */
    case ClientUnfinishedMessage = 'CLIENT_UNFINISHED_MESSAGE';

    /**
     * Событие о том, что произошло обновление контактов после события REQUEST_CONTACT
     */
    case ClientUpdated = 'CLIENT_UPDATED';

    /**
     * Обновление статуса сообщения - доставлено, прочитано
     */
    case ClientStatusMessage = 'CLIENT_STATUS_MESSAGE';
}
