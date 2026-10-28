<?php

namespace App\Http\Requests\Profile;

use App\Enums\NotificationChannel;
use App\Enums\UserStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    /**
     * Проверяет право пользователя изменять собственный профиль.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->can('update', $user);
    }

    /**
     * Подготавливает данные: гарантирует наличие списка каналов и их идентификаторов.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'channels' => $this->input('channels', []),
            'channel_addresses' => $this->input('channel_addresses', []),
        ]);
    }

    /**
     * Возвращает правила проверки данных профиля.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $enabledChannels = $this->input('channels');
        $enabledChannels = is_array($enabledChannels) ? $enabledChannels : [];

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'phone' => [
                'nullable',
                'string',
                'max:32',
                Rule::unique('users', 'phone')->ignore($user?->id),
            ],
            'position' => ['nullable', 'string', 'max:64'],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'status' => ['required', Rule::enum(UserStatus::class)],
            'channels' => ['array'],
            'channels.*' => ['string', 'distinct', Rule::enum(NotificationChannel::class)],
            'channel_addresses' => ['array'],
            'channel_addresses.sms' => ['nullable', 'string', 'max:32', Rule::requiredIf(in_array(NotificationChannel::Sms->value, $enabledChannels, true))],
            'channel_addresses.telegram' => ['nullable', 'string', 'max:255', Rule::requiredIf(in_array(NotificationChannel::Telegram->value, $enabledChannels, true))],
            'channel_addresses.max' => ['nullable', 'string', 'max:255', Rule::requiredIf(in_array(NotificationChannel::Max->value, $enabledChannels, true))],
            'channel_addresses.email' => ['nullable', 'string', 'email', 'max:255', Rule::requiredIf(in_array(NotificationChannel::Email->value, $enabledChannels, true))],
        ];
    }
}
