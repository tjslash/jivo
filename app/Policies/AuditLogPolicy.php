<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Database\Eloquent\Builder;

class AuditLogPolicy
{
    /**
     * Проверяет право просмотра журнала действий.
     *
     * @param  User  $user  Пользователь, для которого проверяется право.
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
     * @param  int|null  $departmentId  Идентификатор отдела записи журнала (может быть null).
     * @return bool Результат проверки права доступа.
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

    /**
     * Ограничивает выборку журнала доступными пользователю записями.
     *
     * @param  User  $user  Пользователь, для которого формируется выборка.
     * @param  Builder<AuditLog>  $query  Исходная выборка журнала действий.
     * @return Builder<AuditLog> Выборка с ограничениями по правам пользователя.
     */
    public function scopeFor(User $user, Builder $query): Builder
    {
        if (AccessControl::hasPermission($user, 'audit-logs.view.all')) {
            return $query;
        }

        $departmentIds = AccessControl::hasPermission($user, 'audit-logs.view.department')
            ? $user->ledDepartments()->pluck('departments.id')
            : collect();
        $canViewOwn = AccessControl::hasPermission($user, 'audit-logs.view.own');

        return $query->where(function (Builder $scope) use ($departmentIds, $canViewOwn, $user): void {
            $scope->whereRaw('1 = 0');

            if ($departmentIds->isNotEmpty()) {
                $scope->orWhereIn('department_id', $departmentIds);
            }

            if ($canViewOwn) {
                $scope->orWhere('user_id', $user->id);
            }
        });
    }
}
