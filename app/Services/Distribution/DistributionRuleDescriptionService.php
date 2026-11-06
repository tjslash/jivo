<?php

namespace App\Services\Distribution;

use App\Ai\Agents\DistributionRuleDescription;
use App\Models\Department;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use JsonException;
use Laravel\Ai\Exceptions\AiException;

class DistributionRuleDescriptionService
{
    public function __construct(
        private readonly DistributionRuleAiResponseParser $responseParser,
        private readonly DistributionRuleDescriptionFallback $fallback,
    ) {}

    /**
     * Создаёт черновик правила с помощью AI или поддерживаемого резервного разбора.
     *
     * @param  string  $description  Естественно-языковое описание правила.
     * @param  Collection<int, Department>  $departments  Отделы, доступные пользователю.
     * @return array{name: string, conditions: array{match: string, items: list<array{field: string, operator: string, value: string}>}, actions: array{department_id: int|null, user_id: int|null}, priority: int, explanation: string, source: string}
     *
     * @throws InvalidArgumentException Если AI-ответ некорректен, а резервный разбор не подходит.
     * @throws JsonException Если список доступных отделов не сериализуется.
     */
    public function describe(string $description, Collection $departments): array
    {
        if ($this->providerIsUnconfigured()) {
            return $this->fallbackResult($description, $departments);
        }

        $context = $departments->map(fn (Department $department): array => [
            'id' => $department->id,
            'name' => $department->name,
            'slug' => $department->slug,
            'employees' => $department->users
                ->map(fn ($employee): array => [
                    'id' => $employee->id,
                    'name' => $employee->name,
                ])
                ->values()
                ->all(),
        ])->values()->all();

        $prompt = sprintf(
            "Доступные отделы и сотрудники (используй только эти идентификаторы):\n%s\n\nОписание правила:\n%s",
            json_encode($context, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            $description,
        );

        try {
            $response = (new DistributionRuleDescription)
                ->prompt($prompt, timeout: (int) config('services.ai.timeout', 30))
                ->toArray();
        } catch (AiException $exception) {
            Log::warning('AI-провайдер не смог сформировать правило распределения.', [
                'exception' => $exception->getMessage(),
            ]);

            return $this->fallbackResult($description, $departments);
        }

        try {
            return [
                ...$this->responseParser->parse($response, $departments),
                'source' => 'ai',
            ];
        } catch (InvalidArgumentException $exception) {
            Log::warning('Ответ AI для правила распределения не прошёл проверку.', [
                'exception' => $exception->getMessage(),
            ]);

            return $this->fallbackResult($description, $departments);
        }
    }

    /**
     * Использует локальный разбор вместо вызова провайдера без настроенных учетных данных.
     */
    private function providerIsUnconfigured(): bool
    {
        $providerName = config('ai.default');
        $provider = config("ai.providers.{$providerName}", []);
        $driver = $provider['driver'] ?? null;

        return ! filled($provider['key'] ?? null)
            && ! in_array($driver, ['ollama', 'bedrock'], true);
    }

    /**
     * Помечает в ответе черновик, созданный резервным разбором.
     *
     * @param  Collection<int, Department>  $departments  Отделы, доступные пользователю.
     * @return array{name: string, conditions: array{match: string, items: list<array{field: string, operator: string, value: string}>}, actions: array{department_id: int, user_id: null}, priority: int, explanation: string, source: string}
     */
    private function fallbackResult(string $description, Collection $departments): array
    {
        return [
            ...$this->fallback->parse($description, $departments),
            'source' => 'fallback',
        ];
    }
}
