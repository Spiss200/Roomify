@props(['columns' => [], 'rows' => [], 'emptyText' => 'Tidak ada data.'])

@if(empty($rows))
    <p class="text-sm text-slate-600 dark:text-slate-300 italic py-2">{{ $emptyText }}</p>
@else
    <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
        <table class="min-w-full text-left text-xs sm:text-sm border-collapse">
            <thead class="bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-100">
                <tr>
                    @foreach($columns as $col)
                        <th scope="col" class="px-3 py-2.5 font-semibold whitespace-nowrap border-b border-slate-200 dark:border-slate-700">
                            {{ $col }}
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-700 bg-white dark:bg-slate-900">
                @foreach($rows as $row)
                    <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/60">
                        @foreach($row as $cell)
                            <td class="px-3 py-2 text-slate-700 dark:text-slate-200 whitespace-nowrap font-mono text-xs">
                                {{ is_null($cell) ? 'NULL' : (is_scalar($cell) ? $cell : json_encode($cell)) }}
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
