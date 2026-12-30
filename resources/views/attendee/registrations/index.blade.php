<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            My Registrations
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

            @php
                $statusColors = [
                    'registered' => 'bg-green-100 text-green-800',
                    'checked_in' => 'bg-blue-100 text-blue-800',
                    'cancelled' => 'bg-gray-200 text-gray-800',
                ];
                $statusLabels = [
                    'registered' => 'Registered',
                    'checked_in' => 'Checked in',
                    'cancelled' => 'Cancelled',
                ];
            @endphp

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    @if ($registrations->isEmpty())
                        <p>You have no registrations yet.
                            <a href="{{ route('attendee.events.index') }}"
                               class="text-indigo-600 hover:text-indigo-900 underline">Browse events</a>
                        </p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead>
                                    <tr class="text-left font-semibold text-gray-700">
                                        <th class="px-3 py-2">Event title</th>
                                        <th class="px-3 py-2">Date and Time</th>
                                        <th class="px-3 py-2">Venue</th>
                                        <th class="px-3 py-2">Status</th>
                                        <th class="px-3 py-2">Ticket code</th>
                                        <th class="px-3 py-2">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @foreach ($registrations as $registration)
                                        <tr>
                                            <td class="px-3 py-2">{{ $registration->event->title }}</td>
                                            <td class="px-3 py-2">{{ $registration->event->event_date->format('d M Y, H:i') }}</td>
                                            <td class="px-3 py-2">{{ $registration->event->venue ?? '-' }}</td>
                                            <td class="px-3 py-2">
                                                <span class="px-2 py-1 rounded text-xs font-semibold {{ $statusColors[$registration->status] ?? 'bg-gray-200 text-gray-800' }}">
                                                    {{ $statusLabels[$registration->status] ?? ucfirst($registration->status) }}
                                                </span>
                                            </td>
                                            <td class="px-3 py-2 font-mono text-xs {{ $registration->status === 'cancelled' ? 'text-gray-400 line-through' : '' }}">
                                                {{ $registration->ticket_code }}
                                            </td>
                                            <td class="px-3 py-2">
                                                @if (in_array($registration->status, ['registered', 'checked_in'], true))
                                                    <div class="flex items-center gap-4">
                                                        <a href="{{ route('attendee.registrations.ticket', $registration) }}"
                                                           class="text-indigo-600 hover:text-indigo-900 underline">View ticket</a>

                                                        @if ($registration->status === 'registered')
                                                            <form method="POST"
                                                                  action="{{ route('attendee.registrations.cancel', $registration) }}"
                                                                  onsubmit="return confirm('Are you sure you want to cancel this registration?');">
                                                                @csrf
                                                                @method('PATCH')
                                                                <button type="submit"
                                                                        class="text-red-600 hover:text-red-800 underline">Cancel</button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-4">
                            {{ $registrations->links() }}
                        </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
