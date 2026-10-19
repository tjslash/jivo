<?php

namespace App\Http\Requests\Jivo;

use Illuminate\Foundation\Http\FormRequest;

class RequestJivoChatRatingRequest extends FormRequest
{
    /**
     * Разрешает отправку запроса оценки чата.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Возвращает правила проверки запроса оценки чата.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }
}
