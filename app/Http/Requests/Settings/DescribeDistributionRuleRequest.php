<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DescribeDistributionRuleRequest extends FormRequest
{
    /**
     * Проверяет право пользователя на создание черновика правила.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-settings') === true;
    }

    /**
     * Возвращает правила проверки описания и области правила.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:2000'],
            'department_id' => [
                'present',
                'nullable',
                'integer',
                Rule::exists('departments', 'id')->whereNull('deleted_at'),
            ],
        ];
    }
}
