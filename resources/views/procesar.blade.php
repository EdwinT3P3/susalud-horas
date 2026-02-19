<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Procesar Archivo Excel') }}
        </h2>
    </x-slot>

    <div class="py-12" x-data="{ showReportsModal: false }">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if (session('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <span class="block sm:inline">{{ session('success') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <span class="block sm:inline">{{ session('error') }}</span>
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">1. Cargar Archivo</h3>
                    @if($fileUploaded)
                        <div class="flex items-center justify-between">
                            <p class="text-gray-600">Hay un archivo cargado. Puede procesarlo o limpiar la carga para subir uno nuevo.</p>
                            <form action="{{ route('procesar.clear') }}" method="POST">
                                @csrf
                                <button type="submit" class="ml-4 inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-500 active:bg-red-700 focus:outline-none focus:border-red-700 focus:ring ring-red-300 disabled:opacity-25 transition ease-in-out duration-150">Limpiar</button>
                            </form>
                        </div>
                    @else
                        <form action="{{ route('procesar.upload') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="flex items-center">
                                <input type="file" name="excel_file" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-violet-50 file:text-violet-700 hover:file:bg-violet-100"/>
                                <button type="submit" class="ml-4 inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 active:bg-gray-900 focus:outline-none focus:border-gray-900 focus:ring ring-gray-300 disabled:opacity-25 transition ease-in-out duration-150">Cargar</button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mt-6">
                <div class="p-6 text-gray-900">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">2. Procesar Datos</h3>
                    <div class="flex flex-wrap gap-4">
                        <form action="{{ route('procesar.clasificarColegios') }}" method="POST">
                            @csrf
                            <button type="submit" @if(!$fileUploaded) disabled @endif class="px-4 py-2 bg-blue-500 text-white rounded-md hover:bg-blue-600 disabled:opacity-50 disabled:cursor-not-allowed">Clasificar Profesiones</button>
                        </form>
                        <form action="{{ route('procesar.separarHorarios') }}" method="POST">
                            @csrf
                            <button type="submit" @if(!$fileUploaded) disabled @endif class="px-4 py-2 bg-green-500 text-white rounded-md hover:bg-green-600 disabled:opacity-50 disabled:cursor-not-allowed">Separar Horarios</button>
                        </form>
                        <form action="{{ route('procesar.separarNombres') }}" method="POST">
                            @csrf
                            <button type="submit" @if(!$fileUploaded) disabled @endif class="px-4 py-2 bg-purple-500 text-white rounded-md hover:bg-purple-600 disabled:opacity-50 disabled:cursor-not-allowed">Separar Nombres</button>
                        </form>
                        <form action="{{ route('procesar.ajustarHorarios') }}" method="POST">
                            @csrf
                            <button type="submit" @if(!$fileUploaded) disabled @endif class="px-4 py-2 bg-orange-500 text-white rounded-md hover:bg-orange-600 disabled:opacity-50 disabled:cursor-not-allowed">Ajustar Horarios</button>
                        </form>
                        <form action="{{ route('procesar.reporteHorasFinal') }}" method="POST">
                            @csrf
                            <button type="submit" @if(!$fileUploaded) disabled @endif class="px-4 py-2 bg-teal-500 text-white rounded-md hover:bg-teal-600 disabled:opacity-50 disabled:cursor-not-allowed">Reporte Horas (Py)</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="flex space-x-4">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mt-6 flex-1">
                    <div class="p-6 text-gray-900">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">3. Descargar Resultado</h3>
                        <a href="{{ route('procesar.download') }}"
                            class="inline-flex items-center px-4 py-2 bg-emerald-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-emerald-600 active:bg-emerald-700 focus:outline-none focus:border-emerald-700 focus:ring ring-emerald-300 disabled:opacity-25 transition ease-in-out duration-150 @if(!$fileUploaded || !Str::contains(session('excel_file_path', ''), 'output')) opacity-50 cursor-not-allowed @endif"
                            @if(!$fileUploaded || !Str::contains(session('excel_file_path', ''), 'output'))
                                onclick="event.preventDefault();"
                            @endif>
                            Descargar Archivo Procesado
                        </a>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mt-6 flex-1">
                    <div class="p-6 text-gray-900">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">4. Reportes</h3>
                        <button @click="showReportsModal = true" class="inline-flex items-center px-4 py-2 bg-cyan-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-cyan-600 active:bg-cyan-700 focus:outline-none focus:border-cyan-700 focus:ring ring-cyan-300 disabled:opacity-25 transition ease-in-out duration-150">
                            Ver Reportes
                        </button>
                    </div>
                </div>
            </div>

            <div x-show="showReportsModal" class="fixed z-10 inset-0 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
                <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                    <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true"></div>
            
                    <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            
                    <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                        <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                            <div class="sm:flex sm:items-start">
                                <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                                    <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                                        Generar Reportes
                                    </h3>
                                    <div class="mt-4 space-y-3">
                                        <p class="text-sm text-gray-600">
                                            Seleccione el reporte que desea descargar en formato Excel.
                                        </p>
                                        <div class="flex flex-col space-y-2">
                                             <a href="{{ route('reportes.por-personal') }}" class="inline-flex items-center justify-center px-4 py-2 bg-blue-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-600 active:bg-blue-700 focus:outline-none focus:border-blue-700 focus:ring ring-blue-300 disabled:opacity-25 transition ease-in-out duration-150">Reporte por Personal</a>
                                             <a href="{{ route('reportes.por-profesion') }}" class="inline-flex items-center justify-center px-4 py-2 bg-green-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-600 active:bg-green-700 focus:outline-none focus:border-green-700 focus:ring ring-green-300 disabled:opacity-25 transition ease-in-out duration-150">Reporte por Profesión</a>
                                             <a href="{{ route('reportes.detallado') }}" class="inline-flex items-center justify-center px-4 py-2 bg-purple-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-purple-600 active:bg-purple-700 focus:outline-none focus:border-purple-700 focus:ring ring-purple-300 disabled:opacity-25 transition ease-in-out duration-150">Reporte Detallado</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                            <button @click="showReportsModal = false" type="button" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                                Cerrar
                            </button>
                        </div>
                    </div>
                </div>
            </div>


            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mt-6">
                <div class="p-6 text-gray-900">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-medium text-gray-900">Vista Previa del Archivo (@if($rows->total() > 0) {{ $rows->total() }} filas en total @else 0 filas @endif)</h3>
                        
                        @if($rows->hasPages())
                        <div class="flex items-center space-x-2 text-sm">
                            <span class="text-gray-600">Mostrar por página:</span>
                            <a href="{{ route('procesar', array_merge(request()->query(), ['perPage' => 10])) }}" class="px-2 py-1 rounded {{ (request()->input('perPage', 10) == 10) ? 'bg-blue-500 text-white' : 'bg-gray-200' }}">10</a>
                            <a href="{{ route('procesar', array_merge(request()->query(), ['perPage' => 25])) }}" class="px-2 py-1 rounded {{ request()->input('perPage') == 25 ? 'bg-blue-500 text-white' : 'bg-gray-200' }}">25</a>
                            <a href="{{ route('procesar', array_merge(request()->query(), ['perPage' => 50])) }}" class="px-2 py-1 rounded {{ request()->input('perPage') == 50 ? 'bg-blue-500 text-white' : 'bg-gray-200' }}">50</a>
                            <a href="{{ route('procesar', array_merge(request()->query(), ['perPage' => 100])) }}" class="px-2 py-1 rounded {{ request()->input('perPage') == 100 ? 'bg-blue-500 text-white' : 'bg-gray-200' }}">100</a>
                        </div>
                        @endif
                    </div>

                    <div id="excel-data" class="mt-4 overflow-x-auto">
                        @if($rows->count() > 0)
                            <form action="{{ route('procesar.updateHeaders') }}" method="POST">
                                @csrf
                                <div class="flex justify-end mb-4">
                                    <button type="submit" class="px-4 py-2 bg-indigo-500 text-white rounded-md hover:bg-indigo-600">Actualizar Cabeceras</button>
                                </div>
                                <div class="overflow-x-auto border border-gray-200 rounded-lg">
                                    <table class="min-w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                @foreach($header as $index => $col)
                                                    <th scope="col" class="px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                        <input type="text" name="headers[]" value="{{ $col }}" class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 text-xs">
                                                    </th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white divide-y divide-gray-200">
                                            @foreach($rows as $row)
                                                <tr>
                                                    @foreach($row as $cell)
                                                        <td class="px-4 py-2 whitespace-nowrap text-sm text-gray-500">
                                                            {{ $cell }}
                                                        </td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </form>

                            @if($rows->hasPages())
                            <div class="mt-4">
                                {{ $rows->appends(request()->query())->links() }}
                            </div>
                            @endif

                        @else
                            <p class="text-gray-500">Cargue un archivo para ver los datos.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>