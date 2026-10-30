<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Docs\Documentation;
use App\Support\AccessControl;
use Illuminate\Support\Facades\Auth;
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

        if ($page['admin_only'] && ! $this->isAdministrator()) {
            abort(403);
        }

        return view('docs', [
            'title' => $page['title'],
            'slug' => $slug,
            'html' => $this->documentation->render($page['path']),
            'navigation' => $this->navigation($slug),
        ]);
    }

    /**
     * Возвращает элементы навигации по документации.
     *
     * @param  string  $current  Слаг текущей страницы документации.
     * @return list<array{title: string, url: string, active: bool, section: string, section_title: bool}>
     */
    private function navigation(string $current): array
    {
        $visiblePages = array_values(array_filter(
            $this->documentation->pages(),
            fn (array $page): bool => ! $page['admin_only'] || $this->isAdministrator(),
        ));
        $previousSection = null;

        return array_map(function (array $page) use ($current, &$previousSection): array {
            $sectionTitle = $page['section'] !== $previousSection;
            $previousSection = $page['section'];

            return [
                'title' => $page['title'],
                'url' => $page['slug'] === 'index'
                    ? route('docs.index')
                    : route('docs.show', ['slug' => $page['slug']]),
                'active' => $page['slug'] === $current,
                'section' => $page['section'],
                'section_title' => $sectionTitle,
            ];
        }, $visiblePages);
    }

    /**
     * Проверяет право администратора на закрытые страницы документации.
     */
    private function isAdministrator(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && AccessControl::hasPermission($user, 'settings.manage.all');
    }
}
