<?php

namespace App\Ai\Tools;

use App\Models\CatalogItem;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Str;
use Laravel\Ai\Tools\Request;
use Stringable;

class SearchCatalog extends SupportBotTool
{
    private const LIMIT = 5;

    /**
     * Разбивает запрос на слова и обрезает окончания для учета словоформ.
     *
     * @param  string  $query  Поисковый запрос клиента.
     * @return list<string> Нормализованные основы слов.
     */
    private function extractTerms(string $query): array
    {
        preg_match_all('/[\p{L}\p{N}][\p{L}\p{N}\-]*/u', mb_strtolower($query), $matches);

        $terms = [];
        foreach ($matches[0] as $word) {
            if (mb_strlen($word) < 2) {
                continue;
            }

            $terms[] = mb_strlen($word) > 5 ? mb_substr($word, 0, mb_strlen($word) - 2) : $word;
        }

        return array_values(array_unique($terms));
    }

    /**
     * Ищет позиции, в которых встречается не менее заданного числа слов запроса.
     *
     * @param  list<string>  $terms  Основы слов запроса.
     * @param  array<string, mixed>  $filters  Фильтры по цене.
     * @param  int  $minMatches  Минимальное число совпавших слов.
     * @return Collection<int, CatalogItem> Найденные позиции, лучшие совпадения первыми.
     */
    private function findItems(array $terms, array $filters, int $minMatches): Collection
    {
        $patterns = array_map(fn (string $term): string => '%'.addcslashes($term, '%_\\').'%', $terms);
        $score = implode(' + ', array_fill(0, count($terms), '(case when search_text like ? then 1 else 0 end)'));

        return CatalogItem::query()
            ->whereRaw("({$score}) >= ?", [...$patterns, $minMatches])
            ->when($filters['max_price'] ?? null, fn (Builder $builder, mixed $price) => $builder->where('price', '<=', (int) $price))
            ->when($filters['min_price'] ?? null, fn (Builder $builder, mixed $price) => $builder->where('price', '>=', (int) $price))
            ->orderByRaw("({$score}) desc", $patterns)
            ->limit(self::LIMIT)
            ->get();
    }

    /**
     * Возвращает описание инструмента.
     */
    public function description(): Stringable|string
    {
        return 'Ищет модели, цены и ссылки в каталоге компании. Фильтры: max_price, min_price. Возвращает до 5 позиций.';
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
        $terms = $this->extractTerms($arguments['query']);
        $items = collect();

        if ($terms !== []) {
            $items = $this->findItems($terms, $arguments['filters'] ?? [], count($terms));

            if ($items->isEmpty() && count($terms) > 1) {
                $items = $this->findItems($terms, $arguments['filters'] ?? [], (int) ceil(count($terms) / 2));
            }
        }

        $result = [
            'found' => $items->isNotEmpty(),
            'models' => $items->map(fn (CatalogItem $item): array => [
                'id' => $item->offer_id,
                'name' => $item->name,
                'price' => $item->price,
                'currency' => $item->currency,
                'url' => $item->url,
                'description' => Str::limit(trim((string) $item->description), 600),
            ])->all(),
        ];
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
