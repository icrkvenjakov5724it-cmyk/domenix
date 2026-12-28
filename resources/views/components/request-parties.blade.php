@props(['parties'])

<div {{ $attributes->merge(['class' => 'overflow-x-auto']) }}>
    <table class="min-w-full divide-y divide-gray-200 text-sm">
        <thead>
            <tr class="text-gray-500">
                <th scope="col" class="py-2 pe-4 text-left font-medium">Kontakt</th>
                @foreach (\App\Models\RequestPartyRole::ROLE_LABELS as $roleLabel)
                    <th scope="col" class="px-2 py-2 text-center font-medium">{{ $roleLabel }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
            @foreach ($parties as $party)
                <tr>
                    <th scope="row" class="py-3 pe-4 text-left font-normal text-gray-500">
                        <span class="block font-medium text-gray-900">{{ $party->displayName() }}</span>
                        @if ($party->displayName() !== $party->personName())
                            <span class="block">{{ $party->personName() }}</span>
                        @endif
                        <span class="block">{{ $party->email }}</span>
                        <span class="block">{{ $party->phone }}</span>
                    </th>
                    @foreach (\App\Models\RequestPartyRole::ROLE_LABELS as $role => $roleLabel)
                        <td class="px-2 py-3 text-center text-indigo-700">
                            @if ($party->requestPartyRoles->contains('role', $role))
                                <span role="img" aria-label="{{ $roleLabel }}">✓</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
