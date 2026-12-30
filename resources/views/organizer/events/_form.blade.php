{{--
    Shared form for create and edit.
    Variables: $event (null when creating), $action (form URL), $method (POST or PUT), $submitLabel (button text).
    'novalidate' turns off the browser's own checks so the server's validation messages always show.
    There is NO organizer_id field and NO status field on purpose.
--}}
<form method="POST" action="{{ $action }}" novalidate class="space-y-6">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div>
        <x-input-label for="title" value="Title" />
        <x-text-input id="title" name="title" type="text" class="mt-1 block w-full"
                      :value="old('title', $event?->title)" />
        <x-input-error :messages="$errors->get('title')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="description" value="Description" />
        <textarea id="description" name="description" rows="4"
                  class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('description', $event?->description) }}</textarea>
        <x-input-error :messages="$errors->get('description')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="venue" value="Venue" />
        <x-text-input id="venue" name="venue" type="text" class="mt-1 block w-full"
                      :value="old('venue', $event?->venue)" />
        <x-input-error :messages="$errors->get('venue')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="event_date" value="Event date and time" />
        <x-text-input id="event_date" name="event_date" type="datetime-local" class="mt-1 block w-full"
                      :value="old('event_date', $event?->event_date?->format('Y-m-d\TH:i'))" />
        <x-input-error :messages="$errors->get('event_date')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="capacity" value="Capacity (number of seats)" />
        <x-text-input id="capacity" name="capacity" type="number" class="mt-1 block w-full"
                      :value="old('capacity', $event?->capacity)" />
        <x-input-error :messages="$errors->get('capacity')" class="mt-2" />
    </div>

    <div class="flex items-center gap-4">
        <x-primary-button>{{ $submitLabel }}</x-primary-button>
        <a href="{{ route('organizer.events.index') }}" class="underline text-sm text-gray-600 hover:text-gray-900">Cancel</a>
    </div>
</form>
