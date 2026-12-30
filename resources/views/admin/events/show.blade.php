@use('App\Models\Event')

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

            @php
                $statusColors = [
                    'pending' => 'bg-yellow-100 text-yellow-800',
                    'approved' => 'bg-green-100 text-green-800',
                    'rejected' => 'bg-red-100 text-red-800',
                    'closed' => 'bg-gray-200 text-gray-800',
                ];
            @endphp

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    <h3 class="text-lg font-semibold mb-4">{{ $event->title }}</h3>

                    <dl class="space-y-3 text-sm">
                        <div>
                            <dt class="font-semibold text-gray-700">Description</dt>
                            <dd>{{ $event->description ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-gray-700">Organizer name</dt>
                            <dd>{{ $event->organizer?->name ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-gray-700">Organizer email</dt>
                            <dd>{{ $event->organizer?->email ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-gray-700">Date and time</dt>
                            <dd>{{ $event->event_date->format('d M Y, H:i') }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-gray-700">Venue</dt>
                            <dd>{{ $event->venue ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-gray-700">Capacity</dt>
                            <dd>{{ $event->capacity }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-gray-700">Status</dt>
                            <dd>
                                <span class="px-2 py-1 rounded text-xs font-semibold {{ $statusColors[$event->status] ?? 'bg-gray-200 text-gray-800' }}">
                                    {{ ucfirst($event->status) }}
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-gray-700">Number of registrations</dt>
                            <dd>{{ $event->registrations_count }}</dd>
                        </div>
                    </dl>

                    {{-- Approve and Reject: only for pending events (the controller checks this again) --}}
                    @if ($event->status === Event::STATUS_PENDING)
                        <div class="mt-6 flex items-center gap-4">
                            <form method="POST" action="{{ route('admin.events.approve', $event) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-500">
                                    Approve
                                </button>
                            </form>

                            <form method="POST" action="{{ route('admin.events.reject', $event) }}"
                                  onsubmit="return confirm('Are you sure you want to reject this event?');">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-500">
                                    Reject
                                </button>
                            </form>
                        </div>
                    @endif

                    <div class="mt-6">
                        <a href="{{ route('admin.events.index') }}"
                           class="underline text-sm text-gray-600 hover:text-gray-900">Back to list</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
