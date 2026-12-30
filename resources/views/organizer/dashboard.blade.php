<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Organizer Dashboard
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <p class="px-4 sm:px-0 mb-6 text-gray-900">
                Welcome, {{ Auth::user()->name }}. You are logged in as an organizer.
            </p>

            <div class="px-4 sm:px-0 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <a href="{{ route('organizer.events.index') }}"
                   class="block bg-white rounded-lg shadow-sm p-6 border border-transparent hover:border-indigo-300 hover:shadow-md transition">
                    <h3 class="text-lg font-semibold text-gray-900">My events</h3>
                    <p class="mt-1 text-sm text-gray-600">View and manage the events you organize.</p>
                </a>
                <a href="{{ route('organizer.events.create') }}"
                   class="block bg-white rounded-lg shadow-sm p-6 border border-transparent hover:border-indigo-300 hover:shadow-md transition">
                    <h3 class="text-lg font-semibold text-gray-900">Create event</h3>
                    <p class="mt-1 text-sm text-gray-600">Create and submit a new campus event.</p>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
