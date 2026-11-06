<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { chatChannelOptions } from '@/lib/chatChannels';

interface ChatFilters {
    status: string;
    channel: string;
    period: string;
    search: string;
}

const status = ref('');
const channel = ref('');
const period = ref('all');
const search = ref('');
const debounceTimer = ref<ReturnType<typeof setTimeout> | null>(null);

const hasActiveFilters = computed(
    () =>
        status.value !== '' ||
        channel.value !== '' ||
        period.value !== 'all' ||
        search.value.trim() !== '',
);

function dispatchFilters(): void {
    const filters: ChatFilters = {
        status: status.value,
        channel: channel.value,
        period: period.value,
        search: search.value.trim(),
    };

    window.dispatchEvent(
        new CustomEvent<ChatFilters>('chat-filters-changed', {
            detail: filters,
        }),
    );
}

function handleSearchInput(): void {
    if (debounceTimer.value !== null) {
        clearTimeout(debounceTimer.value);
    }

    debounceTimer.value = setTimeout(() => {
        debounceTimer.value = null;
        dispatchFilters();
    }, 300);
}

function resetFilters(): void {
    if (debounceTimer.value !== null) {
        clearTimeout(debounceTimer.value);
        debounceTimer.value = null;
    }

    status.value = '';
    channel.value = '';
    period.value = 'all';
    search.value = '';
    dispatchFilters();
}

onMounted(dispatchFilters);

onUnmounted(() => {
    if (debounceTimer.value !== null) {
        clearTimeout(debounceTimer.value);
    }
});
</script>

<template>
    <div class="chat-filters">
        <select
            v-model="status"
            aria-label="Фильтр по статусу"
            @change="dispatchFilters"
        >
            <option value="">Все статусы</option>
            <option value="active">Требуется принять</option>
            <option value="accepted">В работе</option>
            <option value="offline">Ожидает назначения</option>
            <option value="closed">Закрытые</option>
            <option value="finished">Завершённые</option>
        </select>
        <select
            v-model="channel"
            aria-label="Фильтр по каналу"
            @change="dispatchFilters"
        >
            <option value="">Все каналы</option>
            <option
                v-for="option in chatChannelOptions()"
                :key="option.value"
                :value="option.value"
            >
                {{ option.label }}
            </option>
        </select>
        <select
            v-model="period"
            aria-label="Фильтр по периоду"
            @change="dispatchFilters"
        >
            <option value="today">За сегодня</option>
            <option value="yesterday">За вчера</option>
            <option value="3_days">За 3 дня</option>
            <option value="week">За неделю</option>
            <option value="month">За месяц</option>
            <option value="3_months">За 3 месяца</option>
            <option value="6_months">За 6 месяцев</option>
            <option value="year">За 1 год</option>
            <option value="all">За всё время</option>
        </select>
        <input
            v-model="search"
            class="chat-filter-search"
            placeholder="Поиск по имени, телефону или переписке"
            type="search"
            aria-label="Поиск по имени, телефону или тексту переписки"
            @input="handleSearchInput"
        />
        <button
            class="btn chat-filter-reset"
            type="button"
            :disabled="!hasActiveFilters"
            @click="resetFilters"
        >
            Сбросить фильтры
        </button>
    </div>
</template>
