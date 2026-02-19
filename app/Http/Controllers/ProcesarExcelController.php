<?php

namespace App\Http\Controllers;

use App\Exports\CollectionExport;
use App\Services\HorarioService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Collection;

class ProcesarExcelController extends Controller
{
    public function index(Request $request)
    {
        $fileUploaded = session()->has('excel_file_path');
        $header = [];
        $sessionRows = [];

        if (session()->has('processed_data')) {
            $data = session('processed_data');
            $header = $data['header'];
            $sessionRows = $data['rows'];
        } elseif (session()->has('excel_header')) {
            $header = session('excel_header');
            $sessionRows = session('excel_rows', []);
        }

        // Ensure $allRows is a plain array for pagination
        if ($sessionRows instanceof \Illuminate\Support\Collection) {
            $allRows = $sessionRows->values()->all();
        } else {
            $allRows = $sessionRows;
        }

        // Pagination logic
        $perPage = $request->input('perPage', 10);
        if ($perPage === 'all') {
            $perPage = count($allRows) > 0 ? count($allRows) : 10;
        }
        $perPage = max(1, (int)$perPage);

        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $currentPageItems = array_slice($allRows, ($currentPage - 1) * $perPage, $perPage);

        // Create a paginator instance
        $rows = new LengthAwarePaginator($currentPageItems, count($allRows), $perPage, $currentPage, [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
        ]);

        // Append all existing query parameters to the pagination links
        $rows->appends($request->query());

        return view('procesar', [
            'header' => $header,
            'rows' => $rows,
            'fileUploaded' => $fileUploaded
        ]);
    }

    public function updateHeaders(Request $request)
    {
        $validated = $request->validate([
            'headers' => 'required|array',
        ]);
        $newHeaders = $validated['headers'];

        // Update the main header session
        session()->put('excel_header', $newHeaders);

        // If processed_data exists, update its header as well
        if (session()->has('processed_data')) {
            $data = session('processed_data');
            $data['header'] = $newHeaders;
            session()->put('processed_data', $data);
        }

        return redirect()->route('procesar')->with('success', 'Cabeceras actualizadas con éxito.');
    }

    public function upload(Request $request)
    {
        $request->validate([
            'excel_file' => 'required|mimes:xlsx,xls',
        ]);

        $file = $request->file('excel_file');
        $path = $file->store('private/uploads');
        $data = Excel::toCollection(collect(), Storage::path($path));

        if ($data->isNotEmpty() && $data->first()->isNotEmpty()) {
            $sheet = $data->first();
            $header = $sheet->first()->toArray();
            // Ensure rows are stored as a plain array
            $rows = $sheet->slice(1)->map(function ($row) {
                return $row->toArray();
            })->values()->all();

            $request->session()->put('excel_file_path', $path);
            $request->session()->put('excel_header', $header);
            $request->session()->put('excel_rows', $rows);
        }

        return redirect()->route('procesar')->with('success', 'Archivo cargado y procesado con éxito.');
    }

    private function strip_accents($s)
    {
        if (!is_string($s)) return $s;
        $s = \Normalizer::normalize($s, \Normalizer::FORM_D);
        $s = preg_replace('/[\p{M}]/u', '', $s);
        return $s;
    }

    private function normalizar($texto)
    {
        if (is_null($texto) || $texto === '') {
            return "";
        }
        $s = (string) $texto;
        $s = $this->strip_accents($s);
        $s = strtoupper($s);
        $s = preg_replace('/[^A-ZÑ ]/', ' ', $s);
        $s = preg_replace('/\s+/', ' ', $s);
        return trim($s);
    }

