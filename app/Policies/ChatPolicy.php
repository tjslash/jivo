<?php

namespace App\Policies;

use App\Enums\JivoChatStatus;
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
     * Проверяет, может ли пользователь принять назначенный ему или ожидающий назначения чат.
     *
     * @param  User  $user  Пользователь, который принимает чат.
     * @param  JivoChat  $chat  Чат, назначенный пользователю.
     */
    public function accept(User $user, JivoChat $chat): bool|Response
    {
        if ($chat->status === 'offline' && $chat->assigned_user_id === null) {
            return $this->view($user, $chat);
        }

        return $chat->assigned_user_id === $user->id
            ? true
            : Response::denyAsNotFound();
    }

    /**
     * Проверяет, может ли пользователь передать назначенный ему чат.
     *
     * @param  User  $user  Пользователь, передающий чат.
     * @param  JivoChat  $chat  Чат для передачи.
     */
    public function transfer(User $user, JivoChat $chat): bool|Response
    {
        $canTransfer = in_array($chat->status, [
            JivoChatStatus::Active->value,
            JivoChatStatus::Accepted->value,
        ], true)
            && $chat->assigned_user_id === $user->id
            && $chat->department_id !== null;

        return $canTransfer ? true : Response::denyAsNotFound();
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
