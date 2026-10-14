<?php

namespace App\Policies;

use App\Models\User;
use App\Support\AccessControl;

class StatisticsPolicy
{
    /**
     * Проверяет право просмотра доступной пользователю статистики.
     * 
     * @param  User  $user  Пользователь, для которого проверяется право.
     * @return bool
     */
    public function viewAny(User $user): bool
    {
        return AccessControl::hasAnyPermission($user, [
            'statistics.view.own',
            'statistics.view.department',
            'statistics.view.all',
        ]);
    }

    /**
     * Проверяет право просмотра показателей владельца и отдела.
     * 
     * @param  User  $user  Пользователь, для которого проверяется право.
     * @param  int|null  $ownerId  Идентификатор владельца показателей (может быть null).
     * @param  int|null  $departmentId
     * @return bool
     */
    public function view(User $user, ?int $ownerId, ?int $departmentId): bool
    {
        if (AccessControl::hasPermission($user, 'statistics.view.all')) {
            return true;
        }

        if (AccessControl::hasPermission($user, 'statistics.view.department')
            && $departmentId !== null
            && $user->ledDepartments()->whereKey($departmentId)->exists()) {
            return true;
        }

        return AccessControl::hasPermission($user, 'statistics.view.own') && $ownerId === $user->id;
    }
}
