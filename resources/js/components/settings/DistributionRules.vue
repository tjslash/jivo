<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import {
    data as distributionRulesDataRoute,
    describe as describeDistributionRuleRoute,
    destroy as destroyDistributionRuleRoute,
    store as storeDistributionRuleRoute,
    update as updateDistributionRuleRoute,
} from '@/routes/settings/distribution-rules';
import { errorText, requestAccess } from '@/components/access/access-control';
import { chatChannelLabel, chatChannelOptions } from '@/lib/chatChannels';

type ConditionField =
    | 'channel'
    | 'topic'
    | 'city'
    | 'region'
    | 'employee_load'
    | 'employee_status'
    | 'employee_rating'
    | 'department';

type ConditionOperator = 'equals' | 'not_equals' | 'contains' | 'not_contains';

interface RuleCondition {
    field: ConditionField;
    operator: ConditionOperator;
    value: string;
}

interface DistributionRule {
    id: number;
    name: string;
    department_id: number | null;
    ai_description: string | null;
    conditions: {
        match: 'all' | 'any';
        items: RuleCondition[];
    };
    actions: {
        department_id: number | null;
        user_id: number | null;
    };
    is_active: boolean;
    priority: number;
}

interface Department {
    id: number;
    name: string;
}

interface Employee {
    id: number;
    name: string;
    department_id: number;
}

interface RuleDraft {
    id: number | null;
    name: string;
    department_id: number | null;
    ai_description: string | null;
    conditions: {
        match: 'all' | 'any';
        items: RuleCondition[];
    };
    actions: {
        department_id: number | null;
        user_id: number | null;
    };
    is_active: boolean;
    priority: number;
}

const props = defineProps<{ csrfToken: string }>();

const rules = ref<DistributionRule[]>([]);
const departments = ref<Department[]>([]);
const employees = ref<Employee[]>([]);
const canManageAll = ref(false);
const loading = ref(true);
const processing = ref(false);
const editorOpen = ref(false);
const errorMessage = ref('');
const successMessage = ref('');
const aiDescription = ref('');
const aiExplanation = ref('');
const aiSource = ref<'ai' | 'fallback' | null>(null);
const draft = ref<RuleDraft>(newDraft());

const targetEmployees = computed(() => {
    if (draft.value.actions.department_id === null) {
        const uniqueEmployees = new Map<number, Employee>();

        for (const employee of employees.value) {
            if (!uniqueEmployees.has(employee.id)) {
                uniqueEmployees.set(employee.id, employee);
            }
        }

        return Array.from(uniqueEmployees.values());
    }

    return employees.value.filter(
        (employee) =>
            employee.department_id === draft.value.actions.department_id,
    );
});

const fieldLabels: Record<ConditionField, string> = {
    channel: 'Канал',
    topic: 'Тема обращения',
    city: 'Город',
    region: 'Область',
    employee_load: 'Загрузка сотрудника',
    employee_status: 'Доступность сотрудника',
    employee_rating: 'Средняя оценка сотрудника',
    department: 'Отдел сотрудника',
};

const operatorLabels: Record<ConditionOperator, string> = {
    equals: 'равно',
    not_equals: 'не равно',
    contains: 'содержит',
    not_contains: 'не содержит',
};

const employeeStatusLabels: Record<string, string> = {
    available: 'доступен',
    pause: 'пауза',
    vacation: 'отпуск',
    sick: 'больничный',
};

function newDraft(): RuleDraft {
    return {
        id: null,
        name: '',
        department_id: null,
        ai_description: null,
        conditions: {
            match: 'all',
            items: [
                {
                    field: 'channel',
                    operator: 'equals',
                    value: defaultConditionValue('channel'),
                },
            ],
        },
        actions: {
            department_id: null,
            user_id: null,
        },
        is_active: true,
        priority: 1,
    };
}

