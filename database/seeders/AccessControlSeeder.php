<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AccessControlSeeder extends Seeder
{
    /**
     * Создаёт разрешения и стандартные роли приложения.
     */
    public function run(): void
    {
        // Очистка кэша разрешений, чтобы избежать проблем с синхронизацией.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Создание разрешений.
        foreach (array_keys(AccessControl::PERMISSIONS) as $name) {
            Permission::findOrCreate($name, 'web');
        }

        // Очистка кэша разрешений после создания разрешений.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Создание ролей и назначение им соответствующих разрешений.
        foreach (AccessControl::ROLE_PERMISSIONS as $roleName => $permissionNames) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions(
                $roleName === AccessControl::ADMINISTRATOR
                    ? Permission::query()->where('guard_name', 'web')->pluck('name')->all()
                    : $permissionNames,
            );
        }

        // Очистка кэша разрешений после создания ролей.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $bootstrapAdminEmail = config('permission.bootstrap_admin_email');

        if (! is_string($bootstrapAdminEmail) || $bootstrapAdminEmail === '') {
            return;
        }

        $bootstrapAdmin = User::query()->where('email', $bootstrapAdminEmail)->first();

        if ($bootstrapAdmin === null) {
            throw new \RuntimeException('ACCESS_BOOTSTRAP_ADMIN_EMAIL должен совпадать с email существующего пользователя.');
        }

        // Проверка, есть ли уже пользователь с ролью администратора.
        $administratorRole = Role::findByName(AccessControl::ADMINISTRATOR, 'web');
        $hasAdministrator = User::query()
            ->whereHas('roles', fn ($query) => $query->whereKey($administratorRole->id))
            ->exists();

        if (! $hasAdministrator) {
            $bootstrapAdmin->assignRole($administratorRole);
        }
    }
}
