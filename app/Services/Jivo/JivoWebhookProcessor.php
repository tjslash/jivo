<?php

namespace App\Services\Jivo;

use App\Models\JivoChat;
use App\Models\JivoClient;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Выполняет бизнес-обработку webhook-событий Jivo.
 */
class JivoWebhookProcessor
{
    /**
     * Обрабатывает payload события Jivo.
     *
     * @param  array  $payload  Данные webhook-события.
     */
    public function handle(array $payload): void
    {
        $eventName = $payload['event_name'] ?? null;

        try {
            match ($eventName) {
                'chat_accepted' => $this->handleChatAccepted($payload),
                'client_updated' => $this->handleClientUpdated($payload),
                'chat_updated' => $this->handleChatUpdated($payload),
                'chat_finished' => $this->handleChatFinished($payload),
                default => Log::channel('jivo')->debug('Unhandled Jivo event', ['event' => $eventName]),
            };
        } catch (\Throwable $e) {
            Log::channel('jivo')->error('Jivo Webhook Processing Error', [
                'event' => $eventName,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    /**
     * Обрабатывает событие принятия чата.
     *
     * @param  array  $payload  Данные события.
     */
    protected function handleChatAccepted(array $payload): void
    {
        DB::transaction(function () use ($payload) {
            $visitor = $payload['visitor'] ?? [];
            $session = $payload['session'] ?? [];
            $geoIp = $session['geoip'] ?? [];
            $page = $payload['page'] ?? [];
            $agent = $payload['agent'] ?? [];
            $assignedAgent = $payload['assigned_agent'] ?? [];

            $now = now();
            $clientId = (string) ($visitor['number'] ?? uniqid('jivo_'));
            $clientData = [
                'jivo_client_id' => $clientId,
                'name' => $visitor['name'] ?? null,
                'email' => $visitor['email'] ?? null,
                'phone' => $visitor['phone'] ?? null,
                'description' => $visitor['description'] ?? null,
                'chats_count' => $visitor['chats_count'] ?? 0,
                'assigned_agent_id' => $assignedAgent['id'] ?? null,
                'assigned_agent_name' => $assignedAgent['name'] ?? null,
                'assigned_agent_email' => $assignedAgent['email'] ?? null,
                'updated_at' => $now,
                'created_at' => $now,
            ];

            JivoClient::query()->upsert(
                [$clientData],
                ['jivo_client_id'],
                array_keys(array_diff_key($clientData, [
                    'jivo_client_id' => true,
                    'created_at' => true,
                ])),
            );
            $client = JivoClient::query()
                ->where('jivo_client_id', $clientId)
                ->firstOrFail();

            $chatData = [
                'jivo_chat_id' => $payload['chat_id'],
                'jivo_client_id' => $client->id,
                'page_url' => $page['url'] ?? null,
                'page_title' => $page['title'] ?? null,
                'utm_source' => $session['utm_json']['source'] ?? null,
                'utm_campaign' => $session['utm_json']['campaign'] ?? null,
                'utm_medium' => $session['utm_json']['medium'] ?? null,
                'utm_content' => $session['utm_json']['content'] ?? null,
                'utm_term' => $session['utm_json']['term'] ?? null,
                'geo_country' => $geoIp['country'] ?? null,
                'geo_city' => $geoIp['city'] ?? null,
                'geo_ip' => $session['ip_addr'] ?? null,
                'agent_id' => $agent['id'] ?? null,
                'agent_name' => $agent['name'] ?? null,
                'agent_email' => $agent['email'] ?? null,
                'status' => 'accepted',
                'accepted_at' => Carbon::createFromTimestamp($payload['event_timestamp'] ?? now()->timestamp),
                'updated_at' => $now,
                'created_at' => $now,
            ];

            JivoChat::query()->upsert(
                [$chatData],
                ['jivo_chat_id'],
                array_keys(array_diff_key($chatData, ['jivo_chat_id' => true, 'created_at' => true])),
            );
        });
    }

    /**
     * Обрабатывает событие обновления клиента.
     *
     * @param  array  $payload  Данные события.
     */
    protected function handleClientUpdated(array $payload): void
    {
        $visitor = $payload['visitor'] ?? [];
        $assignedAgent = $payload['assigned_agent'] ?? [];
        $clientId = $payload['client_id'] ?? $visitor['number'] ?? null;

        if (! $clientId) {
            return;
        }

        JivoClient::updateOrCreate(
            ['jivo_client_id' => (string) $clientId],
            [
                'name' => $visitor['name'] ?? null,
                'email' => $visitor['email'] ?? null,
                'phone' => $visitor['phone'] ?? null,
                'description' => $visitor['description'] ?? null,
                'chats_count' => $visitor['chats_count'] ?? 0,
                'assigned_agent_id' => $assignedAgent['id'] ?? null,
                'assigned_agent_name' => $assignedAgent['name'] ?? null,
                'assigned_agent_email' => $assignedAgent['email'] ?? null,
            ],
        );
    }

    /**
     * Обрабатывает событие обновления чата.
     *
     * @param  array  $payload  Данные события.
     */
    protected function handleChatUpdated(array $payload): void
    {
        $chatId = $payload['chat_id'] ?? null;

        if (! $chatId) {
            return;
        }

        $chat = JivoChat::where('jivo_chat_id', $chatId)->first();

        if (! $chat) {
            return;
        }

        $visitor = $payload['visitor'] ?? [];

        if ($chat->client) {
            $chat->client->update([
                'name' => $visitor['name'] ?? $chat->client->name,
                'email' => $visitor['email'] ?? $chat->client->email,
                'phone' => $visitor['phone'] ?? $chat->client->phone,
            ]);
        }
    }

    /**
     * Обрабатывает событие завершения чата.
     *
     * @param  array  $payload  Данные события.
     */
    protected function handleChatFinished(array $payload): void
    {
        $chatId = $payload['chat_id'] ?? null;

        if (! $chatId) {
            return;
        }

        $chat = JivoChat::where('jivo_chat_id', $chatId)->first();

        if (! $chat) {
            return;
        }

        $chat->update([
            'status' => 'finished',
            'finished_at' => Carbon::createFromTimestamp($payload['event_timestamp'] ?? now()->timestamp),
        ]);
    }
}
