<?php

namespace App\Models;

use Database\Factories\CatalogItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CatalogItem extends Model
{
    /** @use HasFactory<CatalogItemFactory> */
    use HasFactory;

    /**
     * Поля, доступные для массового заполнения.
     *
     * @var list<string>
     */
    protected $fillable = [
        'offer_id',
        'url',
        'price',
        'currency',
        'category_id',
        'name',
        'description',
        'pictures',
        'barcode',
        'search_text',
        'synced_at',
    ];

    /**
     * Приведения типов атрибутов.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pictures' => 'array',
            'synced_at' => 'datetime',
        ];
    }

    /**
     * Формирует нормализованный текст для поиска по названию и описанию.
     *
     * @param  string  $name  Название товара.
     * @param  string|null  $description  Описание товара.
     * @return string Текст в нижнем регистре.
     */
    public static function buildSearchText(string $name, ?string $description): string
    {
        return mb_strtolower(trim($name."\n".strip_tags((string) $description)));
    }
}
