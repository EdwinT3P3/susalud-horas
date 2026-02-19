<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Reportes de Horas (Python)') }}
        </h2>
    </x-slot>

    <div class="py-12">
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

            <div x-data="{ tab: 'personal' }">
                <!-- Tabs Navigation -->
                <div class="sm:hidden">
                    <label for="tabs" class="sr-only">Select a tab</label>
                    <select id="tabs" name="tabs" @change="tab = $event.target.value" class="block w-full focus:ring-indigo-500 focus:border-indigo-500 border-gray-300 rounded-md">
                        <option value="personal" :selected="tab === 'personal'">Reporte por Personal</option>
                        <option value="profesion" :selected="tab === 'profesion'">Reporte por Profesión</option>
                        <option value="detallado" :selected="tab === 'detallado'">Reporte Detallado</option>
                    </select>
                </div>
                <div class="hidden sm:block">
                    <div class="border-b border-gray-200">
                        <nav class="-mb-px flex space-x-8" aria-label="Tabs">
                            <button @click="tab = 'personal'" :class="{ 'border-indigo-500 text-indigo-600': tab === 'personal', 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300': tab !== 'personal' }" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                                Reporte por Personal
                            </button>
                            <button @click="tab = 'profesion'" :class="{ 'border-indigo-500 text-indigo-600': tab === 'profesion', 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300': tab !== 'profesion' }" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                                Reporte por Profesión
                            </button>
                            <button @click="tab = 'detallado'" :class="{ 'border-indigo-500 text-indigo-600': tab === 'detallado', 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300': tab !== 'detallado' }" class="whitespace-nowrap py-4 px-1 border-b-2 font-medium text-sm">
                                Reporte Detallado
                            </button>
                        </nav>
                    </div>
                </div>

                <!-- Tab Content -->
                <div class="mt-6">
                                        <div x-show="tab === 'personal'" x-cloak>
                        @include('partials.report-table-paginated', [
                            'title' => 'Reporte por Personal',
                            'header' => $reporte_personal_header,
                            'rows' => $reporte_personal,
                            'downloadUrl' => route('reportes.py.download.personal'),
                            'pageName' => 'page_personal',
                            'perPage' => $perPage
                        ])
                    </div>
                    <div x-show="tab === 'profesion'" x-cloak>
                        @include('partials.report-table-paginated', [
                            'title' => 'Reporte por Profesión',
                            'header' => $reporte_profesion_header,
                            'rows' => $reporte_profesion,
                            'downloadUrl' => route('reportes.py.download.profesion'),
                            'pageName' => 'page_profesion'
                        ])
                    </div>
                    <div x-show="tab === 'detallado'" x-cloak>
                        @include('partials.report-table-paginated', [
                            'title' => 'Reporte Detallado',
                            'header' => $reporte_detallado_header,
                            'rows' => $reporte_detallado,
                            'downloadUrl' => route('reportes.py.download.detallado'),
                            'pageName' => 'page_detallado'
                        ])
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
