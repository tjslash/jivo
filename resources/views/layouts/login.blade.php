<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>Jivo</title>
        <meta name="robots" content="noindex, nofollow">
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap">
    </head>
    <body
        @yield('content')
        @vite([
            'resources/css/app.scss',
            'resources/js/app.ts',
        ])
    </body>
</html>