<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Attendee Dashboard
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <p class="px-4 sm:px-0 mb-6 text-gray-900">
                Welcome, {{ Auth::user()->name }}. You are logged in as an attendee.
            </p>

            <div class="px-4 sm:px-0 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <a href="{{ route('attendee.events.index') }}"
                   class="block bg-white rounded-lg shadow-sm p-6 border border-transparent hover:border-indigo-300 hover:shadow-md transition">
                    <h3 class="text-lg font-semibold text-gray-900">Browse events</h3>
                    <p class="mt-1 text-sm text-gray-600">Discover approved campus events and register.</p>
                </a>
                <a href="{{ route('attendee.registrations.index') }}"
                   class="block bg-white rounded-lg shadow-sm p-6 border border-transparent hover:border-indigo-300 hover:shadow-md transition">
                    <h3 class="text-lg font-semibold text-gray-900">My registrations</h3>
                    <p class="mt-1 text-sm text-gray-600">View your registrations and access your QR tickets.</p>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
