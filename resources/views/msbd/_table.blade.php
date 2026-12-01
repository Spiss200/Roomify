@props(['columns' => [], 'rows' => [], 'emptyText' => 'Tidak ada data.', 'caption' => 'Tabel hasil eksekusi MSBD'])

@if(empty($rows))
    <p class="text-sm text-gray-600 dark:text-gray-300 italic py-2">{{ $emptyText }}</p>
@else
    <div tabindex="0"
         role="region"
         aria-label="{{ $caption }}"
         class="overflow-x-auto rounded-2xl border border-gray-200 dark:border-gray-800 focus-visible:outline-2 focus-visible:outline-emerald-600">
        <table class="min-w-full text-left text-xs sm:text-sm border-separate border-spacing-0">
            <caption class="sr-only">{{ $caption }}</caption>
            <thead class="bg-gray-50 dark:bg-gray-800/90 text-navy-900 dark:text-gray-100">
                <tr>
                    @foreach($columns as $col)
                        <th scope="col"
                            class="sticky top-0 z-10 bg-gray-50 dark:bg-gray-800 px-4 py-3 font-semibold text-xs uppercase tracking-wider whitespace-nowrap border-b border-gray-200 dark:border-gray-700">
                            {{ $col }}
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                @foreach($rows as $row)
                    <tr class="hover:bg-emerald-50/40 dark:hover:bg-gray-800/60 transition-colors motion-reduce:transition-none">
                        @foreach($row as $cell)
                            <td class="px-4 py-2.5 text-navy-900 dark:text-gray-200 whitespace-nowrap font-mono text-xs tabular-nums border-b border-gray-100 dark:border-gray-800/70">
                                {{ is_null($cell) ? 'NULL' : (is_scalar($cell) ? $cell : json_encode($cell)) }}
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
