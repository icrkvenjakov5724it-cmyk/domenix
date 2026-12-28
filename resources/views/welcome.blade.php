@php
    $steps = [
        '1. Podnesite zahtev' => 'Izaberite naziv i ekstenziju, unesite kontakte i DNS servere.',
        '2. Provera operatera' => 'Operater proverava podatke i po potrebi ih ispravlja.',
        '3. Registracija' => 'Zahtev se prosleđuje registru, a vi vidite ishod.',
    ];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <link rel="icon" type="image/svg+xml" href="/images/domenix-mark.svg">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen bg-gray-100">
            <header class="border-b border-gray-100 bg-white">
                <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                    <x-application-logo class="block h-9 w-auto" />
                    <a href="{{ route('login') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        Prijava
                    </a>
                </div>
            </header>

            <main class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
                <div class="text-center">
                    <h1>
                        <img src="{{ asset('images/domenix-logo.svg') }}" alt="Domenix" class="mx-auto w-full max-w-md">
                    </h1>
                    <p class="mx-auto mt-8 max-w-2xl text-lg text-gray-600">
                        Sistem za podnošenje i obradu zahteva za registraciju internet domena
                    </p>
                </div>

                <div class="mt-16 grid grid-cols-1 gap-6 md:grid-cols-3">
                    @foreach ($steps as $title => $text)
                        <section class="border-t-4 border-indigo-500 bg-white p-6 shadow-sm sm:rounded-lg">
                            <h2 class="text-lg font-medium text-gray-900">{{ $title }}</h2>
                            <p class="mt-2 text-gray-600">{{ $text }}</p>
                        </section>
                    @endforeach
                </div>

                @if ($extensions->isNotEmpty())
                    <section class="mt-16 text-center">
                        <h2 class="text-lg font-medium text-gray-900">Dostupne ekstenzije</h2>
                        <ul class="mt-4 flex flex-wrap justify-center gap-3">
                            @foreach ($extensions as $extension)
                                <li class="rounded-full bg-indigo-100 px-4 py-1 font-medium text-indigo-800">.{{ $extension }}</li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </main>
        </div>
    </body>
</html>
