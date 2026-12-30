@use('App\Models\Event')

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                My Events
            </h2>
            <a href="{{ route('organizer.events.create') }}"
               class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                Create Event
            </a>
        </div>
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

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    @if ($events->isEmpty())
                        <p>You have no events yet. Click "Create Event" to add your first event.</p>
                    @else
                        @php
                            $statusColors = [
                                'pending' => 'bg-yellow-100 text-yellow-800',
                                'approved' => 'bg-green-100 text-green-800',
                                'rejected' => 'bg-red-100 text-red-800',
                                'closed' => 'bg-gray-200 text-gray-800',
                            ];
                        @endphp

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead>
                                    <tr class="text-left font-semibold text-gray-700">
                                        <th class="px-3 py-2">Title</th>
                                        <th class="px-3 py-2">Date and Time</th>
                                        <th class="px-3 py-2">Venue</th>
                                        <th class="px-3 py-2">Capacity</th>
                                        <th class="px-3 py-2">Status</th>
                                        <th class="px-3 py-2">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @foreach ($events as $event)
                                        <tr>
                                            <td class="px-3 py-2">{{ $event->title }}</td>
                                            <td class="px-3 py-2">{{ $event->event_date->format('d M Y, H:i') }}</td>
                                            <td class="px-3 py-2">{{ $event->venue ?? '-' }}</td>
                                            <td class="px-3 py-2">{{ $event->capacity }}</td>
                                            <td class="px-3 py-2">
                                                <span class="px-2 py-1 rounded text-xs font-semibold {{ $statusColors[$event->status] ?? 'bg-gray-200 text-gray-800' }}">
                                                    {{ ucfirst($event->status) }}
                                                </span>
                                            </td>
                                            <td class="px-3 py-2">
                                                <div class="flex items-center gap-3">

                                                    {{-- Edit: pending and rejected events only --}}
                                                    @if (in_array($event->status, [Event::STATUS_PENDING, Event::STATUS_REJECTED], true))
                                                        <a href="{{ route('organizer.events.edit', $event) }}"
                                                           class="text-indigo-600 hover:text-indigo-900 underline">Edit</a>
                                                    @endif

                                                    {{-- Check-in: approved and closed events only --}}
                                                    @if (in_array($event->status, [Event::STATUS_APPROVED, Event::STATUS_CLOSED], true))
                                                        <a href="{{ route('organizer.events.checkin.show', $event) }}"
                                                           class="text-indigo-600 hover:text-indigo-900 underline">Check-in</a>
                                                    @endif

                                                    {{-- Report: approved and closed events only --}}
                                                    @if (in_array($event->status, [Event::STATUS_APPROVED, Event::STATUS_CLOSED], true))
                                                        <a href="{{ route('organizer.events.report.show', $event) }}"
                                                           class="text-indigo-600 hover:text-indigo-900 underline">Report</a>
                                                    @endif

                                                    {{-- Delete: only when nobody has registered --}}
                                                    @if ($event->registrations_count === 0)
                                                        <form method="POST"
                                                              action="{{ route('organizer.events.destroy', $event) }}"
                                                              onsubmit="return confirm('Delete this event? This cannot be undone.');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="text-red-600 hover:text-red-900 underline">Delete</button>
                                                        </form>
                                                    @endif

                                                    {{-- Close: approved events only --}}
                                                    @if ($event->status === Event::STATUS_APPROVED)
                                                        <form method="POST"
                                                              action="{{ route('organizer.events.close', $event) }}"
                                                              onsubmit="return confirm('Close this event? Students will not be able to register after it is closed.');">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit" class="text-gray-700 hover:text-gray-900 underline">Close</button>
                                                        </form>
                                                    @endif

                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4">
                            {{ $events->links() }}
                        </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
