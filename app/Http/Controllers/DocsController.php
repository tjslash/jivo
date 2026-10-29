<?php

namespace App\Http\Controllers;

use App\Services\Docs\Documentation;
use Illuminate\View\View;

class DocsController extends Controller
{
    /**
     * Конструктор контроллера документации.
     *
     * @param  Documentation  $documentation  Сервис для работы с документацией.
     */
    public function __construct(
        private readonly Documentation $documentation,
    ) {}

    /**
     * Показывает обзорную страницу документации.
     */
    public function index(): View
    {
        return $this->renderPage('index');
    }

    /**
     * Показывает страницу документации по слагу.
     *
     * @param  string  $slug  Слаг страницы документации.
     */
    public function show(string $slug): View
    {
        return $this->renderPage($slug);
    }

    /**
     * Формирует данные для шаблона документации.
     *
     * @param  string  $slug  Слаг страницы документации.
     */
    private function renderPage(string $slug): View
    {
        $page = $this->documentation->find($slug);

        if ($page === null) {
            abort(404);
        }

        return view('docs', [
            'title' => $page['title'],
            'html' => $this->documentation->render($page['path']),
            'navigation' => $this->navigation($slug),
        ]);
    }

    /**
     * Возвращает элементы навигации по документации.
     *
     * @param  string  $current  Слаг текущей страницы документации.
     * @return list<array{title: string, url: string, active: bool}>
     */
    private function navigation(string $current): array
    {
        return array_map(function (array $page) use ($current): array {
            return [
                'title' => $page['title'],
                'url' => $page['slug'] === 'index'
                    ? route('docs.index')
                    : route('docs.show', ['slug' => $page['slug']]),
                'active' => $page['slug'] === $current,
            ];
        }, $this->documentation->pages());
    }
}
