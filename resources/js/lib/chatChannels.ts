export interface ChatChannelOption {
    value: string;
    label: string;
}

let cachedOptions: ChatChannelOption[] | null = null;

/**
 * Возвращает список каналов обращений, переданный сервером в атрибуте `data-chat-channels`.
 */
export function chatChannelOptions(): ChatChannelOption[] {
    if (cachedOptions === null) {
        const raw =
            document.querySelector<HTMLElement>('#app')?.dataset.chatChannels;

        try {
            cachedOptions = raw ? (JSON.parse(raw) as ChatChannelOption[]) : [];
        } catch {
            cachedOptions = [];
        }
    }

    return cachedOptions;
}

/**
 * Возвращает название канала; для неизвестного канала — исходное значение или запасной текст.
 *
 * @param channel Значение канала обращения.
 * @param fallback Текст для пустого значения.
 */
export function chatChannelLabel(
    channel: string | null | undefined,
    fallback = 'Чат Jivo',
): string {
    if (!channel) {
        return fallback;
    }

    return (
        chatChannelOptions().find((option) => option.value === channel)
            ?.label ?? channel
    );
}
