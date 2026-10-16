<?php

namespace App\Http\Requests\Jivo;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class ReceiveJivoChatMessageRequest extends FormRequest
{
    /**
     * Разрешает приём сообщения из Chat API Jivo.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Возвращает правила проверки входящего сообщения.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'sender.id' => ['required'],
        ];
    }

    /**
     * Возвращает ответ в формате Chat API при ошибке проверки отправителя.
     *
     * @param  Validator  $validator  Валидатор запроса.
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'result' => 'fail',
            'error' => 'sender.id required',
        ], 400));
    }
}
