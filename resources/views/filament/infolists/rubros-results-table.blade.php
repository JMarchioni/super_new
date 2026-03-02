<div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-gray-50 dark:bg-gray-800">
                <th class="px-4 py-2 text-left font-semibold text-gray-700 dark:text-gray-300">Rubro</th>
                <th class="px-4 py-2 text-right font-semibold text-gray-700 dark:text-gray-300">Población (N)</th>
                <th class="px-4 py-2 text-right font-semibold text-gray-700 dark:text-gray-300">C1 Muestra Aleatoria (n)</th>
                <th class="px-4 py-2 text-right font-semibold text-gray-700 dark:text-gray-300">C2 Extremos de la Muestra</th>
                <th class="px-4 py-2 text-right font-semibold text-gray-700 dark:text-gray-300">Total Muestra</th>
            </tr>
        </thead>
        <tbody>
            @php
                $totalPoblacion = 0;
                $totalAleatorio = 0;
                $totalExtremos = 0;
                $totalMuestra = 0;
            @endphp
            @foreach ($getRecord()->rubros()->with('rubro')->orderBy('rubro_id')->get() as $rubroResult)
                @php
                    $totalPoblacion += $rubroResult->population_size;
                    $totalAleatorio += $rubroResult->sample_size;
                    $totalExtremos += $rubroResult->extreme_count;
                    $totalMuestra += $rubroResult->total_sample;
                @endphp
                <tr class="border-t border-gray-200 dark:border-gray-700">
                    <td class="px-4 py-2 font-medium text-gray-900 dark:text-gray-100">{{ $rubroResult->rubro->name }}</td>
                    <td class="px-4 py-2 text-right font-mono">{{ number_format($rubroResult->population_size, 0, ',', '.') }}</td>
                    <td class="px-4 py-2 text-right font-mono">{{ number_format($rubroResult->sample_size, 0, ',', '.') }}</td>
                    <td class="px-4 py-2 text-right font-mono">
                        @if ($rubroResult->extreme_count > 0)
                            <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800 dark:bg-amber-800 dark:text-amber-100">
                                {{ $rubroResult->extreme_count }}
                            </span>
                        @else
                            0
                        @endif
                    </td>
                    <td class="px-4 py-2 text-right font-mono font-bold text-primary-600 dark:text-primary-400">{{ number_format($rubroResult->total_sample, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="border-t-2 border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800 font-bold">
                <td class="px-4 py-2">TOTAL</td>
                <td class="px-4 py-2 text-right font-mono">{{ number_format($totalPoblacion, 0, ',', '.') }}</td>
                <td class="px-4 py-2 text-right font-mono">{{ number_format($totalAleatorio, 0, ',', '.') }}</td>
                <td class="px-4 py-2 text-right font-mono">{{ number_format($totalExtremos, 0, ',', '.') }}</td>
                <td class="px-4 py-2 text-right font-mono text-primary-600 dark:text-primary-400">{{ number_format($totalMuestra, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>
</div>