function defaultScopeDepartment(): number | null {
    return canManageAll.value ? null : (departments.value[0]?.id ?? null);
}

function defaultTargetDepartment(): number | null {
    return departments.value[0]?.id ?? null;
}

async function loadRules(): Promise<void> {
    loading.value = true;
    errorMessage.value = '';

    try {
        const result = await requestAccess<{
            rules: DistributionRule[];
            departments: Department[];
            employees: Employee[];
            can_manage_all: boolean;
        }>(props.csrfToken, distributionRulesDataRoute.url());

        rules.value = result.rules;
        departments.value = result.departments;
        employees.value = result.employees;
        canManageAll.value = result.can_manage_all;
    } catch (error) {
        errorMessage.value = errorText(
            error,
            'Не удалось загрузить правила распределения.',
        );
    } finally {
        loading.value = false;
    }
}

function createRule(): void {
    draft.value = newDraft();
    draft.value.department_id = defaultScopeDepartment();
    draft.value.actions.department_id = defaultTargetDepartment();
    editorOpen.value = true;
    errorMessage.value = '';
    successMessage.value = '';
    aiDescription.value = '';
    aiExplanation.value = '';
    aiSource.value = null;
}

function editRule(rule: DistributionRule): void {
    draft.value = {
        ...rule,
        conditions: {
            match: rule.conditions.match,
            items: rule.conditions.items.map((condition) => ({ ...condition })),
        },
        actions: { ...rule.actions },
    };
    aiDescription.value = rule.ai_description ?? '';
    aiExplanation.value = '';
    aiSource.value = rule.ai_description ? 'ai' : null;
    editorOpen.value = true;
    errorMessage.value = '';
    successMessage.value = '';
}

async function describeRule(): Promise<void> {
    processing.value = true;
    errorMessage.value = '';
    successMessage.value = '';
    aiExplanation.value = '';

    try {
        const result = await requestAccess<{
            draft: RuleDraft;
            explanation: string;
            source: 'ai' | 'fallback';
        }>(props.csrfToken, describeDistributionRuleRoute.url(), 'POST', {
            description: aiDescription.value,
            department_id: draft.value.department_id,
        });

        draft.value = result.draft;
        aiExplanation.value = result.explanation;
        aiSource.value = result.source;
    } catch (error) {
        errorMessage.value = errorText(
            error,
            'Не удалось преобразовать описание в правило.',
        );
    } finally {
        processing.value = false;
    }
}

function addCondition(): void {
    draft.value.conditions.items.push({
        field: 'channel',
        operator: 'equals',
        value: defaultConditionValue('channel'),
    });
}

function removeCondition(index: number): void {
    if (draft.value.conditions.items.length === 1) {
        return;
    }

    draft.value.conditions.items.splice(index, 1);
}

function defaultConditionValue(field: ConditionField): string {
    if (field === 'channel') {
        return chatChannelOptions()[0]?.value ?? '';
    }

    return field === 'employee_load'
        ? '0'
        : field === 'employee_rating'
          ? '1'
          : '';
}

function updateConditionField(condition: RuleCondition): void {
    condition.value = defaultConditionValue(condition.field);
}

function departmentName(departmentId: number | null): string {
    if (departmentId === null) {
        return 'Любой отдел';
    }

    return (
        departments.value.find((department) => department.id === departmentId)
            ?.name ?? 'Отдел не найден'
    );
}

function conditionValue(condition: RuleCondition): string {
    if (condition.field === 'channel') {
        return chatChannelLabel(condition.value, condition.value);
    }

    if (condition.field === 'department') {
        return departmentName(Number(condition.value));
    }

    if (condition.field === 'employee_status') {
        return employeeStatusLabels[condition.value] ?? condition.value;
    }

    return condition.value;
}

function conditionSummary(rule: DistributionRule): string {
    return rule.conditions.items
        .map(
            (condition) =>
                `${fieldLabels[condition.field]} ${operatorLabels[condition.operator]} «${conditionValue(condition)}»`,
        )
        .join(rule.conditions.match === 'all' ? ' И ' : ' ИЛИ ');
}

