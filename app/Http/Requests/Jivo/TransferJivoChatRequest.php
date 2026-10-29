<?php

namespace App\Http\Requests\Jivo;

use App\Enums\JivoChatTransferReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransferJivoChatRequest extends FormRequest
{
    /**
     * Разрешает передачу чата; доступ к нему проверяет политика маршрута.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Возвращает правила проверки параметров передачи чата.
     *
     * @return array<string, array<mixed>> Правила проверки запроса.
     */
    public function rules(): array
    {
        return [
            'manager_id' => ['required', 'integer', 'min:1', 'exists:users,id'],
            'reason' => ['required', Rule::enum(JivoChatTransferReason::class)],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
