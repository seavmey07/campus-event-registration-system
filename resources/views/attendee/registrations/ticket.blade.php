<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            My Ticket
        </h2>
    </x-slot>

    {{-- The Breeze layout cannot be edited in this step, so hide its menu and header when printing. --}}
    <style>
        @media print {
            nav, header { display: none !important; }
        }
    </style>

    <div class="py-12">
        <div class="max-w-xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg print:shadow-none">
                <div class="p-6 text-gray-900">

                    <h3 class="text-xl font-semibold mb-4">{{ $event->title }}</h3>

                    <dl class="space-y-2 text-sm">
                        <div>
                            <dt class="font-semibold inline">Date and Time:</dt>
                            <dd class="inline">{{ $event->event_date->format('d M Y, H:i') }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold inline">Venue:</dt>
                            <dd class="inline">{{ $event->venue ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold inline">Student:</dt>
                            <dd class="inline">{{ $studentName }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold inline">Status:</dt>
                            <dd class="inline">
                                @if ($registration->status === 'checked_in')
                                    <span class="px-2 py-1 rounded text-xs font-semibold bg-blue-100 text-blue-800">Checked in</span>
                                @else
                                    <span class="px-2 py-1 rounded text-xs font-semibold bg-green-100 text-green-800">Registered</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="font-semibold inline">Ticket code:</dt>
                            <dd class="inline font-mono text-xs">{{ $registration->ticket_code }}</dd>
                        </div>
                    </dl>

                    @if ($registration->status === 'checked_in')
                        <div class="mt-4 rounded-md bg-blue-100 p-3 text-sm text-blue-800">
                            This ticket has already been used.
                            Checked in at {{ $registration->checked_in_at?->format('d M Y, H:i') ?? '-' }}.
                        </div>
                    @endif

                    {{-- QR code: white background and padding so that it can be scanned and printed. --}}
                    <div class="mt-6 flex justify-center">
                        <img src="{{ $qrCode }}"
                             alt="QR ticket code"
                             width="260" height="260"
                             class="bg-white p-2 border border-gray-200">
                    </div>

                    <p class="mt-3 text-center text-sm">Show this QR code at the entrance.</p>

                    <div class="mt-6 flex items-center justify-between print:hidden">
                        <a href="{{ route('attendee.registrations.index') }}"
                           class="text-indigo-600 hover:text-indigo-900 underline text-sm">Back to my registrations</a>

                        <button type="button" onclick="window.print()"
                                class="px-4 py-2 bg-gray-800 text-white rounded-md text-sm font-semibold hover:bg-gray-700">
                            Print ticket
                        </button>
                    </div>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
