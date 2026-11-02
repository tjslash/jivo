<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use SimpleXMLElement;
use Throwable;

#[Signature('catalog:generate')]
#[Description('Скачивает XML-фид top-stm.ru и генерирует docs/ai/catalog.md')]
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

        $markdown = "## Offers\n\n";
        $count = 0;

        foreach ($xml->shop->offers->offer as $offer) {
            $markdown .= $this->renderOffer($offer);
            $count++;
        }

        $path = base_path('docs/ai/catalog.md');
        $temporaryPath = $path.'.tmp';

        if (file_put_contents($temporaryPath, $markdown) === false || ! rename($temporaryPath, $path)) {
            @unlink($temporaryPath);
            $this->error('Не удалось записать файл '.$path);

            return self::FAILURE;
        }

        $this->info("Каталог обновлён, предложений: {$count}.");

        return self::SUCCESS;
    }

    /**
     * Формирует Markdown-блок одного предложения.
     *
     * @param  SimpleXMLElement  $offer  Элемент offer из фида.
     * @return string Markdown-представление предложения.
     */
    private function renderOffer(SimpleXMLElement $offer): string
    {
        $block = '### Offer ID: '.trim((string) $offer['id'])."\n\n";
        $block .= '- **URL:** '.trim((string) $offer->url)."\n";
        $block .= '- **Price:** '.trim((string) $offer->price)."\n";
        $block .= '- **CurrencyId:** '.trim((string) $offer->currencyId)."\n";
        $block .= '- **CategoryId:** '.trim((string) $offer->categoryId)."\n";
        $block .= "- **Pictures:**\n";

        foreach ($offer->picture as $picture) {
            $block .= '    - '.trim((string) $picture)."\n";
        }

        $block .= '- **Name:** '.trim((string) $offer->name)."\n";
        $block .= '- **Description:** '.trim(str_replace("\r\n", "\n", (string) $offer->description))."\n\n";
        $block .= '- **Barcode:** '.trim((string) $offer->barcode)."\n\n";

        return $block;
    }
}
