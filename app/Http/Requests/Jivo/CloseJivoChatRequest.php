<?php

namespace App\Http\Requests\Jivo;

use Illuminate\Foundation\Http\FormRequest;

class CloseJivoChatRequest extends FormRequest
{
    /**
     * Разрешает отправку запроса на закрытие чата.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Возвращает правила проверки запроса закрытия чата.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }
}
