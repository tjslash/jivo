<?php

namespace App\Http\Controllers;

use App\Actions\Profile\UpdateManagerProfile;
use App\Enums\NotificationChannel;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Logging\AuditLogger;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Показывает страницу профиля текущего пользователя.
     *
     * @param  Request  $request  HTTP-запрос текущего пользователя.
     */
    public function index(Request $request): View
    {
        Gate::authorize('view', $request->user());

        return view('profile');
    }

    /**
     * Возвращает данные профиля текущего пользователя.
     *
     * @param  Request  $request  HTTP-запрос текущего пользователя.
     */
    public function data(Request $request): JsonResponse
    {
        $user = $request->user();

        Gate::authorize('view', $user);

        $user->load(['notificationSettings', 'departments']);

        return response()->json([
            'profile' => $this->present($user),
        ]);
    }

    /**
     * Сохраняет изменения профиля текущего пользователя.
     *
     * @param  UpdateProfileRequest  $request  HTTP-запрос с данными профиля.
     * @param  UpdateManagerProfile  $updateManagerProfile  Сервис для обновления профиля менеджера.
     * @param  AuditLogger  $auditLogger  Логгер аудита изменений.
     */
    public function update(
        UpdateProfileRequest $request,
        UpdateManagerProfile $updateManagerProfile,
        AuditLogger $auditLogger,
    ): JsonResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $previousValues = [
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'position' => $user->position,
            'status' => $user->status->value,
        ];
        $validated = $request->validated();

        $updatedUser = $updateManagerProfile->update(
            $user,
            $validated['name'],
            $validated['email'],
            $validated['phone'] ?? null,
            $validated['position'] ?? null,
            $validated['status'],
            $validated['channels'] ?? [],
            $validated['channel_addresses'] ?? [],
            $request->file('avatar'),
        );

        $updatedUser->load(['notificationSettings', 'departments']);

        $changes = [];

        foreach ($previousValues as $field => $previousValue) {
            $currentValue = $field === 'status'
                ? $updatedUser->status->value
                : $updatedUser->getAttribute($field);

            if ($previousValue !== $currentValue) {
                $changes[$field] = [
                    'old' => $previousValue,
                    'new' => $currentValue,
                ];
            }
        }

        if ($request->hasFile('avatar')) {
            $changes['avatar'] = ['updated' => true];
        }

        if ($changes !== []) {
            $departmentId = $updatedUser->departments->first()?->id;
            $auditLogger->record(
                'user.profile_updated',
                $updatedUser,
                ['changes' => $changes],
                $user,
                $departmentId,
            );

            if (isset($changes['status'])) {
                $auditLogger->record(
                    'user.status_changed',
                    $updatedUser,
                    $changes['status'],
                    $user,
                    $departmentId,
                );
            }
        }

        return response()->json([
            'profile' => $this->present($updatedUser),
        ]);
    }

    /**
     * Формирует представление профиля пользователя.
     *
     * @param  User  $user  Пользователь, чьё представление формируется.
     * @return array{
     *     id: int,
     *     name: string,
     *     email: string,
     *     phone: string|null,
     *     position: string|null,
     *     avatar_url: string|null,
     *     status: string,
     *     departments: list<string>,
     *     channels: array<string, array{is_active: bool, address: string|null}>
     * }
     */
    private function present(User $user): array
    {
        $channels = [];

        foreach (NotificationChannel::profileCases() as $channel) {
            $channels[$channel->value] = ['is_active' => false, 'address' => null];
        }

        foreach ($user->notificationSettings as $setting) {
            $value = $setting->channel->value;

            if (array_key_exists($value, $channels)) {
                $channels[$value] = [
                    'is_active' => $setting->is_active,
                    'address' => $setting->address,
                ];
            }
        }

        $departments = [];

        foreach ($user->departments as $department) {
            $departments[] = $department->name;
        }

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'position' => $user->position,
            'avatar_url' => UpdateManagerProfile::avatarUrl($user),
            'status' => $user->status->value,
            'departments' => $departments,
            'channels' => $channels,
        ];
    }
}
