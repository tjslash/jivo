<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>Jivo</title>
        <meta name="robots" content="noindex, nofollow">
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap">
    </head>
    <body>
        <div class="app" id="app" data-chat-channels="{{ json_encode(\App\Enums\ChatChannel::options(), JSON_UNESCAPED_UNICODE) }}">
            @include('include.sidebar')
            <div class="main">
                @include('include.topbar')
                <div class="content">
                    @yield('content')
                </div>
            </div>
        </div>
        @auth
            <div id="browser-push-app" data-user-id="{{ auth()->id() }}"></div>
        @endauth
        @vite([
            'resources/css/app.scss',
            'resources/js/app.ts',
        ])
    </body>
</html>