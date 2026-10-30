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
            <main class="docs-content">
                <article class="docs-article">
                    {!! $html !!}
                </article>
            </main>
        </div>
    </body>
</html>
