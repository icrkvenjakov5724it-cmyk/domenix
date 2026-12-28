{{-- Needs $domainRequest; notes are for the operator only ($forOperator). --}}
<section class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
    <h3 class="text-lg font-medium text-gray-900">Istorija obrade</h3>
    <div class="mt-4 overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
            <thead>
                <tr class="text-gray-500">
                    <th scope="col" class="py-2 pe-4 font-medium">Datum i vreme</th>
                    <th scope="col" class="px-4 py-2 font-medium">Radnja</th>
                    <th scope="col" class="px-4 py-2 font-medium">Status</th>
                    <th scope="col" class="px-4 py-2 font-medium">Ko</th>
                    @if ($forOperator ?? false)
                        <th scope="col" class="px-4 py-2 font-medium">Napomena</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 text-gray-900">
                @foreach ($domainRequest->processingLogs as $log)
                    <tr>
                        <td class="whitespace-nowrap py-3 pe-4">{{ $log->created_at->format('d.m.Y. H:i') }}</td>
                        <td class="px-4 py-3">
                            {{ $log->actionLabel() }}
                            @foreach ($log->changeGroups() as $group)
                                <div class="mt-2 min-w-48 text-gray-600">
                                    @if ($group['title'])
                                        <p class="font-medium">{{ $group['title'] }}</p>
                                    @endif
                                    <ul class="space-y-1 break-words">
                                        @foreach ($group['lines'] as $line)
                                            <li>{{ $line }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </td>
                        <td class="px-4 py-3">{{ collect([$log->from_status, $log->to_status])->filter()->unique()->map($domainRequest->statusLabel(...))->implode(' → ') ?: '—' }}</td>
                        <td class="px-4 py-3">{{ $log->user->name }}</td>
                        @if ($forOperator ?? false)
                            <td class="min-w-48 whitespace-pre-line break-words px-4 py-3">{{ $log->note ?? '—' }}</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
