<?php

use App\Ai\Tools\SearchCatalog;
use App\Models\CatalogItem;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\Tools\Request;

function runSearchCatalog(array $arguments): array
{
    $tool = app(SearchCatalog::class);

    return json_decode((string) $tool->handle(new Request($arguments)), true);
}

it('находит товары по словоформам и возвращает цену и ссылку', function (): void {
    CatalogItem::factory()->create([
        'name' => 'Самоходный кран-паук CHANGSHENG',
        'search_text' => CatalogItem::buildSearchText('Самоходный кран-паук CHANGSHENG', 'гусеничный'),
        'price' => 4404710,
        'url' => 'https://top-stm.ru/catalog/x',
    ]);
    CatalogItem::factory()->create(['name' => 'Погрузчик', 'search_text' => 'погрузчик']);

    $result = runSearchCatalog(['query' => 'нужен кран-паука changsheng']);

    expect($result['found'])->toBeTrue()
        ->and($result['models'])->toHaveCount(1)
        ->and($result['models'][0]['price'])->toBe(4404710)
        ->and($result['models'][0]['url'])->toBe('https://top-stm.ru/catalog/x');
});

it('применяет фильтр по максимальной цене', function (): void {
    CatalogItem::factory()->create(['search_text' => 'кран дорогой', 'price' => 5000000]);
    CatalogItem::factory()->create(['search_text' => 'кран дешевый', 'price' => 1000000]);

    $result = runSearchCatalog(['query' => 'кран', 'filters' => ['max_price' => 2000000]]);

    expect($result['models'])->toHaveCount(1)
        ->and($result['models'][0]['price'])->toBe(1000000);
});

it('возвращает found false, если ничего не найдено', function (): void {
    expect(runSearchCatalog(['query' => 'экскаватор'])['found'])->toBeFalse();
});

it('синхронизирует каталог из фида и удаляет устаревшие позиции', function (): void {
    CatalogItem::factory()->create(['offer_id' => 'old', 'synced_at' => now()->subDay()]);
    $xml = '<yml_catalog><shop><offers><offer id="1"><url>https://x/1</url><price>1500.00</price><currencyId>RUR</currencyId><categoryId>7</categoryId><picture>https://x/p.jpg</picture><name>Кран Тест</name><description>Описание</description></offer></offers></shop></yml_catalog>';
    Http::fake(['*' => Http::response($xml)]);

    $this->artisan('catalog:generate')->assertSuccessful();

    expect(CatalogItem::query()->pluck('offer_id')->all())->toBe(['1'])
        ->and(CatalogItem::first()->price)->toBe(1500)
        ->and(CatalogItem::first()->pictures)->toBe(['https://x/p.jpg'])
        ->and(CatalogItem::first()->search_text)->toContain('кран тест');
});
