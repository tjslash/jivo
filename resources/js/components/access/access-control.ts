export interface Permission {
    id: number;
    name: string;
    description: string | null;
    is_system: boolean;
}

export interface Role {
    id: number;
    name: string;
    permission_count: number;
    is_system: boolean;
}

export interface AccessUser {
    id: number;
    name: string;
    email: string;
    role_id: number | null;
    role_name: string | null;
}

interface ErrorResponse {
    message?: string;
    errors?: Record<string, string[]>;
}

export async function requestAccess<T>(
    csrfToken: string,
    url: string,
    method = 'GET',
    body?: Record<string, unknown>,
): Promise<T> {
    const response = await fetch(url, {
        method,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
        ...(body ? { body: JSON.stringify(body) } : {}),
    });
    const result = (await response.json()) as T & ErrorResponse;

    if (!response.ok) {
        const validationMessage = result.errors
            ? Object.values(result.errors).flat()[0]
            : undefined;

        throw new Error(
            validationMessage ||
                result.message ||
                `Запрос завершился с ошибкой ${response.status}.`,
        );
    }

    return result;
}

export function sortItems<T>(
    items: T[],
    key: keyof T,
    descending: boolean,
): T[] {
    return [...items].sort((first, second) => {
        const firstValue = first[key];
        const secondValue = second[key];
        const comparison =
            typeof firstValue === 'number' && typeof secondValue === 'number'
                ? firstValue - secondValue
                : String(firstValue ?? '').localeCompare(
                      String(secondValue ?? ''),
                      'ru',
                  );

        return descending ? -comparison : comparison;
    });
}

export function errorText(error: unknown, fallback: string): string {
    return error instanceof Error ? error.message : fallback;
}
