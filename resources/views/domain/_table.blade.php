{{-- Needs $domains and $emptyMessage; the operator's page also sets $forOperator. --}}
@php
    $forOperator ??= false;
@endphp

<div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 text-left text-gray-500">
                <tr>
                    <th scope="col" class="px-6 py-3 font-medium">Domen</th>
                    @if ($forOperator)
                        <th scope="col" class="px-6 py-3 font-medium">Naručilac</th>
                    @endif
                    <th scope="col" class="px-6 py-3 font-medium">Status</th>
                    <th scope="col" class="px-6 py-3 font-medium">Registrovan</th>
                    <th scope="col" class="px-6 py-3 font-medium">Ističe</th>
                    <th scope="col" class="px-6 py-3 font-medium">DNS aktivan</th>
                    <th scope="col" class="px-6 py-3 font-medium text-right">Akcije</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 text-gray-900">
                @forelse ($domains as $domain)
                    <tr>
                        <td class="px-6 py-4 font-medium">{{ $domain->fullName() }}</td>
                        @if ($forOperator)
                            <td class="px-6 py-4">{{ $domain->customer->name }}</td>
                        @endif
                        <td class="px-6 py-4"><x-domain-status :domain="$domain" /></td>
                        <td class="px-6 py-4 whitespace-nowrap">{{ $domain->registered_at->format('d.m.Y.') }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">{{ $domain->expires_at->format('d.m.Y.') }}</td>
                        <td class="px-6 py-4">{{ $domain->dns_active ? 'Da' : 'Ne' }}</td>
                        <td class="px-6 py-4 text-right">
                            <a href="{{ route($forOperator ? 'review-domains.show' : 'domains.show', $domain) }}" class="text-indigo-600 hover:text-indigo-900" aria-label="Prikaži domen {{ $domain->fullName() }}">Prikaži</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $forOperator ? 7 : 6 }}" class="px-6 py-8 text-center text-gray-500">{{ $emptyMessage }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4 px-4 sm:px-0">
    {{ $domains->links('pagination.default') }}
</div>
