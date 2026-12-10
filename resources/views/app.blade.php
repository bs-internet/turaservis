<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: #ffffff;
            }

            html.dark {
                background-color: #0a1224;
            }
        </style>

        <link rel="icon" href="{{ \App\Support\Branding::favicon() }}">
        <link rel="apple-touch-icon" href="{{ \App\Support\Branding::favicon() }}">

        @fonts

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', \App\Support\InertiaPage::entry($page['component'])])
        <x-inertia::head>
            <title>{{ \App\Support\Branding::name() }}</title>
        </x-inertia::head>

        {{-- Modüllerin <head> eklentisi, uygulama stilinden sonra (ör. demo profilinin renk teması): `layout.head` filtresi, HTML döner. --}}
        {!! hooks()->apply('layout.head', '') !!}
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
