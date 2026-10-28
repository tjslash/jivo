<?php

namespace App\Http\Requests\Api\V1;

use App\Enums\UserStatus;
use App\Models\User;
use App\Support\AccessControl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDashboardManagerStatusRequest extends FormRequest
{
    /**
     * Проверяет право пользователя менять статус выбранного менеджера.
     */
    public function authorize(): bool
    {
        $actor = $this->user();
        $manager = $this->route('user');

        return $actor instanceof User
            && $manager instanceof User
            && $manager->hasRole(AccessControl::MANAGER)
            && $actor->can('update', $manager);
    }

    /**
     * Проверяет допустимый статус доступности.
     *
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::enum(UserStatus::class)],
        ];
    }
}
