<?php

namespace App\Http\Controllers;

use App\Services\Docs\Documentation;
use Illuminate\View\View;

class DocsController extends Controller
{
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
     */
    public function show(string $slug): View
    {
        return $this->renderPage($slug);
    }

    /**
     * Формирует данные для шаблона документации.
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