    private function clasificar($texto)
    {
        $t = $this->normalizar($texto);
        if (!$t) {
            return ["NO_ENCONTRADO", "VACIO"];
        }

        if (str_contains($t, "MEDICO VETERINARIO") || str_contains($t, "VETERINARIO")) return ["CMVP", "MEDICO VETERINARIO"];
        if (str_contains($t, "TECNOLOGO") && str_contains($t, "MEDICO")) return ["CTMP", "TECNOLOGO MEDICO"];
        if (preg_match("/\bMEDICO\b/", $t) && !preg_match("/\bTECNIC|\bTEC|\bTECNOLOG/", $t)) return ["CMP", "MEDICO"];
        if (preg_match("/\bENFERMER/", $t) && !preg_match("/\bTECNIC|\bTEC\b/", $t)) return ["CEP", "ENFERMERO/A"];
        if (preg_match("/\bPSICOLOG/", $t) && !preg_match("/\bTECNIC|\bTEC\b/", $t)) return ["CPSP", "PSICOLOGO/A"];
        if (preg_match("/\bODONTOLOG|\bODONTO\b|\bDENTIST/", $t)) return ["COP", "ODONTOLOGO"];
        if (str_contains($t, "NUTRICIONISTA") && !str_contains($t, "TECNIC")) return ["CNP", "NUTRICIONISTA"];
        if (preg_match("/\bBIOLOG/", $t)) return ["CBP", "BIOLOGO"];
        if ((preg_match("/\bINGENIERO\b/", $t) || preg_match("/\bING\b/", $t)) && str_contains($t, "SANITAR")) return ["CIP", "INGENIERO SANITARIO"];
        if (preg_match("/\bOBSTETR/", $t)) return ["COPOBS", "OBSTETRA"];
        if (str_contains($t, "QUIMICO") && str_contains($t, "FARMACEUT")) return ["CQFP", "QUIMICO FARMACEUTICO"];
        if (str_contains($t, "QUIMICO") && !str_contains($t, "FARMACEUT")) return ["CQP", "QUIMICO"];
        if (str_contains($t, "AUXILIAR") && str_contains($t, "ASISTENCIAL")) return ["AA", "AUXILIAR ASISTENCIAL"];
        if (str_contains($t, "TRABAJADOR") && str_contains($t, "SOCIAL")) return ["CTSP", "TRABAJADOR SOCIAL"];

        if (preg_match("/\bTECNIC|\bTEC\b|\bTECNICO\b/", $t)) {
            if (str_contains($t, "ENFERMERIA")) return ["TE", "TECNICO EN ENFERMERIA"];
            if (str_contains($t, "FARMACIA")) return ["TF", "TECNICO EN FARMACIA"];
            if (str_contains($t, "NUTRICION")) return ["TNyD", "TECNICO EN NUTRICION Y DIETETICA"];
            if (str_contains($t, "RADIO") || str_contains($t, "RADIOLOG")) return ["TRADIO", "TECNICO EN RADIOLOGIA"];
            if (str_contains($t, "LABORATORIO") && str_contains($t, "AMBIENTAL")) return ["TLA", "TECNICO EN LABORATORIO AMBIENTAL"];
            if (str_contains($t, "LABORATORIO") && (str_contains($t, "CLINICO") || str_contains($t, "ANATOM"))) return ["TLYAP", "TECNICO EN LABORATORIO CLINICO Y ANATOMIA"];
            if (str_contains($t, "LABORATORIO")) return ["TL", "TECNICO EN LABORATORIO"];
            if (str_contains($t, "OPTOMETR")) return ["TOPT", "TECNICO EN OPTOMETRIA"];
            if (str_contains($t, "FISIOTERAP")) return ["TFR", "TECNICO EN FISIOTERAPIA Y REHABILITACION"];
            if (str_contains($t, "REHABILIT")) return ["TREHA", "TECNICO EN REHABILITACION"];
            if (str_contains($t, "PROTESIS") && str_contains($t, "DENTAL")) return ["TPD", "TECNICO EN PROTESIS DENTAL"];
            if (str_contains($t, "DENTAL")) return ["TD", "TECNICO DENTAL"];
            if (str_contains($t, "COSMIATR")) return ["TC", "TECNICO EN COSMIATRIA"];
            if (str_contains($t, "SALUD PUBLICA")) return ["TSP", "TECNICO EN SALUD PUBLICA"];
            if (str_contains($t, "SEGURIDAD") && str_contains($t, "OCUPAC")) return ["TSSO", "TECNICO EN SALUD Y SEGURIDAD OCUPACIONAL"];
            if (str_contains($t, "SANEAMIENTO")) return ["TSAMB", "TECNICO EN SANEAMIENTO AMBIENTAL"];
            if (str_contains($t, "SERVICIO") && str_contains($t, "SOCIAL")) return ["TSS", "TECNICO EN SERVICIO SOCIAL"];
            if (str_contains($t, "TECNOLOGIA") && str_contains($t, "RURAL")) return ["TSRU", "TECNICO EN TECNOLOGIA SANITARIA RURAL"];
            if (str_contains($t, "ESPECIALIZADO")) return ["CTEP", "TECNICO ESPECIALIZADO"];
            if (str_contains($t, "SANITARIO") && str_contains($t, "AMBIENTAL")) return ["TSA", "TECNICO SANITARIO AMBIENTAL"];
            return ["NO_ENCONTRADO_TEC", "TECNICO SIN ESPECIALIDAD"];
        }

        if (str_contains($t, "TECNOLOGO")) return ["CTMP", "TECNOLOGO (fallback a CTMP)"];

        return ["NO_ENCONTRADO", ""];
    }

