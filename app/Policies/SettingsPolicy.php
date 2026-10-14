<?php

namespace App\Policies;

use App\Models\User;
use App\Support\AccessControl;

class SettingsPolicy
{
    /**
     * Проверяет право просмотра настроек.
     * 
     * @param  User  $user  Пользователь, для которого проверяется право.
     * @return bool
     */
    public function view(User $user): bool
    {
        return AccessControl::hasAnyPermission($user, [
            'settings.view',
            'settings.manage.department',
            'settings.manage.all',
        ]);
    }

    /**
     * Проверяет право изменения настроек.
     * 
     * @param  User  $user  Пользователь, для которого проверяется право.
     * @return bool
     */
    public function update(User $user): bool
    {
        return AccessControl::hasAnyPermission($user, [
            'settings.manage.department',
            'settings.manage.all',
        ]);
    }
}
