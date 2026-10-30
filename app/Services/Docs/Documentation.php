<?php

namespace App\Services\Docs;

use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\GithubFlavoredMarkdownConverter;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Node\Query;
use RuntimeException;

class Documentation
{
    /**
     * Возвращает список страниц документации.
     *
     * @return list<array{slug: string, title: string, path: string, admin_only: bool, section: string}>
     */
    public function pages(): array
    {
        return [
            ['slug' => 'index', 'title' => 'Обзор', 'path' => 'docs/index.md', 'admin_only' => false, 'section' => 'Общая документация'],
            ['slug' => 'technical-specifications', 'title' => 'Техническое задание', 'path' => 'docs/technical-specifications.md', 'admin_only' => false, 'section' => 'Общая документация'],
            ['slug' => 'oauth', 'title' => 'Авторизация через CRM', 'path' => 'docs/pages/oauth.md', 'admin_only' => false, 'section' => 'Общая документация'],
            ['slug' => 'chat', 'title' => 'Диалоги', 'path' => 'docs/pages/chat.md', 'admin_only' => false, 'section' => 'Общая документация'],
            ['slug' => 'jivo-integration', 'title' => 'Интеграция с Jivo', 'path' => 'docs/pages/jivo-integration.md', 'admin_only' => false, 'section' => 'Общая документация'],
            ['slug' => 'distribution-rules', 'title' => 'Распределение обращений', 'path' => 'docs/pages/distribution-rules.md', 'admin_only' => false, 'section' => 'Общая документация'],
            ['slug' => 'profile', 'title' => 'Профиль и настройки', 'path' => 'docs/pages/profile.md', 'admin_only' => false, 'section' => 'Общая документация'],
            ['slug' => 'notifications', 'title' => 'Уведомления о событиях', 'path' => 'docs/pages/notifications.md', 'admin_only' => false, 'section' => 'Общая документация'],
            ['slug' => 'audit-log', 'title' => 'Журнал действий', 'path' => 'docs/pages/audit-log.md', 'admin_only' => false, 'section' => 'Общая документация'],
            ['slug' => 'bot', 'title' => 'AI-бот: принцип работы', 'path' => 'docs/pages/bot.md', 'admin_only' => false, 'section' => 'Общая документация'],
            ['slug' => 'code-quality', 'title' => 'Качество кода и тестирование', 'path' => 'docs/pages/code-quality.md', 'admin_only' => false, 'section' => 'Техническая документация'],
            ['slug' => 'testsuites', 'title' => 'Ручное тестирование', 'path' => 'docs/pages/testsuites.md', 'admin_only' => false, 'section' => 'Техническая документация'],
            ['slug' => 'changelog', 'title' => 'История изменений', 'path' => 'docs/pages/changelog.md', 'admin_only' => false, 'section' => 'Техническая документация'],
            ['slug' => 'bot-admin-instructions', 'title' => 'Инструкция администратора AI-бота', 'path' => 'docs/pages/bot-admin-instructions.md', 'admin_only' => true, 'section' => 'Для администраторов'],
            ['slug' => 'bot-database', 'title' => 'Данные AI-бота', 'path' => 'docs/pages/bot-database.md', 'admin_only' => true, 'section' => 'Для администраторов'],
            ['slug' => 'bot-tools', 'title' => 'Инструменты AI-бота', 'path' => 'docs/pages/bot-tools.md', 'admin_only' => true, 'section' => 'Для администраторов'],
            ['slug' => 'bot-system-prompt', 'title' => 'Инструкция для бота', 'path' => 'docs/ai/system_prompt.md', 'admin_only' => true, 'section' => 'Для администраторов'],
            ['slug' => 'bot-tools-source', 'title' => 'Инструменты бота', 'path' => 'docs/ai/tools.md', 'admin_only' => true, 'section' => 'Для администраторов'],
            ['slug' => 'bot-knowledge-base', 'title' => 'База знаний бота', 'path' => 'docs/ai/knowledge_base.md', 'admin_only' => true, 'section' => 'Для администраторов'],
        ];
    }

    /**
     * Находит страницу документации по слагу.
     *
     * @param  string  $slug  Слаг страницы документации.
     * @return array{slug: string, title: string, path: string, admin_only: bool, section: string}|null
     */
    public function find(string $slug): ?array
    {
        foreach ($this->pages() as $page) {
            if ($page['slug'] === $slug) {
                return $page;
            }
        }

        return null;
    }

