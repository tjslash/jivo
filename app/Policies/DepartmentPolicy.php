<?php

namespace App\Policies;

use App\Models\Department;
use App\Models\User;
use App\Support\AccessControl;

class DepartmentPolicy
{
    /**
     * Проверяет право просмотра списка отделов.
     *
     * @param  User  $user  Пользователь, для которого проверяется право.
     */
    public function viewAny(User $user): bool
    {
        return AccessControl::hasAnyPermission($user, [
            'departments.view.own',
            'departments.view.all',
        ]);
    }

    /**
     * Проверяет право просмотра информации об отделе.
     *
     * @param  User  $user  Пользователь, для которого проверяется право.
     * @param  Department  $department  Отдел, информацию о котором проверяется.
     */
    public function view(User $user, Department $department): bool
    {
        return AccessControl::hasPermission($user, 'departments.view.all')
            || (AccessControl::hasPermission($user, 'departments.view.own') && $department->rop_id === $user->id);
    }

    /**
     * Проверяет право создания отдела.
     *
     * @param  User  $user  Пользователь, для которого проверяется право.
     */
    public function create(User $user): bool
    {
        return AccessControl::hasPermission($user, 'departments.manage.all');
    }

    /**
     * Проверяет право обновления информации об отделе.
     *
     * @param  User  $user  Пользователь, для которого проверяется право.
     * @param  Department  $department  Отдел, информацию о котором проверяется.
     */
    public function update(User $user, Department $department): bool
    {
        return AccessControl::hasPermission($user, 'departments.manage.all')
            || (AccessControl::hasPermission($user, 'departments.manage.own') && $department->rop_id === $user->id);
    }

    /**
     * Проверяет право удаления отдела.
     *
     * @param  User  $user  Пользователь, для которого проверяется право.
     * @param  Department  $department  Отдел, информацию о котором проверяется.
     */
    public function delete(User $user, Department $department): bool
    {
        return AccessControl::hasPermission($user, 'departments.manage.all');
    }

    /**
     * Проверяет право восстановления отдела.
     *
     * @param  User  $user  Пользователь, для которого проверяется право.
     * @param  Department  $department  Отдел, информацию о котором проверяется.
     */
    public function restore(User $user, Department $department): bool
    {
        return AccessControl::hasPermission($user, 'departments.manage.all');
    }

    /**
     * Проверяет право принудительного удаления отдела.
     *
     * @param  User  $user  Пользователь, для которого проверяется право.
     * @param  Department  $department  Отдел, информацию о котором проверяется.
     */
    public function forceDelete(User $user, Department $department): bool
    {
        return AccessControl::hasPermission($user, 'departments.manage.all');
    }
}
