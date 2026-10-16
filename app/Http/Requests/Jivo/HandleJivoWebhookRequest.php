<?php

namespace App\Http\Requests\Jivo;

use Illuminate\Foundation\Http\FormRequest;

class HandleJivoWebhookRequest extends FormRequest
{
    /**
     * Разрешает приём webhook-запроса от Jivo.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Возвращает правила проверки webhook-события.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }
}
