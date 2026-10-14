<?php

namespace App\Policies;

use App\Models\User;
use App\Support\AccessControl;

class AuditLogPolicy
{
    /**
     * Проверяет право просмотра журнала действий.
     * 
     * @param  User  $user  Пользователь, для которого проверяется право.
     * @return bool
     */
    public function viewAny(User $user): bool
    {
        return AccessControl::hasAnyPermission($user, [
            'audit-logs.view.own',
            'audit-logs.view.department',
            'audit-logs.view.all',
        ]);
    }

    /**
     * Проверяет доступ к записи журнала по владельцу и отделу.
     * 
     * @param  User  $user  Пользователь, для которого проверяется право.
     * @param  int|null  $ownerId  Идентификатор владельца записи журнала (может быть null).
     * @param  int|null  $departmentId
     */
    public function view(User $user, ?int $ownerId, ?int $departmentId): bool
    {
        if (AccessControl::hasPermission($user, 'audit-logs.view.all')) {
            return true;
        }

        if (AccessControl::hasPermission($user, 'audit-logs.view.department')
            && $departmentId !== null
            && $user->ledDepartments()->whereKey($departmentId)->exists()) {
            return true;
        }

        return AccessControl::hasPermission($user, 'audit-logs.view.own') && $ownerId === $user->id;
    }
}
