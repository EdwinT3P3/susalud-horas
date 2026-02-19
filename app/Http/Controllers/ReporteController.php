<?php

namespace App\Http\Controllers;

use App\Exports\CollectionExport;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Illuminate\Support\Facades\Storage;

class ReporteController extends Controller
{
    public function generarReportesFinales(Request $request)
    {
        if (!session()->has('excel_file_path')) {
            return back()->with('error', 'No hay un archivo de Excel cargado para procesar.');
        }

        $inputPath = storage_path('app/' . session('excel_file_path'));

        // Verificar si el archivo de entrada existe
        if (!file_exists($inputPath)) {
            return back()->with('error', 'El archivo de entrada no se encuentra: ' . $inputPath);
        }

        // Ruta al script de Python
        $pythonScriptPath = base_path('../5ReporteHorasFinal.py');

        // Rutas de los archivos de salida
        $personalCsv = base_path('../Reporte_Por_Personal.csv');
        $profesionCsv = base_path('../Reporte_Por_Profesion.csv');
        $detalladoCsv = base_path('../Reporte_Por_Dia_y_Servicio.csv');

        // Eliminar archivos CSV antiguos si existen para evitar confusiones
        if (file_exists($personalCsv)) unlink($personalCsv);
        if (file_exists($profesionCsv)) unlink($profesionCsv);
        if (file_exists($detalladoCsv)) unlink($detalladoCsv);
        
        $process = new Process(['python', $pythonScriptPath, $inputPath]);
        $process->setWorkingDirectory(base_path('../')); // Ejecutar en el directorio raíz del proyecto
        
        try {
            $process->mustRun();
            
            // Guardar las rutas de los reportes generados en la sesión
            session([
                'reporte_personal_path' => $personalCsv,
                'reporte_profesion_path' => $profesionCsv,
                'reporte_detallado_path' => $detalladoCsv,
            ]);

            return back()->with('success', 'Reportes finales generados correctamente. Ya puede descargarlos.');

        } catch (ProcessFailedException $exception) {
            return back()->with('error', 'Error al generar los reportes: ' . $exception->getMessage());
        }
    }

    public function descargarReporte($tipo)
    {
        $key = 'reporte_' . $tipo . '_path';
        $path = session($key);

        if (!$path || !file_exists($path)) {
            return back()->with('error', 'El archivo del reporte no se encontró o no ha sido generado.');
        }

        return response()->download($path);
    }

    public function downloadPyPersonal()
    {
        $reportData = session('reporte_py_personal');

        if (!$reportData) {
            return redirect()->route('procesar.reportesPy')->with('error', 'No se encontraron datos para el reporte por personal o la sesión ha expirado.');
        }

        $header = $reportData['header'];
        $rows = $reportData['rows'];

        $exportData = new Collection([$header, ...$rows]);

        return Excel::download(new CollectionExport($exportData), 'Reporte_Por_Personal.xlsx');
    }

    public function downloadPyProfesion()
    {
        $reportData = session('reporte_py_profesion');

        if (!$reportData) {
            return redirect()->route('procesar.reportesPy')->with('error', 'No se encontraron datos para el reporte por profesión o la sesión ha expirado.');
        }

        $header = $reportData['header'];
        $rows = $reportData['rows'];

        $exportData = new Collection([$header, ...$rows]);

        return Excel::download(new CollectionExport($exportData), 'Reporte_Por_Profesion.xlsx');
    }

    public function downloadPyDetallado()
    {
        $reportData = session('reporte_py_detallado');

        if (!$reportData) {
            return redirect()->route('procesar.reportesPy')->with('error', 'No se encontraron datos para el reporte detallado o la sesión ha expirado.');
        }

        $header = $reportData['header'];
        $rows = $reportData['rows'];

        $exportData = new Collection([$header, ...$rows]);

        return Excel::download(new CollectionExport($exportData), 'Reporte_Detallado.xlsx');
    }
}
