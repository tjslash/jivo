<?php

namespace App\Jobs;

use App\Enums\CrmRequestStatus;
use App\Models\CrmRequest;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendCrmRequest implements ShouldQueue
{
    use Dispatchable, Queueable;

    /**
     * Максимальное количество попыток отправки.
     */
    public int $tries = 5;

    /**
     * Создаёт задание отправки обращения в CRM.
     *
     * @param  int  $crmRequestId  Идентификатор отправляемого обращения.
     */
    public function __construct(public int $crmRequestId) {}

    /**
     * Возвращает паузы между повторными попытками в секундах.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 300, 600];
    }

    /**
     * Отправляет обращение в CRM через REST API и сохраняет результат.
     */
    public function handle(): void
    {
        $crmRequest = CrmRequest::query()->with('chat')->find($this->crmRequestId);

        if ($crmRequest === null || $crmRequest->status === CrmRequestStatus::Sent) {
            return;
        }

        $url = (string) config('services.crm.create_request_url');
        $payload = [
            'chat_id' => $crmRequest->chat->jivo_chat_id,
            'user_id' => $crmRequest->user->joomla_user_id,
            'order_group' => $crmRequest->user->joomla_group_id,
            'request_id' => $crmRequest->id,
            'phone' => $crmRequest->phone,
            'name' => $crmRequest->name,
            'title' => $crmRequest->title,
            'city' => $crmRequest->city,
            'email' => $crmRequest->email,
            'comment' => $crmRequest->comment,
        ];

        Log::info('Отправка обращения в CRM', ['crm_request_id' => $crmRequest->id, 'url' => $url, 'payload' => $payload]);

        $response = Http::withHeaders(['X-Api-Key' => (string) config('services.crm.api_key')])->acceptJson()->asJson()->timeout(15)->post($url, $payload);

        $crmRequest->forceFill([
            'response_status' => $response->status(),
            'response' => $response->json() ?? ['body' => mb_substr($response->body(), 0, 2000)],
        ]);

        if ($response->failed()) {
            $crmRequest->forceFill(['error' => 'CRM вернула HTTP '.$response->status()])->save();
            $response->throw();
        }

        $crmRequest->forceFill([
            'status' => CrmRequestStatus::Sent,
            'error' => null,
            'sent_at' => now(),
        ])->save();
    }

    /**
     * Фиксирует окончательную неудачу отправки.
     *
     * @param  Throwable  $exception  Исключение, прервавшее отправку.
     */
    public function failed(Throwable $exception): void
    {
        CrmRequest::query()->whereKey($this->crmRequestId)->update([
            'status' => CrmRequestStatus::Failed->value,
            'error' => mb_substr($exception->getMessage(), 0, 1000),
        ]);

        Log::error('Не удалось отправить обращение в CRM', [
            'crm_request_id' => $this->crmRequestId,
            'error' => $exception->getMessage(),
        ]);
    }
}
