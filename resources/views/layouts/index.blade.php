<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
        <title>Jivo</title>
        <meta name="robots" content="noindex, nofollow">
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap">
    </head>
    <body
        <div id="page-container" class="sidebar-o side-scroll">
            @include('include.sidebar')
            <main id="main-container">
                @yield('content')
            </main>
        </div>
        @vite([
            'resources/css/app.css', 
            'resources/css/xdream.css',
            'resources/js/app.js',
        ])
    </body>
</html>