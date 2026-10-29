<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreCrmRequestRequest extends FormRequest
{
    /**
     * Разрешает отправку запроса; доступ к чату проверяется политикой маршрута.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Возвращает правила проверки данных обращения в CRM.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'max:32'],
            'name' => ['required', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'comment' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * Возвращает названия полей для сообщений об ошибках.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'phone' => 'номер телефона',
            'name' => 'имя',
            'city' => 'город',
            'email' => 'e-mail',
            'comment' => 'комментарий',
        ];
    }
}
