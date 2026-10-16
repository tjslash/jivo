<?php

namespace App\Http\Requests\Jivo;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendJivoMessageRequest extends FormRequest
{
    /**
     * Разрешает отправку сообщения в Jivo.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Возвращает правила проверки исходящего сообщения.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['nullable', 'string', 'in:TEXT,VIDEO,PHOTO,AUDIO,VOICE,DOCUMENT,LOCATION'],
            'text' => [
                'nullable',
                'string',
                'max:5000',
                Rule::requiredIf(fn (): bool => ($this->input('type') ?? 'TEXT') === 'TEXT'),
            ],
            'file' => [
                'nullable',
                'file',
                'max:102400',
                'mimes:jpg,jpeg,png,gif,webp,mp4,mov,webm,mp3,wav,ogg,m4a,pdf,doc,docx,xls,xlsx,txt,zip',
                Rule::requiredIf(fn (): bool => in_array($this->input('type'), ['VIDEO', 'PHOTO', 'AUDIO', 'VOICE', 'DOCUMENT'], true)),
            ],
            'latitude' => [
                'nullable',
                'numeric',
                'between:-90,90',
                Rule::requiredIf(fn (): bool => $this->input('type') === 'LOCATION'),
            ],
            'longitude' => [
                'nullable',
                'numeric',
                'between:-180,180',
                Rule::requiredIf(fn (): bool => $this->input('type') === 'LOCATION'),
            ],
        ];
    }
}
