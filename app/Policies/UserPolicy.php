<?php

namespace App\Policies;

use App\Models\User;
use App\Support\AccessControl;

class UserPolicy
{
    /**
     * Проверяет, может ли пользователь просматривать список пользователей.
     * 
     * @param  User  $user  Пользователь, для которого проверяется право.
     * @return bool
     */
    public function viewAny(User $user): bool
    {
        return AccessControl::hasAnyPermission($user, [
            'users.view.own',
            'users.view.department',
            'users.view.all',
        ]);
    }

    /**
     * Проверяет доступ пользователя к профилю другого пользователя.
     * 
     * @param  User  $user  Пользователь, для которого проверяется право.
     * @param  User  $target  Пользователь, к профилю которого проверяется доступ.
     * @return bool
     */
    public function view(User $user, User $target): bool
    {
        if (AccessControl::hasPermission($user, 'users.view.all')) {
            return true;
        }

        if ($user->id === $target->id && AccessControl::hasPermission($user, 'users.view.own')) {
            return true;
        }

        return AccessControl::hasPermission($user, 'users.view.department')
            && $target->departments()
                ->whereIn('departments.id', $user->ledDepartments()->select('departments.id'))
                ->exists();
    }

    /**
     * Проверяет право создания пользователя.
     * 
     * @param  User  $user  Пользователь, для которого проверяется право.
     * @return bool
     */
    public function create(User $user): bool
    {
        return AccessControl::hasPermission($user, 'users.manage.all');
    }

    /**
     * Проверяет право изменения профиля пользователя.
     * 
     * @param  User  $user  Пользователь, для которого проверяется право.
     * @param  User  $target  Пользователь, профиль которого проверяется на изменение
     * @return bool
     */
    public function update(User $user, User $target): bool
    {
        if (AccessControl::hasPermission($user, 'users.manage.all')) {
            return true;
        }

        if ($user->id === $target->id && AccessControl::hasPermission($user, 'users.manage.own')) {
            return true;
        }

        return AccessControl::hasPermission($user, 'users.manage.department')
            && $target->departments()
                ->whereIn('departments.id', $user->ledDepartments()->select('departments.id'))
                ->exists();
    }

    /**
     * Проверяет право удаления пользователя.
     * 
     * @param  User  $user  Пользователь, для которого проверяется право.
     * @param  User  $target  Пользователь, профиль которого проверяется на удаление
     * @return bool
     */
    public function delete(User $user, User $target): bool
    {
        return AccessControl::hasPermission($user, 'users.manage.all') && $user->id !== $target->id;
    }
}
