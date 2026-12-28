@php
    $problem = $periods[$selected]['problem'];
    // The problem of the chosen period is shown below, and follows the choice.
    $otherErrors = array_diff($errors->get('years'), [$problem]);
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Produženje domena {{ $domain->fullName() }}
            </h2>
            <x-domain-status :domain="$domain" />
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <form
                method="POST"
                action="{{ route('domains.renew.store', $domain) }}"
                class="p-4 sm:p-8 bg-white shadow sm:rounded-lg"
                autocomplete="off"
                x-data="{ years: @js((string) $selected), periods: @js($periods), submitting: false }"
                x-on:submit="submitting = true"
                x-on:pageshow.window="submitting = false"
            >
                @csrf

                <div class="space-y-6">
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
                        <div>
                            <p class="text-sm font-medium text-gray-700">Trenutni istek</p>
                            <p class="mt-3 text-gray-900">{{ $domain->expires_at->format('d.m.Y.') }}</p>
                        </div>

                        <div>
                            <x-input-label for="years" value="Period produženja" />
                            <select id="years" name="years" x-model="years" aria-describedby="years_problem" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @foreach ($periods as $years => $period)
                                    <option value="{{ $years }}" @selected($years === $selected)>{{ $period['label'] }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$otherErrors" class="mt-2" />
                        </div>

                        <div>
                            <p class="text-sm font-medium text-gray-700">Novi istek</p>
                            <p id="new_expiry" class="mt-3 font-semibold text-gray-900" aria-live="polite" x-text="periods[years].expiry">{{ $periods[$selected]['expiry'] }}</p>
                        </div>
                    </div>

                    <p id="years_problem" class="text-sm text-red-600" role="alert" x-show="periods[years].problem" x-text="periods[years].problem" @style(['display: none' => $problem === null])>{{ $problem }}</p>

                    <p class="text-sm text-gray-500">Novi istek se računa od trenutnog isteka domena.</p>

                    <div class="border-t border-gray-200 pt-6">
                        <h3 class="text-lg font-medium text-gray-900">Platilac</h3>
                        <p class="mt-1 text-sm text-gray-500">Trenutni finansijski kontakt ovog domena.</p>
                        <x-payer class="mt-4" :contact="$domain->payer()" />
                    </div>

                    <div class="flex flex-wrap items-center gap-4">
                        <x-primary-button x-bind:disabled="submitting || periods[years].problem !== null">Podnesi zahtev</x-primary-button>
                        <a href="{{ route('domains.show', $domain) }}" class="text-sm text-gray-600 underline hover:text-gray-900">Odustani</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