    public function clasificarColegios(Request $request)
    {
        $inputPath = $request->session()->get('excel_file_path');
        if (!$inputPath) {
            return back()->with('error', 'No hay archivo cargado para procesar.');
        }

        $fullInputPath = Storage::path($inputPath);
        $collection = Excel::toCollection(null, $fullInputPath)[0];

        $header = $collection->first()->toArray();
        $profColIndex = -1;
        foreach ($header as $index => $colName) {
            if (preg_match('/PROFESI|PROFESION|PROFESIONAL/i', $colName)) {
                $profColIndex = $index;
                break;
            }
        }

        if ($profColIndex === -1) {
            return back()->with('error', "No se encontró una columna 'PROFESION'. Asegúrate que exista en el Excel.");
        }

        $newRows = [];
        $dataRows = $collection->slice(1);

        foreach ($dataRows as $row) {
            $rowData = $row->toArray();
            $profesion = $rowData[$profColIndex] ?? null;
            list($codigo, $match) = $this->clasificar($profesion);
            $rowData[] = $codigo;
            $rowData[] = $match;
            $newRows[] = $rowData;
        }

        $newHeader = $header;
        $newHeader[] = 'Coleg';
        $newHeader[] = 'Coleg_Match';

        // Update session data for display
        $request->session()->put('excel_header', $newHeader);
        $request->session()->put('excel_rows', $newRows);

        // Store the new file
        $outputPath = 'private/uploads/output_clasificado.xlsx';
        $exportData = new Collection([$newHeader, ...$newRows]);
        Excel::store(new CollectionExport($exportData), $outputPath, 'local');

        // Update session with the path of the new file
        $request->session()->put('excel_file_path', $outputPath);

        return redirect()->route('procesar')->with('success', 'Se clasificaron los colegios con éxito (usando PHP).');
    }

    private function corregirFormatoHorario($valor)
    {
        if (is_null($valor) || $valor === '' || trim(strval($valor)) === '') {
            return '';
        }

        // Handle Excel's numeric/decimal time format
        if (is_numeric($valor) && $valor > 0 && floor($valor) !== $valor) {
            // It's a decimal, likely an Excel time.
            // Convert Excel time (fraction of a day) to seconds
            $seconds = $valor * 86400; // 24 * 60 * 60
            
            // Handle potential floating point inaccuracies
            $hours = floor($seconds / 3600);
            $minutes = round(($seconds / 60) % 60);

            if ($minutes == 60) {
                $hours++;
                $minutes = 0;
            }

            return sprintf('%02d:%02d', $hours, $minutes);
        }

        return str_replace('--', '-', trim(strval($valor)));
    }

