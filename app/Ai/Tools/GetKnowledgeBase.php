<?php

namespace App\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Tools\Request;
use Stringable;

class GetKnowledgeBase extends SupportBotTool
{
    /**
     * Возвращает описание инструмента.
     */
    public function description(): Stringable|string
    {
        return 'Возвращает подтвержденные сведения компании по указанной теме.';
    }

    /**
     * Обрабатывает запрос на получение сведений из базы знаний.
     *
     * @param  Request  $request  Запрос с аргументами инструмента.
     * @return Stringable|string JSON-строка с результатом поиска.
     */
    public function handle(Request $request): Stringable|string
    {
        $arguments = $request->validate([
            'topic' => ['required', 'string', 'max:200'],
        ]);
        $knowledge = file_get_contents(base_path('docs/ai/knowledge_base.md'));

        if ($knowledge === false) {
            throw new \RuntimeException('Не удалось прочитать утвержденную базу знаний.');
        }

        $topic = mb_strtolower($arguments['topic']);
        $sections = array_values(array_filter(
            preg_split('/(?=^### )/m', $knowledge) ?: [],
            static fn (string $section): bool => str_contains(mb_strtolower($section), $topic),
        ));
        $result = ['content' => implode("\n\n", array_slice($sections, 0, 3)), 'found' => $sections !== []];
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
        return ['topic' => $schema->string()->required()];
    }
}
