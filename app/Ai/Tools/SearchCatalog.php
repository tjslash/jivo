<?php

namespace App\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Tools\Request;
use Stringable;

class SearchCatalog extends SupportBotTool
{
    /**
     * Возвращает описание инструмента.
     */
    public function description(): Stringable|string
    {
        return 'Ищет модели и характеристики только в утвержденном каталоге компании.';
    }

    /**
     * Обрабатывает запрос на поиск моделей в каталоге.
     *
     * @param  Request  $request  Запрос с аргументами инструмента.
     * @return Stringable|string JSON-строка с результатом поиска.
     */
    public function handle(Request $request): Stringable|string
    {
        $arguments = $request->validate([
            'query' => ['required', 'string', 'max:500'],
            'filters' => ['nullable', 'array'],
        ]);
        $query = mb_strtolower($arguments['query']);
        $knowledge = file_get_contents(base_path('docs/ai/knowledge_base.md'));

        if ($knowledge === false) {
            throw new \RuntimeException('Не удалось прочитать утвержденную базу знаний.');
        }

        $matches = [];
        foreach (preg_split('/(?=^#### )/m', $knowledge) ?: [] as $section) {
            if ($section !== '' && str_contains(mb_strtolower($section), $query)) {
                $matches[] = trim($section);
            }
        }
        $result = ['models' => array_slice($matches, 0, 3), 'found' => $matches !== []];
        $this->audit($arguments, $result);

        return json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * Возвращает схему аргументов инструмента.
     *
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->required(),
            'filters' => $schema->object()->nullable(),
        ];
    }
}