    public function separarHorarios(Request $request)
    {
        $inputPath = $request->session()->get('excel_file_path');
        if (!$inputPath) {
            return back()->with('error', 'No hay archivo cargado para procesar.');
        }

        $fullInputPath = Storage::path($inputPath);
        $collection = Excel::toCollection(null, $fullInputPath)[0];

        $header = $collection->first()->toArray();
        $rows = $collection->slice(1)->map(fn($row) => $row->toArray());

        // Lógica principal de procesamiento de horarios
        $dayColumns = [];
        $dayColumnIndices = [];
        foreach ($header as $index => $colName) {
            // Identificar columnas de día como D01, 01, 1, 31 etc.
            if (preg_match('/^(D?0?[1-9]|D?[12][0-9]|D?3[01])$/', trim(strval($colName)))) {
                $dayColumns[trim(strval($colName))] = $index;
                $dayColumnIndices[] = $index;
            }
        }

        if (empty($dayColumns)) {
            return back()->with('error', 'No se encontraron columnas de días (ej. D01, 02, 31) para procesar.');
        }

        $newRows = new Collection();
        $newHeader = $header;

        $newScheduleCols = [];

        foreach ($rows as $row) {
            $newRow = $row;
            foreach ($dayColumns as $colName => $index) {
                $valor = $row[$index] ?? null;
                $hora_inicio = '';
                $hora_fin = '';

                if (!is_null($valor) && trim(strval($valor)) !== '') {
                    $valorStr = trim(strval($valor));
                    $parts = preg_split('/[-–—]/', $valorStr);

                    // Primero, el caso más específico: rango de decimales de Excel
                    if (count($parts) === 2 && is_numeric(trim($parts[0])) && is_numeric(trim($parts[1])) && (str_contains($parts[0], '.') || str_contains($parts[1], '.'))) {
                        $hora_inicio = $this->corregirFormatoHorario(floatval(trim($parts[0])));
                        $hora_fin = $this->corregirFormatoHorario(floatval(trim($parts[1])));
                    } else {
                        // Si no es un rango de decimales, usar la lógica original que procesa texto
                        $valorCorregido = $this->corregirFormatoHorario($valor); // Esto manejará un único decimal o devolverá el string

                        if ($valorCorregido !== '') {
                            // Patrón para hh:mm-hh:mm o hh-hh
                            $pattern = '/(\d{1,2}:?\d{0,2})\s*[-–—]\s*(\d{1,2}:?\d{0,2})/';
                            if (preg_match($pattern, $valorCorregido, $matches)) {
                                $hora_inicio = $matches[1];
                                $hora_fin = $matches[2];

                                // Normalizar a hh:mm
                                if (!str_contains($hora_inicio, ':')) $hora_inicio .= ':00';
                                if (!str_contains($hora_fin, ':')) $hora_fin .= ':00';
                            } else {
                                // Si no hay match, poner el valor original en inicio
                                $hora_inicio = $valorCorregido;
                            }
                        }
                    }
                }
                
                // Extraer el número de día para los nuevos nombres de columna
                preg_match('/(\d{1,2})$/', $colName, $dayNumMatch);
                $dayNum = str_pad($dayNumMatch[1], 2, '0', STR_PAD_LEFT);

                $col_inicio_name = 'D' . $dayNum . 'INI';
                $col_fin_name = 'D' . $dayNum . 'FIN';

                $newRow[$col_inicio_name] = $hora_inicio;
                $newRow[$col_fin_name] = $hora_fin;

                if (!in_array($col_inicio_name, $newScheduleCols)) {
                    $newScheduleCols[] = $col_inicio_name;
                    $newScheduleCols[] = $col_fin_name;
                }
            }
            $newRows->push($newRow);
        }
        
        // Ordenar columnas de horarios para que sea DdINI, DdFIN, etc.
        $scheduleColsForSorting = new Collection($newScheduleCols);
        $sortedScheduleCols = $scheduleColsForSorting->sortBy(function ($col) {
            $day = (int)substr($col, 1, 2);
            $type = substr($col, -3); // INI or FIN
            return $day * 10 + ($type === 'INI' ? 0 : 1);
        })->values()->all();

        // Construir el nuevo header y las filas finales
        $finalHeader = [];
        // 1. Columnas originales que no son de días
        foreach($header as $index => $colName) {
            if (!in_array($index, $dayColumnIndices)) {
                $finalHeader[] = $colName;
            }
        }
        // 2. Nuevas columnas de horarios ordenadas
        $finalHeader = array_merge($finalHeader, $sortedScheduleCols);

        $finalRows = $newRows->map(function($row) use ($header, $dayColumnIndices, $sortedScheduleCols) {
            $finalRowData = [];
            // 1. Añadir datos de columnas originales
            foreach($header as $index => $colName) {
                if (!in_array($index, $dayColumnIndices)) {
                    $finalRowData[] = $row[$index] ?? '';
                }
            }
            // 2. Añadir datos de las nuevas columnas de horario
            foreach($sortedScheduleCols as $colName) {
                $finalRowData[] = $row[$colName] ?? '';
            }
            return $finalRowData;
        });

        // Actualizar sesión
        $request->session()->put('excel_header', $finalHeader);
        $request->session()->put('excel_rows', $finalRows->values()->all());

        // Guardar el nuevo archivo
        $outputPath = 'private/uploads/output_horarios.xlsx';
        $exportData = new Collection([$finalHeader, ...$finalRows]);
        Excel::store(new CollectionExport($exportData), $outputPath, 'local');

        $request->session()->put('excel_file_path', $outputPath);

        return redirect()->route('procesar')->with('success', 'Horarios separados con éxito.');
    }

