<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Event Details
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">

            @if (session('status'))
                <div class="mb-4 rounded-md bg-green-100 p-4 text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 rounded-md bg-red-100 p-4 text-red-800">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    <h3 class="text-lg font-semibold mb-4">{{ $event->title }}</h3>

                    <dl class="space-y-3 text-sm">
                        <div>
                            <dt class="font-semibold">Description</dt>
                            <dd class="whitespace-pre-line">{{ $event->description ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold">Organizer</dt>
                            <dd>{{ $event->organizer?->name ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold">Date and Time</dt>
                            <dd>{{ $event->event_date->format('d M Y, H:i') }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold">Venue</dt>
                            <dd>{{ $event->venue ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold">Capacity</dt>
                            <dd>{{ $event->capacity }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold">Active registrations</dt>
                            <dd>{{ $activeCount }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold">Seats left</dt>
                            <dd>{{ $seatsLeft }}</dd>
                        </div>
                    </dl>

                    <div class="mt-6">
                        @if ($myRegistration)
                            <span class="px-3 py-1 rounded text-sm font-semibold bg-green-100 text-green-800">Registered</span>
                        @elseif ($hasStarted)
                            <span class="px-3 py-1 rounded text-sm font-semibold bg-gray-200 text-gray-800">Registration closed</span>
                        @elseif ($seatsLeft === 0)
                            <span class="px-3 py-1 rounded text-sm font-semibold bg-red-100 text-red-800">Full</span>
                        @else
                            <form method="POST" action="{{ route('attendee.events.register', $event) }}">
                                @csrf
                                <button type="submit"
                                        class="px-4 py-2 bg-gray-800 text-white rounded-md text-sm font-semibold hover:bg-gray-700">
                                    Register
                                </button>
                            </form>
                        @endif
                    </div>

                    <div class="mt-6">
                        <a href="{{ route('attendee.events.index') }}"
                           class="text-indigo-600 hover:text-indigo-900 underline text-sm">Back to events</a>
                    </div>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
