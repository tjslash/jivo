# Качество кода и тестирование

В проекте используются автоматические проверки для Backend и Frontent кода. Перед созданием коммита разработчик должен самостоятельно проверить качество своих изменений, исправить обнаруженные проблемы и убедиться, что относящиеся к изменениям тесты проходят. Проверки в CI дополняют эту ответственность, но не заменяют её.

## Инструменты качества кода

### PHP

- [Laravel Pint](https://laravel.com/docs/pint) проверяет и форматирует PHP-код в соответствии с Laravel-пресетом. Команда `composer lint` применяет форматирование, а `composer lint:check` только проверяет его и завершается с ошибкой, если найдены нарушения.
- [Larastan](https://github.com/larastan/larastan) выполняет статический анализ PHP-кода. Используется конфигурация [`phpstan.neon`](../../phpstan.neon), уровень анализа — 7.
- [Rector](https://github.com/rectorphp/rector) анализирует потенциальные улучшения и рефакторинг. В проверках перед коммитом используется режим `--dry-run`, который не меняет файлы; изменения применяются только явной командой `composer rector:fix`.

### Frontend

- [Vite+](https://viteplus.dev/) запускает проверку frontend-кода: `npm run check`. Для автоматического исправления обнаруженных проблем используйте `npm run check:fix`.
- [Vue TypeScript Checker (`vue-tsc`)](https://github.com/vuejs/language-tools) проверяет типы Vue-компонентов и TypeScript без генерации выходных файлов.
- [Laravel Wayfinder](https://github.com/laravel/wayfinder) генерирует типизированные frontend-функции для Laravel-маршрутов. Генерация выполняется как часть `npm run types:check` перед проверкой `vue-tsc`.

Основные команды:

```bash
# PHP: только проверка форматирования
composer lint:check

# PHP: применить форматирование
composer lint

# PHP: статический анализ
composer larastan

# PHP: проверить возможные изменения Rector без изменения файлов
composer rector

# Frontend: проверки кода
npm run check

# Frontend: генерация функций маршрутов и проверка типов
npm run types:check
```

## Тестирование

Тесты написаны на [Pest](https://pestphp.com/), который использует PHPUnit. Конфигурация PHPUnit находится в [`phpunit.xml`](../../phpunit.xml), а наборы тестов разделены на `tests/Unit` и `tests/Feature`.

Запустить все тесты локально:

```bash
php artisan test
```

Если проект запускается в контейнере Laravel Sail, используйте:

```bash
./vendor/bin/sail artisan test
```

Чтобы сформировать отчёт о покрытии и проверить минимальный порог проекта, запустите тесты через Sail с флагами `--coverage` и `--min=80`:

```bash
./vendor/bin/sail artisan test --coverage --min=80
```

Минимально допустимое покрытие кода в проекте — **80%**. Команда завершится с ошибкой, если фактическое покрытие ниже этого порога.

Запуск отдельных наборов или одного файла:

```bash
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature
php artisan test tests/Feature/AccessControlTest.php
```

Для Feature-тестов в [`tests/Pest.php`](../../tests/Pest.php) настроен базовый Laravel TestCase и `RefreshDatabase`: состояние базы данных обновляется для тестов этого набора. Переменные тестового окружения и параметры PHPUnit заданы в [`phpunit.xml`](../../phpunit.xml).

## Комплексные проверки перед коммитом

Команда `composer test` выполняет последовательность проверок и запускает тесты один раз с измерением покрытия:

1. очищает кэш конфигурации;
2. проверяет форматирование Pint без автоматического исправления;
3. запускает Larastan через `phpstan analyse`;
4. проверяет возможный рефакторинг Rector в режиме `--dry-run`;
5. запускает `php artisan test --coverage --min=80`, формирует отчёт о покрытии и проверяет минимальный порог 80%.

Для локального запуска всей последовательности:

```bash
composer test
```

Команда CI `composer ci:check` дополнительно запускает frontend-проверки (`npm run check`, `npm run types:check`) и вызывает `composer test`. Для сбора покрытия в GitHub Actions PHP настраивается с драйвером PCOV. Проверки выполняются при push в ветку `master` и при открытии pull request. Перед созданием коммита рекомендуется выполнить те же проверки локально и изучить результат каждой из них.
