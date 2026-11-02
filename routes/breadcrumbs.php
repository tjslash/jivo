<?php

// Note: Laravel will automatically resolve `Breadcrumbs::` without
// this import. This is nice for IDE syntax and refactoring.
use Diglactic\Breadcrumbs\Breadcrumbs;
// This import is also not required, and you could replace `BreadcrumbTrail $trail`
//  with `$trail`. This is nice for IDE type checking and completion.
use Diglactic\Breadcrumbs\Generator as BreadcrumbTrail;

// Dashboard
Breadcrumbs::for('dashboard', function (BreadcrumbTrail $trail): void {
    $trail->push('Дашборд', route('dashboard'));
});

// Dashboard > Чаты
Breadcrumbs::for('chat', function (BreadcrumbTrail $trail): void {
    $trail->parent('dashboard');
    $trail->push('Чаты', route('chat.index'));
});

// Dashboard > Профиль
Breadcrumbs::for('profile', function (BreadcrumbTrail $trail): void {
    $trail->parent('dashboard');
    $trail->push('Профиль', route('profile.index'));
});

// Dashboard > Аудит логи
Breadcrumbs::for('audit-logs', function (BreadcrumbTrail $trail): void {
    $trail->parent('dashboard');
    $trail->push('Журнал действий', route('audit-logs.index'));
});

// Dashboard > Правила распределения
Breadcrumbs::for('distribution-rules', function (BreadcrumbTrail $trail): void {
    $trail->parent('dashboard');
    $trail->push('Правила распределения', route('settings.distribution-rules.index'));
});

// Dashboard > Настройки оповещений
Breadcrumbs::for('notification-settings', function (BreadcrumbTrail $trail): void {
    $trail->parent('dashboard');
    $trail->push('Настройки оповещений', route('settings.notification-templates.index'));
});

// // Dashboard > Отделы
Breadcrumbs::for('departments', function (BreadcrumbTrail $trail): void {
    $trail->parent('dashboard');
    $trail->push('Отделы', route('settings.departments.index'));
});

// Dashboard > Роли и права доступа
Breadcrumbs::for('roles-and-permissions', function (BreadcrumbTrail $trail): void {
    $trail->parent('dashboard');
    $trail->push('Роли и права доступа', route('access.roles.index'));
});

// Dashboard > Роли и права доступа > Создать роль
Breadcrumbs::for('roles-and-permissions.create', function (BreadcrumbTrail $trail): void {
    $trail->parent('roles-and-permissions');
    $trail->push('Создать роль', route('access.roles.create'));
});

// Dashboard > Роли и права доступа > Редактировать роль
Breadcrumbs::for('roles-and-permissions.edit', function (BreadcrumbTrail $trail, int $roleId): void {
    $trail->parent('roles-and-permissions');
    $trail->push('Редактировать роль', route('access.roles.edit', $roleId));
});

// // Dashboard > Роли и права доступа > Разрешения
Breadcrumbs::for('permissions', function (BreadcrumbTrail $trail): void {
    $trail->parent('roles-and-permissions');
    $trail->push('Разрешения', route('access.roles.index'));
});

// // Dashboard > Роли и права доступа > Сотрудники
Breadcrumbs::for('users', function (BreadcrumbTrail $trail): void {
    $trail->parent('roles-and-permissions');
    $trail->push('Сотрудники', route('access.users.index'));
});

// // Dashboard > Тестовый раздел
Breadcrumbs::for('test', function (BreadcrumbTrail $trail): void {
    $trail->parent('dashboard');
    $trail->push('Тестовый раздел', route('test'));
});
