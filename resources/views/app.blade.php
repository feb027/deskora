<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <script>
            const storedThemeValue = localStorage.getItem('deskora-theme');
            const storedTheme = storedThemeValue === 'light' || storedThemeValue === 'dark' || storedThemeValue === 'system'
                ? storedThemeValue
                : 'system';
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            const resolvedTheme = storedTheme === 'system' ? (prefersDark ? 'dark' : 'light') : storedTheme;
            document.documentElement.dataset.theme = resolvedTheme;
            document.documentElement.classList.toggle('dark', resolvedTheme === 'dark');
        </script>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @routes
        @viteReactRefresh
        @php
            $componentPath = str_starts_with($page['component'], 'modules/')
                ? "resources/js/{$page['component']}.tsx"
                : "resources/js/Pages/{$page['component']}.tsx";
        @endphp
        @vite(['resources/js/app.tsx', $componentPath])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