async function saveRule(): Promise<void> {
    processing.value = true;
    errorMessage.value = '';
    successMessage.value = '';

    const payload = {
        name: draft.value.name,
        department_id: draft.value.department_id,
        conditions: draft.value.conditions,
        actions: draft.value.actions,
        ai_description: draft.value.ai_description,
        is_active: draft.value.is_active,
        priority: draft.value.priority,
    };

    try {
        if (draft.value.id === null) {
            await requestAccess(
                props.csrfToken,
                storeDistributionRuleRoute.url(),
                'POST',
                payload,
            );
            successMessage.value = 'Правило создано.';
        } else {
            await requestAccess(
                props.csrfToken,
                updateDistributionRuleRoute.url({
                    distributionRule: draft.value.id,
                }),
                'PATCH',
                payload,
            );
            successMessage.value = 'Правило сохранено.';
        }

        editorOpen.value = false;
        await loadRules();
    } catch (error) {
        errorMessage.value = errorText(error, 'Не удалось сохранить правило.');
    } finally {
        processing.value = false;
    }
}

async function deleteRule(rule: DistributionRule): Promise<void> {
    if (!window.confirm(`Удалить правило «${rule.name}»?`)) {
        return;
    }

    processing.value = true;
    errorMessage.value = '';
    successMessage.value = '';

    try {
        await requestAccess(
            props.csrfToken,
            destroyDistributionRuleRoute.url({
                distributionRule: rule.id,
            }),
            'DELETE',
        );
        successMessage.value = 'Правило удалено.';
        await loadRules();
    } catch (error) {
        errorMessage.value = errorText(error, 'Не удалось удалить правило.');
    } finally {
        processing.value = false;
    }
}

onMounted(() => {
    void loadRules();
});
</script>

