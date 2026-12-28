{{-- $contact is from the directory, or a copy of it from a snapshot. --}}
@props(['contact'])

<address {{ $attributes->merge(['class' => 'break-words text-sm not-italic text-gray-500']) }}>
    <span class="block text-base font-medium text-gray-900">{{ $contact->displayName() }}</span>
    @if ($contact->displayName() !== $contact->personName())
        <span class="block">{{ $contact->personName() }}</span>
    @endif
    <span class="block">{{ $contact->street }}, {{ $contact->postal_code }} {{ $contact->city }}, {{ $contact->country }}</span>
    @if ($contact->registration_number)
        <span class="block">Matični ili drugi id. broj: {{ $contact->registration_number }}</span>
    @endif
    <span class="block">{{ $contact->email }}</span>
    <span class="block">{{ $contact->phone }}</span>
</address>
