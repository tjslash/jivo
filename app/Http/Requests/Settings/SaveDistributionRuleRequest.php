<?php

namespace App\Http\Requests\Settings;

use App\Models\DistributionRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveDistributionRuleRequest extends FormRequest
{
    /**
     * Проверяет право пользователя управлять правилом.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $rule = $this->route('distributionRule');

        return $user?->can('manage-settings') === true
            && (! $rule instanceof DistributionRule || $user->can('update', $rule));
    }

    /**
     * Возвращает правила проверки данных визуального конструктора.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'ai_description' => ['nullable', 'string', 'max:2000'],
            'department_id' => [
                'present',
                'nullable',
                'integer',
                Rule::exists('departments', 'id')->whereNull('deleted_at'),
            ],
            'conditions' => ['required', 'array'],
            'actions' => ['required', 'array:department_id,user_id'],
            'actions.department_id' => [
                'present',
                'nullable',
                'integer',
                Rule::exists('departments', 'id')->whereNull('deleted_at'),
            ],
            'actions.user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'is_active' => ['required', 'boolean'],
            'priority' => ['required', 'integer', 'min:1', 'max:1000000'],
        ];
    }
}
