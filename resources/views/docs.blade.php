<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>{{ $title }} — Документация Jivo</title>
        <meta name="robots" content="noindex, nofollow">
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap">
        @vite(['resources/css/docs.scss'])
    </head>
    <body>
        <div class="docs-shell">
            <aside class="docs-sidebar">
                <div class="docs-brand">
                    <span class="dot"></span>
                    <span class="txt">Документация Jivo</span>
                </div>
                <nav class="docs-nav">
                    @foreach ($navigation as $item)
                        @if ($item['section_title'])
                            <div class="docs-nav-section">{{ $item['section'] }}</div>
                        @endif
                        <a href="{{ $item['url'] }}" class="{{ $item['active'] ? 'active' : '' }}">
                            {{ $item['title'] }}
                        </a>
                    @endforeach
                </nav>
                <div class="docs-sidebar-footer">
                    <a href="{{ route('dashboard') }}">← Вернуться в сервис</a>
                </div>
            </aside>
            <main class="docs-content" data-page-slug="{{ $slug }}">
                @if ($slug === 'testsuites')
                    <div class="testsuites-toolbar" aria-label="Навигация по тестированию">
                        <div class="testsuites-progress" aria-live="polite">
                            <strong class="testsuites-progress-count">0 из 0</strong>
                            <span>тестов пройдено</span>
                            <div class="testsuites-progress-track">
                                <span class="testsuites-progress-bar"></span>
                            </div>
                        </div>
                        <button class="testsuites-reset" type="button">Сбросить отметки</button>
                    </div>
                    <nav class="testsuites-toc" aria-label="Содержание тестовых наборов">
                        <div class="testsuites-toc-title">Быстрая навигация</div>
                        <div class="testsuites-toc-list"></div>
                    </nav>
                @endif
                <article class="docs-article">
                    {!! $html !!}
                </article>
                @if ($slug === 'testsuites')
                    <a class="testsuites-top" href="#testsuites-top">↑ Наверх</a>
                @endif
            </main>
        </div>
        <script>
            const testSuitesPage = document.querySelector('[data-page-slug="testsuites"]');

            if (testSuitesPage) {
                const article = testSuitesPage.querySelector('.docs-article');
                const toc = testSuitesPage.querySelector('.testsuites-toc-list');
                const progressCount = testSuitesPage.querySelector('.testsuites-progress-count');
                const progressBar = testSuitesPage.querySelector('.testsuites-progress-bar');
                const resetButton = testSuitesPage.querySelector('.testsuites-reset');
                const headings = article.querySelectorAll('h2, h3');
                const checkboxes = article.querySelectorAll('input.manual-testcase-checkbox');

                article.id = 'testsuites-top';

                const createId = (heading, index) => {
                    const base = heading.textContent
                        .toLowerCase()
                        .replace(/[^a-zа-яё0-9]+/gi, '-')
                        .replace(/^-|-$/g, '') || `section-${index}`;
                    let id = base;
                    let suffix = 2;

                    while (document.getElementById(id)) {
                        id = `${base}-${suffix}`;
                        suffix += 1;
                    }

                    return id;
                };

                headings.forEach((heading, index) => {
                    heading.id = createId(heading, index);

                    const link = document.createElement('a');
                    link.href = `#${heading.id}`;
                    link.textContent = heading.textContent;
                    link.className = heading.tagName === 'H2'
                        ? 'testsuites-toc-suite'
                        : 'testsuites-toc-case';
                    toc.append(link);
                });

                const updateProgress = () => {
                    const completed = [...checkboxes].filter((checkbox) => checkbox.checked).length;
                    const total = checkboxes.length;
                    const percentage = total === 0 ? 0 : Math.round((completed / total) * 100);

                    progressCount.textContent = `${completed} из ${total}`;
                    progressBar.style.width = `${percentage}%`;
                    progressBar.parentElement.setAttribute('aria-valuenow', String(percentage));
                };

                checkboxes.forEach((checkbox) => {
                    const storageKey = `jivo:manual-tests:${checkbox.id}`;
                    const label = checkbox.closest('label');

                    checkbox.checked = localStorage.getItem(storageKey) === 'true';
                    label.classList.toggle('is-completed', checkbox.checked);
                    checkbox.addEventListener('change', () => {
                        localStorage.setItem(storageKey, String(checkbox.checked));
                        label.classList.toggle('is-completed', checkbox.checked);
                        updateProgress();
                    });
                });

                progressBar.parentElement.setAttribute('role', 'progressbar');
                progressBar.parentElement.setAttribute('aria-valuemin', '0');
                progressBar.parentElement.setAttribute('aria-valuemax', '100');
                resetButton.addEventListener('click', () => {
                    checkboxes.forEach((checkbox) => {
                        localStorage.removeItem(`jivo:manual-tests:${checkbox.id}`);
                        checkbox.checked = false;
                        checkbox.closest('label').classList.remove('is-completed');
                    });
                    updateProgress();
                });

                updateProgress();
            }
        </script>
    </body>
</html>
