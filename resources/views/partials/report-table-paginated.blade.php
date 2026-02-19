<div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
    <div class="p-6 bg-white border-b border-gray-200">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold">{{ $title }}</h3>
            <a href="{{ $downloadUrl }}" class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 active:bg-green-900 focus:outline-none focus:border-green-900 focus:ring ring-green-300 disabled:opacity-25 transition ease-in-out duration-150">
                Descargar Excel
            </a>
        </div>

        <div class="mb-4 flex items-center">
            <label for="perPage_{{ $pageName }}" class="text-sm text-gray-600 mr-2">Mostrar:</label>
            <select id="perPage_{{ $pageName }}" name="perPage" onchange="window.location.href = this.value;" class="border-gray-300 rounded-md text-sm">
                @php
                    $queryParams = request()->except('perPage', $pageName);
                @endphp
                <option value="{{ Request::fullUrlWithQuery(array_merge($queryParams, ['perPage' => 10, $pageName => 1])) }}" {{ $perPage == 10 ? 'selected' : '' }}>10</option>
                <option value="{{ Request::fullUrlWithQuery(array_merge($queryParams, ['perPage' => 25, $pageName => 1])) }}" {{ $perPage == 25 ? 'selected' : '' }}>25</option>
                <option value="{{ Request::fullUrlWithQuery(array_merge($queryParams, ['perPage' => 50, $pageName => 1])) }}" {{ $perPage == 50 ? 'selected' : '' }}>50</option>
                <option value="{{ Request::fullUrlWithQuery(array_merge($queryParams, ['perPage' => $rows->total(), $pageName => 1])) }}" {{ $perPage == $rows->total() ? 'selected' : '' }}>Todos</option>
            </select>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        @foreach ($header as $col)
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                {{ $col }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse ($rows as $row)
                        <tr>
                            @foreach ($row as $cell)
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $cell }}
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($header) }}" class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 text-center">
                                No hay datos para mostrar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $rows->appends(request()->query())->links() }}
        </div>
    </div>
</div>