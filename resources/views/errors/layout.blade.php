<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('title', 'Terjadi Kesalahan') · {{ config('app.name', 'Ticketing IT') }}</title>

        <script>
            (function () {
                if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
                    document.documentElement.classList.add('dark');
                }
            })();
        </script>

        @vite('resources/css/app.css')
    </head>
    <body class="flex min-h-screen items-center justify-center bg-background p-6 font-sans text-foreground antialiased">
        <main class="w-full max-w-md text-center">
            <p class="text-7xl font-semibold tracking-tight text-primary">@yield('code')</p>
            <h1 class="mt-4 text-2xl font-semibold">@yield('heading')</h1>
            <p class="mt-2 text-sm text-muted-foreground">@yield('message')</p>

            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                @auth
                    <a
                        href="{{ route('dashboard') }}"
                        class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground shadow-xs transition-colors hover:bg-primary/90"
                    >
                        Kembali ke Dashboard
                    </a>
                @else
                    <a
                        href="{{ route('login') }}"
                        class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground shadow-xs transition-colors hover:bg-primary/90"
                    >
                        Masuk
                    </a>
                @endauth

                <button
                    type="button"
                    onclick="window.location.reload()"
                    class="inline-flex items-center justify-center rounded-md border border-input bg-background px-4 py-2 text-sm font-medium shadow-xs transition-colors hover:bg-accent hover:text-accent-foreground"
                >
                    Muat Ulang
                </button>
            </div>
        </main>
    </body>
</html>
