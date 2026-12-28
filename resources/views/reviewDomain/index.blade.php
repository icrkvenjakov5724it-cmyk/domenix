<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Domeni
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <form method="GET" action="{{ route('review-domains.index') }}" class="mb-4 flex flex-wrap items-end gap-4 px-4 sm:px-0">
                <div>
                    <x-input-label for="status" value="Status" />
                    <select
                        id="status"
                        name="status"
                        class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option value="">Svi statusi</option>
                        @foreach (\App\Models\Domain::STATUS_LABELS as $value => $label)
                            <option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <x-secondary-button type="submit">Filtriraj</x-secondary-button>
                @if ($selectedStatus)
                    <a href="{{ route('review-domains.index') }}" class="py-2 text-sm text-gray-600 underline hover:text-gray-900">Poništi filter</a>
                @endif
            </form>

            @include('domain._table', ['forOperator' => true, 'emptyMessage' => $selectedStatus ? 'Nema domena sa izabranim statusom.' : 'Nema domena.'])
        </div>
    </div>
</x-app-layout>
