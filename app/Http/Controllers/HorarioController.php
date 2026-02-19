<?php

namespace App\Http\Controllers;

use App\Services\HorarioService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class HorarioController extends Controller
{
    protected $horarioService;

    public function __construct(HorarioService $horarioService)
    {
        $this->horarioService = $horarioService;
    }

    /**
     * Muestra la vista para cargar el archivo.
     */
    public function showUploadForm()
    {
        return view('cargar');
    }

    /**
     * Procesa el archivo Excel cargado.
     */
    public function processExcel(Request $request)
    {
        $request->validate([
            'archivo_excel' => 'required|mimes:xlsx,xls'
        ]);

        $file = $request->file('archivo_excel');

        // Convertir el Excel a un array
        // Usamos toArray y tomamos la primera hoja [0]
        $data = Excel::toArray(new \stdClass(), $file)[0];

        // El resultado de toArray a menudo incluye los encabezados como la primera fila.
        // Necesitamos convertir el array de filas en un array asociativo.
        $header = array_shift($data);
        $associativeData = [];
        foreach ($data as $row) {
            if (count($header) !== count($row)) {
                // Omitir filas que no tengan el mismo número de columnas que el encabezado
                continue;
            }
            $associativeData[] = array_combine($header, $row);
        }

        // Procesar los datos usando nuestro servicio
        $processedData = $this->horarioService->processData($associativeData);

        // Usar dump and die para ver el resultado por ahora
        dd($processedData);

        // Más adelante, pasaremos esto a una vista de resultados.
    }
}
