<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Review Events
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
                    'pending' => 'Pending',
                    'approved' => 'Approved',
                    'rejected' => 'Rejected',
                    'closed' => 'Closed',
                    'all' => 'All',
                ];

                $statusColors = [
                    'pending' => 'bg-yellow-100 text-yellow-800',
                    'approved' => 'bg-green-100 text-green-800',
                    'rejected' => 'bg-red-100 text-red-800',
                    'closed' => 'bg-gray-200 text-gray-800',
                ];
            @endphp

            {{-- Status filter tabs --}}
            <div class="mb-4 flex flex-wrap gap-2">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('admin.events.index', ['status' => $key]) }}"
                       class="px-4 py-2 rounded-md text-sm font-semibold {{ $status === $key ? 'bg-gray-800 text-white' : 'bg-white text-gray-700 border border-gray-300 hover:bg-gray-100' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    @if ($events->isEmpty())
                        <p>No events found for this filter.</p>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 text-sm">
                                <thead>
                                    <tr class="text-left font-semibold text-gray-700">
                                        <th class="px-3 py-2">Event title</th>
                                        <th class="px-3 py-2">Organizer</th>
                                        <th class="px-3 py-2">Date and Time</th>
                                        <th class="px-3 py-2">Venue</th>
                                        <th class="px-3 py-2">Capacity</th>
                                        <th class="px-3 py-2">Status</th>
                                        <th class="px-3 py-2">Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @foreach ($events as $event)
                                        <tr>
                                            <td class="px-3 py-2">{{ $event->title }}</td>
                                            <td class="px-3 py-2">{{ $event->organizer?->name ?? '-' }}</td>
                                            <td class="px-3 py-2">{{ $event->event_date->format('d M Y, H:i') }}</td>
                                            <td class="px-3 py-2">{{ $event->venue ?? '-' }}</td>
                                            <td class="px-3 py-2">{{ $event->capacity }}</td>
                                            <td class="px-3 py-2">
                                                <span class="px-2 py-1 rounded text-xs font-semibold {{ $statusColors[$event->status] ?? 'bg-gray-200 text-gray-800' }}">
                                                    {{ ucfirst($event->status) }}
                                                </span>
                                            </td>
                                            <td class="px-3 py-2">
                                                <a href="{{ route('admin.events.show', $event) }}"
                                                   class="text-indigo-600 hover:text-indigo-900 underline">View</a>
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
