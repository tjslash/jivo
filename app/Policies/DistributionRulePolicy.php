<?php

namespace App\Policies;

use App\Models\Department;
use App\Models\DistributionRule;
use App\Models\User;
use App\Support\AccessControl;

class DistributionRulePolicy
{
    /**
     * Проверяет право просмотра списка правил.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('manage-settings');
    }

    /**
     * Проверяет право просмотра правила.
     *
     * @param  User  $user  Пользователь, для которого проверяется право.
     * @param  DistributionRule  $distributionRule  Проверяемое правило.
     */
    public function view(User $user, DistributionRule $distributionRule): bool
    {
        return $this->manageRuleScope($user, $distributionRule->department_id);
    }

    /**
     * Проверяет право создания правил.
     *
     * @param  User  $user  Пользователь, для которого проверяется право.
     * @return bool Результат проверки права доступа.
     */
    public function create(User $user): bool
    {
        return $user->can('manage-settings');
    }

    /**
     * Проверяет право изменения правила.
     *
     * @param  User  $user  Пользователь, для которого проверяется право.
     * @param  DistributionRule  $distributionRule  Проверяемое правило.
     */
    public function update(User $user, DistributionRule $distributionRule): bool
    {
        return $this->manageRuleScope($user, $distributionRule->department_id);
    }

    /**
     * Проверяет право удаления правила.
     *
     * @param  User  $user  Пользователь, для которого проверяется право.
     * @param  DistributionRule  $distributionRule  Проверяемое правило.
     */
    public function delete(User $user, DistributionRule $distributionRule): bool
    {
        return $this->manageRuleScope($user, $distributionRule->department_id);
    }

    /**
     * Проверяет, может ли пользователь управлять правилом в выбранной области.
     *
     * @param  User  $user  Пользователь, выполняющий изменение.
     * @param  int|null  $departmentId  Отдел-владелец правила либо null для глобального правила.
     */
    public function manageRuleScope(User $user, ?int $departmentId): bool
    {
        if (AccessControl::hasPermission($user, 'settings.manage.all')) {
            return true;
        }

        if ($departmentId === null || ! AccessControl::hasPermission($user, 'settings.manage.department')) {
            return false;
        }

        return Department::query()
            ->whereKey($departmentId)
            ->where('rop_id', $user->id)
            ->exists();
    }

    /**
     * Проверяет, может ли пользователь направлять чаты в выбранный отдел.
     *
     * @param  User  $user  Пользователь, выполняющий изменение.
     * @param  Department  $department  Целевой отдел.
     */
    public function manageDepartment(User $user, Department $department): bool
    {
        return AccessControl::hasPermission($user, 'settings.manage.all')
            || (
                AccessControl::hasPermission($user, 'settings.manage.department')
                && $department->rop_id === $user->id
            );
    }

    /**
     * Проверяет, может ли пользователь направлять обращения в любой отдел.
     *
     * @param  User  $user  Пользователь, выполняющий изменение.
     */
    public function assignToAnyDepartment(User $user): bool
    {
        return AccessControl::hasPermission($user, 'settings.manage.all');
    }
}
