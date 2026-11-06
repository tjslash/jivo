<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\ChatChannel;
use App\Enums\ChatListPeriod;
use App\Enums\JivoChatStatus;
use App\Models\JivoChat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChatListRequest extends FormRequest
{
    /**
     * Проверяет право пользователя просматривать список чатов.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', JivoChat::class) ?? false;
    }

    /**
     * Возвращает правила проверки параметров списка чатов.
     *
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(JivoChatStatus::class)],
            'channel' => ['nullable', Rule::enum(ChatChannel::class)],
            'period' => ['nullable', Rule::enum(ChatListPeriod::class)],
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
