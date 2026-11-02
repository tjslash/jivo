<?php

namespace App\Console\Commands;

use App\Models\CatalogItem;
use Carbon\CarbonInterface;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use SimpleXMLElement;
use Throwable;

#[Signature('catalog:generate')]
#[Description('Скачивает XML-фид top-stm.ru и синхронизирует таблицу catalog_items')]
class GenerateCatalog extends Command
{
    private const FEED_URL = 'https://top-stm.ru/xml/feedsTSnew.xml';

    /**
     * Загружает фид, преобразует его в Markdown и атомарно записывает каталог.
     *
     * @return int Код завершения команды.
     */
    public function handle(): int
    {
        try {
            $response = Http::timeout(120)->retry(3, 2000)->get(self::FEED_URL)->throw();
        } catch (Throwable $exception) {
            $this->error('Не удалось скачать фид: '.$exception->getMessage());

            return self::FAILURE;
        }

        $previous = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($response->body(), SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if ($xml === false || ! isset($xml->shop->offers->offer)) {
            $this->error('Фид имеет некорректный формат или не содержит предложений.');

            return self::FAILURE;
        }

        $syncedAt = now();
        $rows = [];
        $count = 0;

        foreach ($xml->shop->offers->offer as $offer) {
            $rows[] = $this->mapOffer($offer, $syncedAt);
            $count++;

            if (count($rows) >= 200) {
                $this->store($rows);
                $rows = [];
            }
        }

        $this->store($rows);
        CatalogItem::query()->where('synced_at', '<', $syncedAt)->delete();

        $this->info("Каталог обновлён, предложений: {$count}.");

        return self::SUCCESS;
    }

    /**
     * Сохраняет пачку предложений, обновляя существующие по offer_id.
     *
     * @param  list<array<string, mixed>>  $rows  Строки для сохранения.
     */
    private function store(array $rows): void
    {
        if ($rows !== []) {
            CatalogItem::query()->upsert($rows, ['offer_id'], [
                'url', 'price', 'currency', 'category_id', 'name', 'description',
                'pictures', 'barcode', 'search_text', 'synced_at', 'updated_at',
            ]);
        }
    }

    /**
     * Преобразует предложение фида в строку таблицы.
     *
     * @param  SimpleXMLElement  $offer  Элемент offer из фида.
     * @param  CarbonInterface  $syncedAt  Время текущей синхронизации.
     * @return array<string, mixed> Значения столбцов таблицы catalog_items.
     */
    private function mapOffer(SimpleXMLElement $offer, CarbonInterface $syncedAt): array
    {
        $name = trim((string) $offer->name);
        $description = trim(str_replace("\r\n", "\n", (string) $offer->description));
        $pictures = [];

        foreach ($offer->picture as $picture) {
            $pictures[] = trim((string) $picture);
        }

        $price = trim((string) $offer->price);

        return [
            'offer_id' => trim((string) $offer['id']),
            'url' => trim((string) $offer->url),
            'price' => is_numeric($price) ? (int) round((float) $price) : null,
            'currency' => trim((string) $offer->currencyId) ?: null,
            'category_id' => trim((string) $offer->categoryId) ?: null,
            'name' => $name,
            'description' => $description,
            'pictures' => json_encode($pictures, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'barcode' => trim((string) $offer->barcode) ?: null,
            'search_text' => CatalogItem::buildSearchText($name, $description),
            'synced_at' => $syncedAt,
            'created_at' => $syncedAt,
            'updated_at' => $syncedAt,
        ];
    }
}
