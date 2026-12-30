<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'Campus Events') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-gray-100 text-gray-900">
        <div class="min-h-screen flex flex-col">

            {{-- Top bar --}}
            <header class="max-w-5xl w-full mx-auto px-6 py-6">
                <div class="flex items-center gap-3">
                    <x-application-logo class="h-9 w-auto fill-current text-indigo-600" />
                    <span class="text-lg font-semibold">{{ config('app.name', 'Campus Events') }}</span>
                </div>
            </header>

            {{-- Main part --}}
            <main class="flex-1 max-w-5xl w-full mx-auto px-6 py-10">

                <section class="text-center">
                    <h1 class="text-4xl sm:text-5xl font-bold text-gray-900">Campus Events</h1>
                    <p class="mt-6 max-w-2xl mx-auto text-lg text-gray-600">
                        A campus event registration and ticketing system where students can browse campus events,
                        register, receive a QR ticket, and check in at the event entrance.
                    </p>

                    <div class="mt-8 flex flex-wrap items-center justify-center gap-4">
                        @auth
                            <a href="{{ route('dashboard') }}"
                               class="px-6 py-3 bg-indigo-600 text-white rounded-md font-semibold hover:bg-indigo-500">
                                Go to my dashboard
                            </a>
                        @endauth

                        @guest
                            @if (Route::has('login'))
                                <a href="{{ route('login') }}"
                                   class="px-6 py-3 bg-indigo-600 text-white rounded-md font-semibold hover:bg-indigo-500">
                                    Log in
                                </a>
                            @endif

                            @if (Route::has('register'))
                                <a href="{{ route('register') }}"
                                   class="px-6 py-3 bg-white text-indigo-700 border border-indigo-300 rounded-md font-semibold hover:bg-indigo-50">
                                    Register
                                </a>
                            @endif
                        @endguest
                    </div>
                </section>

                <section class="mt-16 grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-lg font-semibold">Browse and register</h2>
                        <p class="mt-2 text-sm text-gray-600">Find approved campus events and take a seat before the event is full.</p>
                    </div>
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-lg font-semibold">Get a QR ticket</h2>
                        <p class="mt-2 text-sm text-gray-600">Every registration has its own QR ticket that you can show or print.</p>
                    </div>
                    <div class="bg-white rounded-lg shadow-sm p-6">
                        <h2 class="text-lg font-semibold">Check in at the door</h2>
                        <p class="mt-2 text-sm text-gray-600">Organizers check in students with their ticket code and see an attendance report.</p>
                    </div>
                </section>
            </main>

            <footer class="max-w-5xl w-full mx-auto px-6 py-6 text-center text-sm text-gray-500">
                Web and Cloud Technology 2 project, Royal University of Phnom Penh
            </footer>
        </div>
    </body>
</html>
