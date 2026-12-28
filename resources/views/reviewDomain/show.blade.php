<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $domain->fullName() }}
            </h2>
            <x-domain-status :domain="$domain" />
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto space-y-6 sm:px-6 lg:px-8">
            <x-flash-messages error-key="domain" />

            @include('domain._details', ['forOperator' => true])

            @if ($domain->status() === 'pending_deletion')
                <section class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                    <h3 class="text-lg font-medium text-gray-900">Radnje</h3>
                    @if ($domain->hasOpenRenewal())
                        <p class="mt-4 text-sm text-gray-600">{{ \App\Services\DomainDeletion::OPEN_RENEWAL }}</p>
                    @else
                        <form method="POST" action="{{ route('review-domains.record-deletion', $domain) }}" class="mt-4" onsubmit="return confirm(@js('Da li sigurno želite da evidentirate brisanje domena „'.$domain->fullName().'“ iz registra?'))">
                            @csrf
                            <x-danger-button>Evidentiraj brisanje</x-danger-button>
                        </form>
                    @endif
                </section>
            @endif

            <a href="{{ route('review-domains.index') }}" class="inline-block px-4 text-sm text-gray-600 underline hover:text-gray-900 sm:px-0">Nazad na listu</a>
        </div>
    </div>
</x-app-layout>
