@php
    $cardClass = 'p-4 sm:p-8 bg-white shadow sm:rounded-lg';
    $canMarkReady = $domainRequest->canTransitionTo('ready');
    $canForward = $domainRequest->canTransitionTo('forwarded');
    $canFetchOutcome = $domainRequest->canTransitionTo('registered') || $domainRequest->canTransitionTo('renewed');
    $canReturn = $domainRequest->canTransitionTo('submitted');
    $canCorrect = $domainRequest->canBeCorrected();
    $canReject = $domainRequest->canTransitionTo('rejected');
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Zahtev #{{ $domainRequest->id }}
            </h2>
            <x-request-status :domain-request="$domainRequest" />
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <x-flash-messages error-key="request" />

            @include('registrationRequest._details', ['forOperator' => true])

            @isset($snapshots['submitted'])
                @include('review._snapshot', [
                    'snapshot' => $snapshots['submitted'],
                    'title' => 'Snimak „podneto“',
                    'description' => 'Podaci kakvi su bili u trenutku podnošenja zahteva.',
                    'roles' => \App\Models\RequestPartyRole::ROLE_LABELS,
                ])
            @endisset

            @isset($snapshots['sent'])
                @include('review._snapshot', [
                    'snapshot' => $snapshots['sent'],
                    'title' => 'Snimak „poslato“',
                    'description' => 'Podaci koji su poslati registru. Finansijski kontakt se ne šalje.',
                    'roles' => \Illuminate\Support\Arr::only(\App\Models\RequestPartyRole::ROLE_LABELS, \App\Services\SnapshotRecorder::SENT_ROLES),
                ])
            @endisset

            @if ($canMarkReady || $canCorrect || $canForward || $canFetchOutcome || $canReturn || $canReject)
                <section class="{{ $cardClass }}">
                    <h3 class="text-lg font-medium text-gray-900">Radnje</h3>

                    @if ($canMarkReady)
                        <form method="POST" action="{{ route('review-requests.mark-ready', $domainRequest) }}" class="mt-4">
                            @csrf
                            <x-primary-button>Spreman za prosleđivanje</x-primary-button>
                        </form>
                    @endif

                    @if ($canCorrect)
                        <a href="{{ route('review-requests.edit', $domainRequest) }}" class="mt-4 inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">Ispravi podatke</a>
                    @endif

                    @if ($canForward)
                        <form method="POST" action="{{ route('review-requests.forward', $domainRequest) }}" class="mt-4">
                            @csrf
                            <x-primary-button>Prosledi registru</x-primary-button>
                        </form>
                    @endif

                    @if ($canFetchOutcome)
                        <form method="POST" action="{{ route('review-requests.fetch-outcome', $domainRequest) }}" class="mt-4">
                            @csrf
                            <x-primary-button>Preuzmi ishod</x-primary-button>
                        </form>
                    @endif

                    @if ($canReturn)
                        <form method="POST" action="{{ route('review-requests.return-to-review', $domainRequest) }}" class="mt-4">
                            @csrf
                            <x-secondary-button type="submit">Vrati na pregled</x-secondary-button>
                        </form>
                    @endif

                    @if ($canReject)
                        <form method="POST" action="{{ route('review-requests.reject', $domainRequest) }}" class="mt-6 max-w-2xl border-t border-gray-200 pt-6">
                            @csrf
                            <x-input-label for="rejection_reason" value="Obrazloženje odbijanja" />
                            <textarea id="rejection_reason" name="rejection_reason" rows="4" required minlength="10" maxlength="1000" aria-describedby="rejection_reason_help" @error('rejection_reason') autofocus aria-invalid="true" @enderror class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('rejection_reason') }}</textarea>
                            <p id="rejection_reason_help" class="mt-1 text-sm text-gray-500">Od 10 do 1000 znakova. Obrazloženje vidi i klijent.</p>
                            <x-input-error :messages="$errors->get('rejection_reason')" class="mt-2" />
                            <x-danger-button class="mt-4">Odbij</x-danger-button>
                        </form>
                    @endif
                </section>
            @endif

            @include('registrationRequest._history', ['forOperator' => true])

            <a href="{{ route('review-requests.index') }}" class="inline-block px-4 text-sm text-gray-600 underline hover:text-gray-900 sm:px-0">Nazad na listu</a>
        </div>
    </div>
</x-app-layout>
