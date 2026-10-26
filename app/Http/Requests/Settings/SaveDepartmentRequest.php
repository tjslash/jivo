<?php

namespace App\Http\Requests\Settings;

use App\Models\Department;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveDepartmentRequest extends FormRequest
{
    /**
     * Проверяет право пользователя создавать или изменять отдел.
     */
    public function authorize(): bool
    {
        $department = $this->route('department');

        return $department instanceof Department
            ? $this->user()?->can('update', $department) === true
            : $this->user()?->can('create', Department::class) === true;
    }

    /**
     * Подготавливает данные: при отсутствии алиаса формирует его из названия.
     */
    protected function prepareForValidation(): void
    {
        $slug = trim((string) $this->input('slug', ''));

        $this->merge([
            'slug' => Str::slug($slug !== '' ? $slug : (string) $this->input('name', '')),
        ]);
    }

    /**
     * Возвращает правила проверки данных отдела.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        $department = $this->route('department');

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('departments', 'slug')->ignore($department instanceof Department ? $department->id : null),
            ],
            'rop_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer', 'distinct', Rule::exists('users', 'id')],
            'acceptance_timeout_seconds' => ['sometimes', 'required', 'integer', 'between:1,3600'],
            'manager_search_retries' => ['sometimes', 'required', 'integer', 'between:0,20'],
        ];
    }
}
