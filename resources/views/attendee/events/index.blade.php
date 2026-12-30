<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Browse Events
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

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

            @if ($events->isEmpty())
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        There are no upcoming events open for registration right now.
                    </div>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($events as $event)
                        @php
                            // active_registrations_count comes from withCount() in the controller.
                            $seatsLeft = max(0, $event->capacity - $event->active_registrations_count);
                            // The controller loaded only this student's active registrations.
                            $isRegistered = $event->registrations->isNotEmpty();
                        @endphp

                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 text-gray-900 flex flex-col">
                            <h3 class="text-lg font-semibold mb-2">{{ $event->title }}</h3>

                            <dl class="text-sm space-y-1 mb-4">
                                <div><span class="font-semibold">Date:</span> {{ $event->event_date->format('d M Y, H:i') }}</div>
                                <div><span class="font-semibold">Venue:</span> {{ $event->venue ?? '-' }}</div>
                                <div><span class="font-semibold">Organizer:</span> {{ $event->organizer?->name ?? '-' }}</div>
                                <div><span class="font-semibold">Capacity:</span> {{ $event->capacity }}</div>
                                <div><span class="font-semibold">Seats left:</span> {{ $seatsLeft }}</div>
                            </dl>

                            <div class="mt-auto flex items-center justify-between">
                                <a href="{{ route('attendee.events.show', $event) }}"
                                   class="text-indigo-600 hover:text-indigo-900 underline text-sm">View</a>

                                @if ($isRegistered)
                                    <span class="px-3 py-1 rounded text-sm font-semibold bg-green-100 text-green-800">Registered</span>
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
                        </div>
                    @endforeach
                </div>

                <div class="mt-6">
                    {{ $events->links() }}
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