    private function _separarNombresHelper($fullName)
    {
        if (empty($fullName) || !is_string($fullName)) {
            return ['apellidos' => '', 'nombres' => ''];
        }

        $parts = array_filter(explode(' ', trim($fullName)));

        if (count($parts) >= 2) {
            $apellidos = implode(' ', array_slice($parts, 0, 2));
            $nombres = implode(' ', array_slice($parts, 2));
        } elseif (count($parts) === 1) {
            $apellidos = $parts[0];
            $nombres = '';
        } else {
            $apellidos = '';
            $nombres = '';
        }

        return ['apellidos' => $apellidos, 'nombres' => $nombres];
    }

    public function separarNombres(Request $request)
    {
        $inputPath = $request->session()->get('excel_file_path');
        if (!$inputPath) {
            return back()->with('error', 'No hay archivo cargado para procesar.');
        }

        $fullInputPath = Storage::path($inputPath);
        $collection = Excel::toCollection(null, $fullInputPath)[0];

        $header = $collection->first()->toArray();
        $rows = $collection->slice(1)->map(fn($r) => $r->toArray())->values();

        $nameColIndex = -1;
        foreach ($header as $index => $colName) {
            if (preg_match('/NOMBRES? Y APELLIDOS|NOMBRE COMPLETO|NOMBRES/i', $colName)) {
                $nameColIndex = $index;
                break;
            }
        }

        if ($nameColIndex === -1) {
            return back()->with('error', 'No se encontró una columna de nombre completo (ej. NOMBRES Y APELLIDOS).');
        }

        $newRows = [];
        foreach ($rows as $row) {
            $fullName = $row[$nameColIndex] ?? '';
            $separated = $this->_separarNombresHelper($fullName);
            
            $newRow = $row;
            $newRow[] = $separated['apellidos'];
            $newRow[] = $separated['nombres'];
            $newRows[] = $newRow;
        }

        $newHeader = $header;
        $newHeader[] = 'APELLIDOS';
        $newHeader[] = 'NOMBRES';

        // Update session
        $request->session()->put('excel_header', $newHeader);
        $request->session()->put('excel_rows', $newRows);

        // Store the new file
        $outputPath = 'private/uploads/output_nombres.xlsx';
        $exportData = new Collection([$newHeader, ...$newRows]);
        Excel::store(new CollectionExport($exportData), $outputPath, 'local');

        $request->session()->put('excel_file_path', $outputPath);

        return redirect()->route('procesar')->with('success', 'Nombres y apellidos separados con éxito.');
    }

    public function ajustarHorarios(Request $request, HorarioService $horarioService)
    {
        $rows = session('excel_rows', []);
        $header = session('excel_header', []);

        if (empty($rows) || empty($header)) {
            return back()->with('error', 'No hay datos en la sesión para ajustar.');
        }

        // Convertir a Colecciones de Laravel para pasarlas al servicio
        $rowsCollection = new Collection($rows);
        $headerCollection = new Collection($header);

        // Llamar al servicio para procesar los datos
        $result = $horarioService->ajustarHorarios($rowsCollection, $headerCollection);

        $newHeader = $result['header']->toArray();
        $newRows = $result['rows']->map(fn($row) => is_array($row) ? $row : collect($row)->toArray())->values()->all();

        // Actualizar la sesión con los nuevos datos
        $request->session()->put('excel_header', $newHeader);
        $request->session()->put('excel_rows', $newRows);

        // Guardar también en 'processed_data' para que el ReporteController pueda acceder a ellos
        $request->session()->put('processed_data', [
            'header' => $newHeader,
            'rows' => $newRows
        ]);

        // Guardar el resultado en un nuevo archivo Excel
        $outputPath = 'private/uploads/output_ajustado.xlsx';
        $exportData = new Collection([$newHeader, ...$newRows]);
        Excel::store(new CollectionExport($exportData), $outputPath, 'local');

        // Actualizar la ruta del archivo en la sesión para la descarga
        $request->session()->put('excel_file_path', $outputPath);

        return redirect()->route('procesar')->with('success', 'Horarios ajustados con éxito.');
    }

