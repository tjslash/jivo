<?php

namespace App\Policies;

use App\Models\JivoChat;
use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;

class ChatPolicy
{
    /**
     * Проверяет, может ли пользователь просматривать список чатов.
     * 
     * @param  User  $user  Пользователь, для которого проверяется доступ.
     * @return bool
     */
    public function viewAny(User $user): bool
    {
        return AccessControl::hasAnyPermission($user, [
            'chats.view.own',
            'chats.view.department',
            'chats.view.all',
        ]);
    }

    /**
     * Проверяет доступ пользователя к указанному чату.
     * 
     * @param  User  $user  Пользователь, для которого проверяется доступ.
     * @param  JivoChat  $chat  Чат, к которому проверяется доступ.
     * @return bool|Response
     */
    public function view(User $user, JivoChat $chat): bool|Response
    {
        if (AccessControl::hasPermission($user, 'chats.view.all')) {
            return true;
        }

        if (AccessControl::hasPermission($user, 'chats.view.department')
            && $chat->department_id !== null
            && $user->ledDepartments()->whereKey($chat->department_id)->exists()) {
            return true;
        }

        if (AccessControl::hasPermission($user, 'chats.view.own') && $chat->assigned_user_id === $user->id) {
            return true;
        }

        return Response::denyAsNotFound();
    }

    /**
     * Ограничивает запрос чатами, доступными пользователю.
     *
     * @param  User  $user  Пользователь, для которого ограничивается доступ.
     * @param  Builder<JivoChat>  $query  Запрос чатов.
     * @return Builder<JivoChat> Запрос с ограничением доступа.
     */
    public function scopeFor(User $user, Builder $query): Builder
    {
        if (AccessControl::hasPermission($user, 'chats.view.all')) {
            return $query;
        }

        $canViewDepartment = AccessControl::hasPermission($user, 'chats.view.department');
        $canViewOwn = AccessControl::hasPermission($user, 'chats.view.own');

        if (! $canViewDepartment && ! $canViewOwn) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $query) use ($user, $canViewDepartment, $canViewOwn): void {
            if ($canViewDepartment) {
                $query->whereIn(
                    'department_id',
                    $user->ledDepartments()->select('departments.id'),
                );
            }

            if ($canViewOwn) {
                if ($canViewDepartment) {
                    $query->orWhere('assigned_user_id', $user->id);
                } else {
                    $query->where('assigned_user_id', $user->id);
                }
            }
        });
    }
}
