<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Attendance Report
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
                $tabs = [
                    'all' => 'All',
                    'registered' => 'Registered',
                    'checked_in' => 'Checked in',
                    'cancelled' => 'Cancelled',
                ];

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

            {{-- Event information --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6 text-gray-900">
                    <h3 class="text-lg font-semibold mb-2">{{ $event->title }}</h3>
                    <div class="text-sm space-y-1">
                        <div><span class="font-semibold">Date and Time:</span> {{ $event->event_date->format('d M Y, H:i') }}</div>
                        <div><span class="font-semibold">Venue:</span> {{ $event->venue ?? '-' }}</div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center gap-4">
                        <a href="{{ route('organizer.events.report.export', $event) }}"
                           class="px-4 py-2 bg-gray-800 text-white rounded-md text-sm font-semibold hover:bg-gray-700">
                            Download CSV
                        </a>
                        <a href="{{ route('organizer.events.checkin.show', $event) }}"
                           class="text-indigo-600 hover:text-indigo-900 underline text-sm">Go to check-in</a>
                        <a href="{{ route('organizer.events.index') }}"
                           class="text-indigo-600 hover:text-indigo-900 underline text-sm">Back to my events</a>
                    </div>
                </div>
            </div>

            {{-- Summary cards --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6 text-center">
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <div class="text-3xl font-bold text-gray-900">{{ $event->capacity }}</div>
                    <div class="text-sm text-gray-600">Capacity</div>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <div class="text-3xl font-bold text-gray-900">{{ $active }}</div>
                    <div class="text-sm text-gray-600">Active registrations</div>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <div class="text-3xl font-bold text-blue-800">{{ $checkedIn }}</div>
                    <div class="text-sm text-gray-600">Checked in</div>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <div class="text-3xl font-bold text-green-800">{{ $registered }}</div>
                    <div class="text-sm text-gray-600">Registered, not checked in</div>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <div class="text-3xl font-bold text-gray-700">{{ $cancelled }}</div>
                    <div class="text-sm text-gray-600">Cancelled</div>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <div class="text-3xl font-bold text-gray-900">{{ $seatsFree }}</div>
                    <div class="text-sm text-gray-600">Seats still free</div>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-4 col-span-2">
                    <div class="text-3xl font-bold text-indigo-800">{{ number_format($attendanceRate, 1) }}%</div>
                    <div class="text-sm text-gray-600">Attendance rate (checked in / active)</div>
                </div>
            </div>

            {{-- Status filter tabs --}}
            <div class="mb-4 flex flex-wrap gap-2">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('organizer.events.report.show', [$event, 'status' => $key]) }}"
                       class="px-4 py-2 rounded-md text-sm font-semibold {{ $status === $key ? 'bg-gray-800 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-100' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            {{-- Registrations table --}}
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    @if ($registrations->isEmpty())
                        <p>No registrations found for this filter.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead>
                                    <tr class="text-left font-semibold text-gray-700">
                                        <th class="px-3 py-2">No.</th>
                                        <th class="px-3 py-2">Student name</th>
                                        <th class="px-3 py-2">Student email</th>
                                        <th class="px-3 py-2">Status</th>
                                        <th class="px-3 py-2">Registered at</th>
                                        <th class="px-3 py-2">Checked in at</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @foreach ($registrations as $registration)
                                        <tr>
                                            <td class="px-3 py-2">{{ $registrations->firstItem() + $loop->index }}</td>
                                            <td class="px-3 py-2">{{ $registration->user?->name ?? '-' }}</td>
                                            <td class="px-3 py-2">{{ $registration->user?->email ?? '-' }}</td>
                                            <td class="px-3 py-2">
                                                <span class="px-2 py-1 rounded text-xs font-semibold {{ $statusColors[$registration->status] ?? 'bg-gray-200 text-gray-800' }}">
                                                    {{ $statusLabels[$registration->status] ?? ucfirst($registration->status) }}
                                                </span>
                                            </td>
                                            <td class="px-3 py-2">{{ $registration->created_at->format('d M Y, H:i') }}</td>
                                            <td class="px-3 py-2">{{ $registration->checked_in_at?->format('d M Y, H:i') ?? '-' }}</td>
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
