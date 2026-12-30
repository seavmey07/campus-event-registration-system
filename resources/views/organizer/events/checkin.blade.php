<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Check-in
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">

            {{-- Success: large and green --}}
            @if (session('success'))
                <div class="mb-4 rounded-lg bg-green-100 p-6 text-green-800 text-center">
                    <p class="text-3xl font-bold">{{ session('success') }}</p>
                    @if (session('success_time'))
                        <p class="mt-2 text-xl">{{ session('success_time') }}</p>
                    @endif
                </div>
            @endif

            {{-- Refusal: large and red --}}
            @if (session('error'))
                <div class="mb-4 rounded-lg bg-red-100 p-6 text-red-800 text-center">
                    <p class="text-2xl font-bold">{{ session('error') }}</p>
                </div>
            @endif

            @if ($errors->has('ticket_code'))
                <div class="mb-4 rounded-lg bg-red-100 p-6 text-red-800 text-center">
                    <p class="text-2xl font-bold">{{ $errors->first('ticket_code') }}</p>
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    <h3 class="text-lg font-semibold mb-2">{{ $event->title }}</h3>

                    <dl class="text-sm space-y-1 mb-6">
                        <div><span class="font-semibold">Date and Time:</span> {{ $event->event_date->format('d M Y, H:i') }}</div>
                        <div><span class="font-semibold">Venue:</span> {{ $event->venue ?? '-' }}</div>
                    </dl>

                    <div class="grid grid-cols-2 gap-4 mb-6 text-center">
                        <div class="rounded-lg bg-gray-100 p-4">
                            <div class="text-3xl font-bold">{{ $activeCount }}</div>
                            <div class="text-sm">Active registrations</div>
                        </div>
                        <div class="rounded-lg bg-blue-100 p-4">
                            <div class="text-3xl font-bold text-blue-800">{{ $checkedInCount }}</div>
                            <div class="text-sm text-blue-800">Checked in</div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('organizer.events.checkin.store', $event) }}">
                        @csrf

                        <label for="ticket_code" class="block font-semibold mb-2">Ticket code</label>
                        <input type="text"
                               id="ticket_code"
                               name="ticket_code"
                               autofocus
                               autocomplete="off"
                               placeholder="Scan the QR code or paste the ticket code"
                               class="w-full rounded-md border-gray-300 shadow-sm text-lg font-mono">

                        <button type="submit"
                                class="mt-4 px-6 py-3 bg-gray-800 text-white rounded-md text-lg font-semibold hover:bg-gray-700">
                            Check in
                        </button>
                    </form>

                    <div class="mt-6">
                        <a href="{{ route('organizer.events.index') }}"
                           class="text-indigo-600 hover:text-indigo-900 underline text-sm">Back to my events</a>
                    </div>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
