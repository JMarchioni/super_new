<div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-gray-50 dark:bg-gray-800">
                <th class="px-4 py-2 text-left font-semibold text-gray-700 dark:text-gray-300">Símbolo</th>
                <th class="px-4 py-2 text-left font-semibold text-gray-700 dark:text-gray-300">Nombre</th>
                <th class="px-4 py-2 text-right font-semibold text-gray-700 dark:text-gray-300">Valor</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($getRecord()->variables as $variable)
                <tr class="border-t border-gray-200 dark:border-gray-700">
                    <td class="px-4 py-2 font-mono font-bold text-primary-600 dark:text-primary-400">{{ $variable->symbol }}</td>
                    <td class="px-4 py-2 text-gray-600 dark:text-gray-400">{{ $variable->name }}</td>
                    <td class="px-4 py-2 text-right font-mono">{{ $variable->value }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
