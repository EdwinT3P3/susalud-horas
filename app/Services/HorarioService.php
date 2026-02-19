<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class HorarioService
{
    // =========================================================================
    // LÓGICA DE: 4ULTIMO - copia.PY
    // =========================================================================

    public function ajustarHorarios(Collection $rows, Collection $header): array
    {
        // Clean the header to prevent array_flip issues.
        $cleanHeader = $header->filter(fn($h) => !is_null($h) && $h !== '')->values();

        $step1 = $this->dividirTurnosNocturnos($rows, $cleanHeader);
        $finalResult = $this->reubicarDomingosCE($step1['rows'], $step1['header']);

        return $finalResult;
    }

    private function dividirTurnosNocturnos(Collection $rows, Collection $header): array
    {
        $newHeader = $header->collect();
        $marcaCol = 'MARCA'; // Using the name the user mentioned

        // Add MARCA column to header if it doesn't exist
        if (!$newHeader->contains($marcaCol)) {
            $newHeader->push($marcaCol);
        }

        $originalHeaderMap = $header->flip();

        $horarioCols = [];
        for ($d = 1; $d <= 31; $d++) {
            $dayStr = str_pad($d, 2, '0', STR_PAD_LEFT);
            $horarioCols[] = "D{$dayStr}INI";
            $horarioCols[] = "D{$dayStr}FIN";
        }

        $processedRows = new Collection();

        foreach ($rows as $row) {
            // Create an associative array based on the ORIGINAL header
            $assocRow = $this->toAssocRow(array_values($row), $originalHeaderMap);
            $assocRow[$marcaCol] = ''; // Initialize MARCA column for every row

            $splitOccurred = false;
            for ($i = 0; $i < count($horarioCols) - 3; $i += 2) {
                $iniCol = $horarioCols[$i];
                $finCol = $horarioCols[$i + 1];
                $nextIniCol = $horarioCols[$i + 2];
                $nextFinCol = $horarioCols[$i + 3];

                if (!isset($assocRow[$iniCol]) || !isset($assocRow[$finCol])) continue;

                $iniVal = $this->_convertDecimalTime($assocRow[$iniCol]);
                $finVal = $this->_convertDecimalTime($assocRow[$finCol]);

                $assocRow[$iniCol] = $iniVal;
                $assocRow[$finCol] = $finVal;

                $nextIniVal = $assocRow[$nextIniCol] ?? '';
                $nextFinVal = $assocRow[$nextFinCol] ?? '';

                if ($iniVal === '20:00' && $finVal === '08:00' && empty(trim($nextIniVal)) && empty(trim($nextFinVal))) {
                    $assocRow[$finCol] = '23:30';
                    $assocRow[$nextIniCol] = '00:00';
                    $assocRow[$nextFinCol] = '08:00';
                    $splitOccurred = true;
                } elseif ($iniVal === '19:00' && $finVal === '07:00' && empty(trim($nextIniVal)) && empty(trim($nextFinVal))) {
                    $assocRow[$finCol] = '23:30';
                    $assocRow[$nextIniCol] = '00:00';
                    $assocRow[$nextFinCol] = '07:00';
                    $splitOccurred = true;
                }
            }

            if ($splitOccurred) {
                $assocRow[$marcaCol] = '↳ FILA GENERADA AUTOMÁTICAMENTE';
            }

            // Convert back to indexed row based on the NEW header
            $processedRows->push($this->toIndexedRow($assocRow, $newHeader));
        }

        return ['rows' => $processedRows, 'header' => $newHeader];
    }

    private function _convertDecimalTime($value)
    {
        $trimmedValue = trim((string) $value);
        if ($trimmedValue === '') {
            return '';
        }

        // Check if it's a numeric value that looks like an Excel time fraction.
        if (is_numeric($trimmedValue) && $trimmedValue >= 0 && $trimmedValue < 1.5) {
            $fraction = $trimmedValue - floor($trimmedValue);
            $totalSeconds = round($fraction * 86400);
            
            $hours = floor($totalSeconds / 3600);
            $minutes = round(($totalSeconds % 3600) / 60);

            if ($minutes == 60) {
                $hours += 1;
                $minutes = 0;
            }

            if ($hours >= 24) {
                $hours = $hours % 24;
            }

            return sprintf('%02d:%02d', $hours, $minutes);
        }

        // If not, try to parse it as a date/time string.
        try {
            return \Carbon\Carbon::parse($trimmedValue)->format('H:i');
        } catch (\Exception $e) {
            // If everything fails, return the original value.
            return $trimmedValue;
        }
    }

    private function reubicarDomingosCE(Collection $rows, Collection $header): array
    {
        $newHeader = $header->collect();
        $marcaCol = '__MARCA';

        if (!$newHeader->contains($marcaCol)) {
            $newHeader->push($marcaCol);
        }
        
        $headerMap = $newHeader->flip();

        $servicioColName = $newHeader->first(fn($h) => Str::contains(Str::upper($h), 'SERVICIO'));
        $colegioColName = 'Coleg';

        if (!$headerMap->has($servicioColName) || !$headerMap->has($colegioColName)) {
            return ['header' => $newHeader, 'rows' => $rows];
        }

        $domingosSep = ["D01INI", "D01FIN", "D08INI", "D08FIN", "D15INI", "D15FIN", "D22INI", "D22FIN"];
        
        $finalRows = new Collection();

        foreach ($rows as $row) {
            $assocRow = $this->toAssocRow(array_values($row), $headerMap);
            
            $servicio = strtolower(trim($assocRow[$servicioColName] ?? ''));
            $colegio = $assocRow[$colegioColName] ?? '';

            $domingoConProgramacion = false;
            foreach ($domingosSep as $domingoCol) {
                if (!empty(trim($assocRow[$domingoCol] ?? ''))) {
                    $domingoConProgramacion = true;
                    break;
                }
            }

            if (str_starts_with($servicio, 'ce') && $colegio === 'CMP' && $domingoConProgramacion) {
                $newSundayAssocRow = $assocRow;

                foreach($headerMap as $colName => $index) {
                    if (Str::endsWith($colName, 'INI') || Str::endsWith($colName, 'FIN')) {
                        if (in_array($colName, $domingosSep)) {
                            $assocRow[$colName] = '';
                        } else {
                            $newSundayAssocRow[$colName] = '';
                        }
                    }
                }

                $newSundayAssocRow[$marcaCol] = '↳ REUBICADO DOMINGO CE';
                
                $finalRows->push($this->toIndexedRow($assocRow, $newHeader));
                $finalRows->push($this->toIndexedRow($newSundayAssocRow, $newHeader));

            } else {
                $finalRows->push($this->toIndexedRow($assocRow, $newHeader));
            }
        }

        return ['header' => $newHeader, 'rows' => $finalRows];
    }

    // ============== HELPER FUNCTIONS ==============

    private function toAssocRow(array $indexedRow, Collection $headerMap): array
    {
        $assocRow = [];
        foreach ($headerMap as $name => $index) {
            $assocRow[$name] = $indexedRow[$index] ?? '';
        }
        return $assocRow;
    }

    private function toIndexedRow(array $assocRow, Collection $header): array
    {
        $indexedRow = array_fill(0, $header->count(), '');
        foreach ($assocRow as $name => $value) {
            $index = $header->search($name);
            if ($index !== false) {
                $indexedRow[$index] = $value;
            }
        }
        return $indexedRow;
    }


    // =========================================================================
    // LÓGICA DE: 2SEPARADOR_HORARIOS - copia.PY
    // =========================================================================

    public function separarHorarios(array $data): array
    {
        if (empty($data)) {
            return [];
        }

        $columnas_dias = [];
        foreach (array_keys($data[0]) as $col) {
            $col_limpio = trim($col);
            if (preg_match('/^D?0?[1-9]$|^D?[12][0-9]$|^D?3[01]$/', $col_limpio)) {
                $columnas_dias[] = $col;
            }
        }

        $newData = [];
        foreach ($data as $row) {
            $newRow = $row;
            foreach ($columnas_dias as $col_dia) {
                $valor = $row[$col_dia] ?? '';
                $valor = trim(str_replace('--', '-', $valor));

                $hora_inicio = '';
                $hora_fin = '';

                if (!empty($valor)) {
                    $patron_horario = '/(d{1,2}:?d{0,2})s*[-–—]{1,2}s*(d{1,2}:?d{0,2})/';
                    if (preg_match($patron_horario, $valor, $matches)) {
                        $hora_inicio = trim($matches[1]);
                        $hora_fin = trim($matches[2]);

                        if (!str_contains($hora_inicio, ':')) {
                            $hora_inicio .= ':00';
                        }
                        if (!str_contains($hora_fin, ':')) {
                            $hora_fin .= ':00';
                        }
                    } else {
                        $hora_inicio = $valor;
                    }
                }

                preg_match('/(d{1,2})$/', trim($col_dia), $dia_match);
                $dia_num = str_pad($dia_match[1] ?? trim($col_dia), 2, '0', STR_PAD_LEFT);

                $newRow["D{$dia_num}INI"] = $hora_inicio;
                $newRow["D{$dia_num}FIN"] = $hora_fin;
                unset($newRow[$col_dia]);
            }
            $newData[] = $newRow;
        }

        return $newData;
    }


    // =========================================================================
    // LÓGICA DE: 1CLASIFICADOR_COLEGIOS - copia.PY
    // =========================================================================

    public function clasificarProfesiones(array $data): array
    {
        $profesionCol = '';
        if (!empty($data[0])) {
            foreach (array_keys($data[0]) as $key) {
                if (Str::contains(Str::upper($key), ['PROFESI', 'PROFESION', 'PROFESIONAL'])) {
                    $profesionCol = $key;
                    break;
                }
            }
        }

        if (empty($profesionCol)) {
            Log::error("No se encontró una columna de 'PROFESION' en el Excel.");
            return $data;
        }

        foreach ($data as &$row) {
            $profesionTexto = $row[$profesionCol] ?? '';
            list($codigo, $match) = $this->clasificar($profesionTexto);
            $row['Coleg'] = $codigo;
            $row['Coleg_Match'] = $match;
        }

        return $data;
    }

    private function stripAccents(string $s): string
    {
        return Str::ascii($s);
    }

    private function normalizar(string $texto): string
    {
        $s = trim($texto);
        $s = $this->stripAccents($s);
        $s = strtoupper($s);
        $s = preg_replace('/[^A-ZÑ ]/u', ' ', $s);
        $s = preg_replace('/s+/', ' ', $s);
        return trim($s);
    }

    private function clasificar(string $texto): array
    {
        $t = $this->normalizar($texto);
        if (empty($t)) {
            return ["NO_ENCONTRADO", "VACIO"];
        }

        if (Str::contains($t, ["MEDICO VETERINARIO", "VETERINARIO"])) return ["CMVP", "MEDICO VETERINARIO"];
        if (Str::contains($t, "TECNOLOGO") && Str::contains($t, "MEDICO")) return ["CTMP", "TECNOLOGO MEDICO"];
        if (preg_match('/bMEDICOb/', $t) && !preg_match('/bTECNIC|bTEC|bTECNOLOG/', $t)) return ["CMP", "MEDICO"];
        if (preg_match('/bENFERMER/', $t) && !preg_match('/bTECNIC|bTECb/', $t)) return ["CEP", "ENFERMERO/A"];
        if (preg_match('/bPSICOLOG/', $t) && !preg_match('/bTECNIC|bTECb/', $t)) return ["CPSP", "PSICOLOGO/A"];
        if (preg_match('/bODONTOLOG|bODONTOb|bDENTIST/', $t)) return ["COP", "ODONTOLOGO"];
        if (Str::contains($t, "NUTRICIONISTA") && !Str::contains($t, "TECNIC")) return ["CNP", "NUTRICIONISTA"];
        if (preg_match('/bBIOLOG/', $t)) return ["CBP", "BIOLOGO"];
        if ((preg_match('/bINGENIEROb/', $t) || preg_match('/bINGb/', $t)) && Str::contains($t, "SANITAR")) return ["CIP", "INGENIERO SANITARIO"];
        if (preg_match('/bOBSTETR/', $t)) return ["COPOBS", "OBSTETRA"];
        if (Str::contains($t, "QUIMICO") && Str::contains($t, "FARMACEUT")) return ["CQFP", "QUIMICO FARMACEUTICO"];
        if (Str::contains($t, "QUIMICO") && !Str::contains($t, "FARMACEUT")) return ["CQP", "QUIMICO"];
        if (Str::contains($t, "AUXILIAR") && Str::contains($t, "ASISTENCIAL")) return ["AA", "AUXILIAR ASISTENCIAL"];
        if (Str::contains($t, "TRABAJADOR") && Str::contains($t, "SOCIAL")) return ["CTSP", "TRABAJADOR SOCIAL"];

        if (preg_match('/bTECNIC|bTECb|bTECNICOb/', $t)) {
            if (Str::contains($t, "ENFERMERIA")) return ["TE", "TECNICO EN ENFERMERIA"];
            if (Str::contains($t, "FARMACIA")) return ["TF", "TECNICO EN FARMACIA"];
            if (Str::contains($t, "NUTRICION")) return ["TNyD", "TECNICO EN NUTRICION Y DIETETICA"];
            if (Str::contains($t, ["RADIO", "RADIOLOG"])) return ["TRADIO", "TECNICO EN RADIOLOGIA"];
            if (Str::contains($t, "LABORATORIO") && Str::contains($t, "AMBIENTAL")) return ["TLA", "TECNICO EN LABORATORIO AMBIENTAL"];
            if (Str::contains($t, "LABORATORIO") && (Str::contains($t, "CLINICO") || Str::contains($t, "ANATOM"))) return ["TLYAP", "TECNICO EN LABORATORIO CLINICO Y ANATOMIA"];
            if (Str::contains($t, "LABORATORIO")) return ["TL", "TECNICO EN LABORATORIO"];
            if (Str::contains($t, "OPTOMETR")) return ["TOPT", "TECNICO EN OPTOMETRIA"];
            if (Str::contains($t, "FISIOTERAP")) return ["TFR", "TECNICO EN FISIOTERAPIA Y REHABILITACION"];
            if (Str::contains($t, "REHABILIT")) return ["TREHA", "TECNICO EN REHABILITACION"];
            if (Str::contains($t, "PROTESIS") && Str::contains($t, "DENTAL")) return ["TPD", "TECNICO EN PROTESIS DENTAL"];
            if (Str::contains($t, "DENTAL")) return ["TD", "TECNICO DENTAL"];
            if (Str::contains($t, "COSMIATR")) return ["TC", "TECNICO EN COSMIATRIA"];
            if (Str::contains($t, "SALUD PUBLICA")) return ["TSP", "TECNICO EN SALUD PUBLICA"];
            if (Str::contains($t, "SEGURIDAD") && Str::contains($t, "OCUPAC")) return ["TSSO", "TECNICO EN SALUD Y SEGURIDAD OCUPACIONAL"];
            if (Str::contains($t, "SANEAMIENTO")) return ["TSAMB", "TECNICO EN SANEAMIENTO AMBIENTAL"];
            if (Str::contains($t, "SERVICIO") && Str::contains($t, "SOCIAL")) return ["TSS", "TECNICO EN SERVICIO SOCIAL"];
            if (Str::contains($t, "TECNOLOGIA") && Str::contains($t, "RURAL")) return ["TSRU", "TECNICO EN TECNOLOGIA SANITARIA RURAL"];
            if (Str::contains($t, "ESPECIALIZADO")) return ["CTEP", "TECNICO ESPECIALIZADO"];
            if (Str::contains($t, "SANITARIO") && Str::contains($t, "AMBIENTAL")) return ["TSA", "TECNICO SANITARIO AMBIENTAL"];

            return ["NO_ENCONTRADO_TEC", "TECNICO SIN ESPECIALIDAD"];
        }

        if (Str::contains($t, "TECNOLOGO")) return ["CTMP", "TECNOLOGO (fallback a CTMP)"];

        return ["NO_ENCONTRADO", ""];
    }

    // =========================================================================
    // LÓGICA DE: 5ReporteHorasFinal.py
    // =========================================================================

    public function calcularHoras(Collection $rows, Collection $header): Collection
    {
        $headerMap = $header->flip();
        $processedRows = new Collection();

        $dayColumns = [];
        for ($i = 1; $i <= 31; $i++) {
            $day = str_pad($i, 2, '0', STR_PAD_LEFT);
            $ingresoCol = "D{$day}INI";
            $salidaCol = "D{$day}FIN";
            if ($header->contains($ingresoCol) && $header->contains($salidaCol)) {
                $dayColumns[$i] = [$ingresoCol, $salidaCol];
            }
        }

        foreach ($rows as $row) {
            $assocRow = $this->toAssocRow(array_values($row), $headerMap);
            $totalHours = 0;

            foreach ($dayColumns as $dayNum => $cols) {
                $ingresoCol = $cols[0];
                $salidaCol = $cols[1];

                $hours = $this->calculateHours($assocRow[$ingresoCol] ?? null, $assocRow[$salidaCol] ?? null);
                $assocRow["Hours_Day{$dayNum}"] = $hours;
                $totalHours += $hours;
            }

            $assocRow['Total_Hours'] = $totalHours;
            $processedRows->push($assocRow);
        }

        return $processedRows;
    }

    private function calculateHours($ingreso_str, $salida_str): float
    {
        if (empty($ingreso_str) || empty($salida_str)) {
            return 0.0;
        }

        try {
            $ingreso = \Carbon\Carbon::parse(trim($ingreso_str));
            $salida = \Carbon\Carbon::parse(trim($salida_str));

            if ($salida->lt($ingreso)) {
                $salida->addDay();
            }

            $diffInSeconds = $salida->diffInSeconds($ingreso);
            $hours = $diffInSeconds / 3600.0;

            return round($hours, 2);
        } catch (\Exception $e) {
            Log::warning("Formato de hora inválido '{$ingreso_str}' o '{$salida_str}': " . $e->getMessage());
            return 0.0;
        }
    }
}