    /**
     * Преобразует Markdown-страницу документации в HTML.
     *
     * @param  string  $path  Путь к файлу относительно корня репозитория.
     *
     * @throws RuntimeException Если файл не найден или недоступен для чтения.
     */
    public function render(string $path): string
    {
        $absolutePath = base_path($path);

        if (! is_file($absolutePath)) {
            throw new RuntimeException("Страница документации не найдена: {$path}");
        }

        $markdown = file_get_contents($absolutePath);

        if ($markdown === false) {
            throw new RuntimeException("Не удалось прочитать страницу документации: {$path}");
        }

        $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'allow',
        ]);

        $converter->getEnvironment()->addEventListener(
            DocumentParsedEvent::class,
            function (DocumentParsedEvent $event) use ($path): void {
                $this->rewriteLinks($event->getDocument(), $path);
            },
        );

        return (string) $converter->convert($markdown);
    }

    /**
     * Переписывает ссылки в дереве документа.
     *
     * @param  Document  $document  Разобранный документ Markdown.
     * @param  string  $sourcePath  Путь к исходному файлу относительно корня репозитория.
     */
    private function rewriteLinks(Document $document, string $sourcePath): void
    {
        $pathMap = $this->pathMap();
        $query = new Query;
        $query->where(Query::type(Link::class));

        foreach ($query->findAll($document) as $node) {
            \assert($node instanceof Link);

            $node->setUrl($this->resolveUrl($node->getUrl(), $sourcePath, $pathMap));
        }
    }

    /**
     * Возвращает соответствие путей страниц документации их слагам.
     *
     * @return array<string, string>
     */
    private function pathMap(): array
    {
        $map = [];

        foreach ($this->pages() as $page) {
            $map[$page['path']] = $page['slug'];
        }

        return $map;
    }

    /**
     * Преобразует адрес ссылки Markdown в адрес для HTML-документации.
     *
     * @param  string  $url  Исходный адрес ссылки.
     * @param  string  $sourcePath  Путь к исходному файлу относительно корня репозитория.
     * @param  array<string, string>  $pathMap  Соответствие путей страниц слагам.
     */
    private function resolveUrl(string $url, string $sourcePath, array $pathMap): string
    {
        if ($url === '' || str_starts_with($url, '#')) {
            return $url;
        }

        if (parse_url($url, PHP_URL_SCHEME) !== null || str_starts_with($url, '//')) {
            return $url;
        }

        $fragment = parse_url($url, PHP_URL_FRAGMENT);
        $path = parse_url($url, PHP_URL_PATH) ?? $url;

        $target = $this->resolveRepositoryPath($path ?: '', $sourcePath);

        if (isset($pathMap[$target])) {
            $slug = $pathMap[$target];

            $resolved = $slug === 'index'
                ? route('docs.index')
                : route('docs.show', ['slug' => $slug]);

            return $fragment !== null ? "{$resolved}#{$fragment}" : $resolved;
        }

        $resolved = "https://github.com/itblag/jivo/blob/master/{$target}";

        return $fragment !== null ? "{$resolved}#{$fragment}" : $resolved;
    }

    /**
     * Определяет путь к файлу относительно корня репозитория.
     *
     * Абсолютные ссылки в Markdown считаются относительно корня документации (каталог `docs/`).
     *
     * @param  string  $path  Адрес из ссылки Markdown.
     * @param  string  $sourcePath  Путь к исходному файлу относительно корня репозитория.
     * @return string Путь к файлу относительно корня репозитория.
     */
    private function resolveRepositoryPath(string $path, string $sourcePath): string
    {
        if (str_starts_with($path, '/')) {
            return $this->normalizePath('docs/'.ltrim($path, '/'));
        }

        return $this->normalizePath(dirname($sourcePath).'/'.$path);
    }

    /**
     * Нормализует путь, разрешая сегменты `.` и `..`.
     *
     * @param  string  $path  Путь к файлу для нормализации.
     * @return string Нормализованный путь.
     */
    private function normalizePath(string $path): string
    {
        $segments = [];

        foreach (explode('/', str_replace('\\', '/', $path)) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }

            if ($segment === '..') {
                array_pop($segments);

                continue;
            }

            $segments[] = $segment;
        }

        return implode('/', $segments);
    }
}