<template>
    <div class="distribution-rules">
        <p
            v-if="errorMessage"
            class="access-message access-message-error"
            role="alert"
        >
            {{ errorMessage }}
        </p>
        <p
            v-if="successMessage"
            class="access-message access-message-success"
            role="status"
        >
            {{ successMessage }}
        </p>

        <div class="panel">
            <div class="head distribution-rules-heading">
                <span>Правила распределения обращений</span>
                <button
                    class="btn small primary"
                    type="button"
                    :disabled="loading || departments.length === 0"
                    @click="createRule"
                >
                    Добавить правило
                </button>
            </div>
            <div class="body distribution-rules-list">
                <p v-if="loading" class="muted">Загрузка правил…</p>
                <p v-else-if="departments.length === 0" class="muted">
                    Нет отделов, доступных для настройки правил.
                </p>
                <p v-else-if="rules.length === 0" class="muted">
                    Правила ещё не созданы.
                </p>

                <article
                    v-for="rule in rules"
                    :key="rule.id"
                    class="distribution-rule"
                >
                    <div class="distribution-rule-header">
                        <div>
                            <strong>{{ rule.name }}</strong>
                            <span class="distribution-rule-priority">
                                Приоритет {{ rule.priority }}
                            </span>
                        </div>
                        <span
                            class="distribution-rule-status"
                            :class="{ inactive: !rule.is_active }"
                        >
                            {{ rule.is_active ? 'Активно' : 'Выключено' }}
                        </span>
                    </div>
                    <div class="distribution-rule-summary">
                        Если {{ conditionSummary(rule) }}
                    </div>
                    <div class="distribution-rule-summary">
                        То: отдел «{{
                            departmentName(rule.actions.department_id)
                        }}»,
                        {{
                            rule.actions.user_id
                                ? (employees.find(
                                      (employee) =>
                                          employee.id === rule.actions.user_id,
                                  )?.name ?? 'сотрудник не найден')
                                : 'наименее загруженный доступный сотрудник'
                        }}
                    </div>
                    <div class="distribution-rule-actions">
                        <button
                            class="btn small"
                            type="button"
                            :disabled="processing"
                            @click="editRule(rule)"
                        >
                            Изменить
                        </button>
                        <button
                            class="btn small danger"
                            type="button"
                            :disabled="processing"
                            @click="deleteRule(rule)"
                        >
                            Удалить
                        </button>
                    </div>
                </article>
            </div>
        </div>

        <div v-if="editorOpen" class="panel distribution-rule-editor">
            <div class="head">
                {{ draft.id === null ? 'Новое правило' : 'Изменение правила' }}
            </div>
            <form
                class="body distribution-rule-form"
                @submit.prevent="saveRule"
            >
                <div class="ai-box">
                    <strong>AI-описание правил (естественный язык)</strong>
                    <textarea
                        v-model="aiDescription"
                        style="margin: 10px 0"
                        maxlength="2000"
                        rows="4"
                        placeholder="Например: если клиент из Москвы пишет о ремонте, направить в отдел ремонта, кроме случаев, когда сотрудник в отпуске"
                    ></textarea>
                    <div class="distribution-rule-actions">
                        <button
                            type="button"
                            class="btn small primary"
                            :disabled="processing || !aiDescription.trim()"
                            @click="describeRule"
                        >
                            Проанализировать и создать черновик
                        </button>
                    </div>
                    <p v-if="aiExplanation" class="muted" role="status">
                        {{
                            aiSource === 'fallback' ? 'Резервный разбор. ' : ''
                        }}
                        {{ aiExplanation }}
                    </p>
                    <p class="muted">
                        Результат будет показан как черновик. Проверьте его и
                        нажмите «Сохранить», чтобы подтвердить правило.
                    </p>
                </div>

                <label class="distribution-rule-field">
                    Название правила
                    <input
                        v-model.trim="draft.name"
                        type="text"
                        maxlength="255"
                        required
                    />
                </label>

                <label v-if="canManageAll" class="distribution-rule-field">
                    Область действия
                    <select v-model="draft.department_id">
                        <option :value="null">Все отделы</option>
                        <option
                            v-for="department in departments"
                            :key="department.id"
                            :value="department.id"
                        >
                            {{ department.name }}
                        </option>
                    </select>
                </label>

                <label class="distribution-rule-field">
                    Приоритет — меньшее число применяется раньше
                    <input
                        v-model.number="draft.priority"
                        type="number"
                        min="1"
                        max="1000000"
                        required
                    />
                </label>

                <fieldset class="distribution-rule-conditions">
                    <legend>Условия</legend>
                    <label class="distribution-rule-field">
                        Правило объединения условий
                        <select v-model="draft.conditions.match">
                            <option value="all">
                                Если И — выполняются все
                            </option>
                            <option value="any">
                                Если ИЛИ — выполняется любое
                            </option>
                        </select>
                    </label>

                    <div
                        v-for="(condition, index) in draft.conditions.items"
                        :key="index"
                        class="distribution-condition"
                    >
                        <span class="distribution-condition-join">
                            {{
                                index === 0
                                    ? 'Если'
                                    : draft.conditions.match === 'all'
                                      ? 'И'
                                      : 'ИЛИ'
                            }}
                        </span>
                        <select
                            v-model="condition.field"
                            aria-label="Поле условия"
                            @change="updateConditionField(condition)"
                        >
                            <option
                                v-for="(label, field) in fieldLabels"
                                :key="field"
                                :value="field"
                            >
                                {{ label }}
                            </option>
                        </select>
                        <select
                            v-model="condition.operator"
                            aria-label="Оператор условия"
                        >
                            <option
                                v-for="(label, operator) in operatorLabels"
                                :key="operator"
                                :value="operator"
                            >
                                {{ label }}
                            </option>
                        </select>

                        <select
                            v-if="condition.field === 'employee_status'"
                            v-model="condition.value"
                            aria-label="Статус сотрудника"
                        >
                            <option value="available">Доступен</option>
                            <option value="pause">Пауза</option>
                            <option value="vacation">Отпуск</option>
                            <option value="sick">Больничный</option>
                        </select>
                        <select
                            v-else-if="condition.field === 'channel'"
                            v-model="condition.value"
                            aria-label="Канал обращения"
                        >
                            <option
                                v-for="option in chatChannelOptions()"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                        <select
                            v-else-if="condition.field === 'department'"
                            v-model="condition.value"
                            aria-label="Отдел сотрудника"
                        >
                            <option
                                v-for="department in departments"
                                :key="department.id"
                                :value="String(department.id)"
                            >
                                {{ department.name }}
                            </option>
                        </select>
                        <input
                            v-else
                            v-model="condition.value"
                            :type="
                                condition.field === 'employee_load' ||
                                condition.field === 'employee_rating'
                                    ? 'number'
                                    : 'text'
                            "
                            :min="condition.field === 'employee_rating' ? 1 : 0"
                            :max="
                                condition.field === 'employee_rating'
                                    ? 5
                                    : undefined
                            "
                            :step="
                                condition.field === 'employee_rating'
                                    ? '0.1'
                                    : '1'
                            "
                            :placeholder="
                                condition.field === 'topic'
                                    ? 'Фрагмент текста обращения'
                                    : condition.field === 'city'
                                      ? 'Город'
                                      : condition.field === 'region'
                                        ? 'Область'
                                        : ''
                            "
                            aria-label="Значение условия"
                            required
                        />
                        <button
                            class="btn small danger"
                            type="button"
                            :disabled="draft.conditions.items.length === 1"
                            aria-label="Удалить условие"
                            @click="removeCondition(index)"
                        >
                            Удалить
                        </button>
                    </div>

                    <button
                        class="btn small"
                        type="button"
                        :disabled="draft.conditions.items.length >= 20"
                        @click="addCondition"
                    >
                        Добавить условие
                    </button>
                </fieldset>

                <fieldset class="distribution-rule-conditions">
                    <legend>Действие «То»</legend>
                    <label class="distribution-rule-field">
                        Направить в отдел
                        <select
                            v-model="draft.actions.department_id"
                            @change="draft.actions.user_id = null"
                        >
                            <option v-if="canManageAll" :value="null">
                                Любой отдел
                            </option>
                            <option
                                v-for="department in departments"
                                :key="department.id"
                                :value="department.id"
                            >
                                {{ department.name }}
                            </option>
                        </select>
                    </label>

                    <label class="distribution-rule-field">
                        Сотрудник
                        <select v-model="draft.actions.user_id">
                            <option :value="null">
                                {{
                                    draft.actions.department_id === null
                                        ? 'Автоматически: лучший доступный среди всех отделов'
                                        : 'Автоматически: наименее загруженный доступный'
                                }}
                            </option>
                            <option
                                v-for="employee in targetEmployees"
                                :key="employee.id"
                                :value="employee.id"
                            >
                                {{ employee.name }}
                            </option>
                        </select>
                    </label>
                    <p class="muted">
                        При автоматическом выборе учитываются доступность,
                        активные чаты и средняя оценка сотрудника (1–5).
                    </p>
                </fieldset>

                <label class="distribution-rule-active">
                    <input v-model="draft.is_active" type="checkbox" />
                    Правило активно
                </label>

                <div class="distribution-rule-actions">
                    <button
                        class="btn primary"
                        type="submit"
                        :disabled="processing"
                    >
                        {{ processing ? 'Сохранение…' : 'Сохранить правило' }}
                    </button>
                    <button
                        class="btn"
                        type="button"
                        :disabled="processing"
                        @click="editorOpen = false"
                    >
                        Отмена
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>