    public function reporteHorasFinal(Request $request)
    {
        $inputPath = $request->session()->get('excel_file_path');
        if (!$inputPath) {
            return back()->with('error', 'No hay archivo cargado para procesar.');
        }
        $fullInputPath = Storage::path($inputPath);

        $scriptDir = base_path('..');
        $pythonScriptPath = $scriptDir . DIRECTORY_SEPARATOR . '5ReporteHorasFinal.py';

        if (!file_exists($pythonScriptPath)) {
            return back()->with('error', 'No se encontró el script de Python 5ReporteHorasFinal.py en el directorio raíz del proyecto.');
        }

        $pythonPath = 'C:\Python313\python.exe';
        $command = '"' . $pythonPath . '" "' . $pythonScriptPath . '" "' . $fullInputPath . '"';
        $output = [];
        $return_var = 0;

        // Ejecutar el comando desde el directorio del script original para que los reportes se generen ahí
        exec('cd /d "' . $scriptDir . '" && ' . $command . ' 2>&1', $output, $return_var);

        if ($return_var !== 0) {
            $error_message = 'Error al ejecutar el script de Python. ' .
                             'Código de retorno: ' . $return_var . '. ' .
                             'Salida: ' . implode('\n', $output);
            return back()->with('error', $error_message);
        }

        $report1_path = $scriptDir . DIRECTORY_SEPARATOR . 'Reporte_Por_Personal.csv';
        $report2_path = $scriptDir . DIRECTORY_SEPARATOR . 'Reporte_Por_Profesion.csv';
        $report3_path = $scriptDir . DIRECTORY_SEPARATOR . 'Reporte_Por_Dia_y_Servicio.csv';

        if (file_exists($report1_path) && file_exists($report2_path) && file_exists($report3_path)) {
            
            $report1_data = array_map('str_getcsv', file($report1_path));
            $report2_data = array_map('str_getcsv', file($report2_path));
            $report3_data = array_map('str_getcsv', file($report3_path));

            $report1_header = array_shift($report1_data);
            $report2_header = array_shift($report2_data);
            $report3_header = array_shift($report3_data);

            session([
                'reporte_py_personal' => ['header' => $report1_header, 'rows' => $report1_data],
                'reporte_py_profesion' => ['header' => $report2_header, 'rows' => $report2_data],
                'reporte_py_detallado' => ['header' => $report3_header, 'rows' => $report3_data],
            ]);

            unlink($report1_path);
            unlink($report2_path);
            unlink($report3_path);

            return redirect()->route('procesar.reportesPy');

        } else {
            return back()->with('error', 'El script se ejecutó, pero no se encontraron los archivos de reporte. Salida del script: ' . implode('\n', $output));
        }
    }

    public function showReportesHorasPy(Request $request)
    {
        $reporte_personal_data = session('reporte_py_personal');
        $reporte_profesion_data = session('reporte_py_profesion');
        $reporte_detallado_data = session('reporte_py_detallado');

        if (!$reporte_personal_data || !$reporte_profesion_data || !$reporte_detallado_data) {
            return redirect()->route('procesar')->with('error', 'No hay datos de reportes para mostrar o la sesión ha expirado.');
        }

        $perPage = $request->input('perPage', 10);

        // Helper function to create a paginator
        $createPaginator = function($data, $pageName) use ($request, $perPage) {
            $currentPage = $request->input($pageName, 1);
            $items = $data['rows'] instanceof Collection ? $data['rows'] : new Collection($data['rows']);
            $total = $items->count();
            $paginatedItems = $items->slice(($currentPage - 1) * $perPage, $perPage);
            
            return new LengthAwarePaginator(
                $paginatedItems,
                $total,
                $perPage,
                $currentPage,
                [
                    'path' => $request->url(),
                    'pageName' => $pageName,
                ]
            );
        };

        $reporte_personal = $createPaginator($reporte_personal_data, 'page_personal');
        $reporte_profesion = $createPaginator($reporte_profesion_data, 'page_profesion');
        $reporte_detallado = $createPaginator($reporte_detallado_data, 'page_detallado');

        return view('reportes-py', [
            'reporte_personal_header' => $reporte_personal_data['header'],
            'reporte_profesion_header' => $reporte_profesion_data['header'],
            'reporte_detallado_header' => $reporte_detallado_data['header'],
            'reporte_personal' => $reporte_personal,
            'reporte_profesion' => $reporte_profesion,
            'reporte_detallado' => $reporte_detallado,
            'perPage' => $perPage,
        ]);
    }

    public function clear(Request $request)
    {
        $request->session()->forget(['excel_file_path', 'excel_header', 'excel_rows', 'processed_data']);
        return redirect()->route('procesar')->with('success', 'Carga limpiada con éxito. Puede subir un nuevo archivo.');
    }

    public function download(Request $request)
    {
        $filePath = $request->session()->get('excel_file_path');

        if (!$filePath || !Storage::exists($filePath)) {
            return back()->with('error', 'No hay archivo procesado para descargar.');
        }

        return Storage::download($filePath, basename($filePath));
    }
}
