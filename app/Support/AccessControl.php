<?php

namespace App\Support;

use App\Models\User;

final class AccessControl
{
    public const ADMINISTRATOR = 'Администратор';

    public const SALES_MANAGER = 'РОП';

    public const MANAGER = 'Менеджер';

    /**
     * @var array<string, string>
     */
    public const PERMISSIONS = [
        'chats.view.own' => 'Просмотр своих чатов',
        'chats.view.department' => 'Просмотр чатов отдела',
        'chats.view.all' => 'Просмотр всех чатов',
        'users.view.own' => 'Просмотр своего профиля',
        'users.view.department' => 'Просмотр пользователей отдела',
        'users.view.all' => 'Просмотр всех пользователей',
        'users.manage.own' => 'Управление своим профилем',
        'users.manage.department' => 'Управление пользователями отдела',
        'users.manage.all' => 'Управление всеми пользователями',
        'departments.view.own' => 'Просмотр своего отдела',
        'departments.view.all' => 'Просмотр всех отделов',
        'departments.manage.own' => 'Управление своим отделом',
        'departments.manage.all' => 'Управление всеми отделами',
        'settings.view' => 'Просмотр настроек',
        'settings.manage.department' => 'Управление настройками отдела',
        'settings.manage.all' => 'Управление настройками сервиса',
        'audit-logs.view.own' => 'Просмотр своего журнала действий',
        'audit-logs.view.department' => 'Просмотр журнала действий отдела',
        'audit-logs.view.all' => 'Просмотр полного журнала действий',
        'statistics.view.own' => 'Просмотр личной статистики',
        'statistics.view.department' => 'Просмотр статистики отдела',
        'statistics.view.all' => 'Просмотр полной статистики',
        'access.manage' => 'Управление ролями и правами',
        'test' => 'Доступ к тестовым разделам и функциям',
    ];

    /**
     * @var array<string, list<string>>
     */
    public const ROLE_PERMISSIONS = [
        self::ADMINISTRATOR => [
            'chats.view.all',
            'users.view.all',
            'users.manage.all',
            'departments.view.all',
            'departments.manage.all',
            'settings.view',
            'settings.manage.all',
            'audit-logs.view.all',
            'statistics.view.all',
            'access.manage',
            'test',
        ],
        self::SALES_MANAGER => [
            'chats.view.department',
            'users.view.own',
            'users.view.department',
            'users.manage.own',
            'users.manage.department',
            'departments.view.own',
            'departments.manage.own',
            'settings.view',
            'settings.manage.department',
            'audit-logs.view.department',
            'statistics.view.department',
        ],
        self::MANAGER => [
            'chats.view.own',
            'users.view.own',
            'users.manage.own',
            'audit-logs.view.own',
            'statistics.view.own',
        ],
    ];

    /**
     * Проверяет наличие у пользователя хотя бы одного разрешения.
     *
     * @param  User  $user  Пользователь, у которого проверяются разрешения.
     * @param  list<string>  $permissions  Проверяемые разрешения.
     */
    public static function hasAnyPermission(User $user, array $permissions): bool
    {
        return $user->getAllPermissions()
            ->pluck('name')
            ->intersect($permissions)
            ->isNotEmpty();
    }

    /**
     * Проверяет наличие у пользователя конкретного разрешения.
     *
     * @param  User  $user  Пользователь, у которого проверяется разрешение.
     * @param  string  $permission  Название разрешения для проверки.
     */
    public static function hasPermission(User $user, string $permission): bool
    {
        return $user->getAllPermissions()->contains('name', $permission);
    }
}
