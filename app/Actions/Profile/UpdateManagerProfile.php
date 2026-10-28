<?php

namespace App\Actions\Profile;

use App\Enums\NotificationChannel;
use App\Models\NotificationSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class UpdateManagerProfile
{
    /**
     * Возвращает публичный URL аватара пользователя.
     *
     * @param  User  $user  Пользователь, чей аватар запрашивается.
     */
    public static function avatarUrl(User $user): ?string
    {
        $avatar = $user->avatar;

        if (! is_string($avatar) || $avatar === '') {
            return null;
        }

        if (str_starts_with($avatar, 'http://') || str_starts_with($avatar, 'https://')) {
            return $avatar;
        }

        return Storage::disk('public')->url($avatar);
    }

    /**
     * Обновляет данные профиля менеджера: личные поля, аватар и каналы оповещений.
     *
     * @param  User  $user  Пользователь, чей профиль обновляется.
     * @param  string  $name  Имя и фамилия менеджера.
     * @param  string  $email  Электронная почта менеджера.
     * @param  string|null  $phone  Номер телефона менеджера.
     * @param  string|null  $position  Должность менеджера.
     * @param  string  $status  Статус доступности менеджера.
     * @param  list<string>  $channels  Включённые каналы оповещений.
     * @param  array<string, string|null>  $channelAddresses  Идентификаторы для каналов оповещений.
     * @param  UploadedFile|null  $avatar  Загруженный файл аватара.
     */
    public function update(
        User $user,
        string $name,
        string $email,
        ?string $phone,
        ?string $position,
        string $status,
        array $channels = [],
        array $channelAddresses = [],
        ?UploadedFile $avatar = null,
    ): User {
        $user->update([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'position' => $position,
            'status' => $status,
        ]);

        if ($avatar !== null) {
            $this->storeAvatar($user, $avatar);
        }

        $this->syncNotificationChannels($user, $channels, $channelAddresses);

        return $user->fresh();
    }

    /**
     * Сохраняет новый аватар и удаляет предыдущий файл.
     *
     * @param  User  $user  Пользователь, которому назначается аватар.
     * @param  UploadedFile  $avatar  Загруженный файл аватара.
     */
    private function storeAvatar(User $user, UploadedFile $avatar): void
    {
        $this->deleteExistingAvatar($user);

        $user->update([
            'avatar' => $avatar->store('avatars', 'public'),
        ]);
    }

    /**
     * Удаляет ранее загруженный файл аватара.
     *
     * @param  User  $user  Пользователь, чей аватар удаляется.
     */
    private function deleteExistingAvatar(User $user): void
    {
        $avatar = $user->avatar;

        if (! is_string($avatar) || $avatar === '') {
            return;
        }

        if (str_starts_with($avatar, 'http://') || str_starts_with($avatar, 'https://')) {
            return;
        }

        if (Storage::disk('public')->exists($avatar)) {
            Storage::disk('public')->delete($avatar);
        }
    }

    /**
     * Синхронизирует включённые каналы оповещений и их идентификаторы.
     *
     * @param  User  $user  Пользователь, чьи каналы настраиваются.
     * @param  list<string>  $channels  Значения включённых каналов.
     * @param  array<string, string|null>  $channelAddresses  Идентификаторы для каждого канала.
     */
    private function syncNotificationChannels(User $user, array $channels, array $channelAddresses): void
    {
        foreach (NotificationChannel::profileCases() as $channel) {
            $settings = NotificationSetting::query()
                ->where('user_id', $user->id)
                ->where('channel', $channel->value)
                ->orderBy('id')
                ->get();

            $attributes = [
                'is_active' => in_array($channel->value, $channels, true),
                'address' => $channelAddresses[$channel->value] ?? null,
            ];

            $setting = $settings->shift();

            if ($setting === null) {
                NotificationSetting::query()->create([
                    'user_id' => $user->id,
                    'channel' => $channel->value,
                    ...$attributes,
                ]);

                continue;
            }

            $setting->update($attributes);
            $settings->each->delete();
        }
    }
}
