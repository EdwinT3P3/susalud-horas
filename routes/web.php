<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProcesarExcelController;
use App\Http\Controllers\ReporteController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/procesar', [ProcesarExcelController::class, 'index'])->middleware(['auth', 'verified'])->name('procesar');
Route::post('/procesar/upload', [ProcesarExcelController::class, 'upload'])->middleware(['auth', 'verified'])->name('procesar.upload');
Route::post('/procesar/clasificar-colegios', [ProcesarExcelController::class, 'clasificarColegios'])->middleware(['auth', 'verified'])->name('procesar.clasificarColegios');
Route::post('/procesar/clear', [ProcesarExcelController::class, 'clear'])->middleware(['auth', 'verified'])->name('procesar.clear');
Route::get('/procesar/download', [ProcesarExcelController::class, 'download'])->middleware(['auth', 'verified'])->name('procesar.download');
Route::post('/procesar/separar-horarios', [ProcesarExcelController::class, 'separarHorarios'])->middleware(['auth', 'verified'])->name('procesar.separarHorarios');
Route::post('/procesar/separar-nombres', [ProcesarExcelController::class, 'separarNombres'])->middleware(['auth', 'verified'])->name('procesar.separarNombres');
Route::post('/procesar/ajustar-horarios', [ProcesarExcelController::class, 'ajustarHorarios'])->middleware(['auth', 'verified'])->name('procesar.ajustarHorarios');
Route::post('/procesar/reporte-horas-final', [ProcesarExcelController::class, 'reporteHorasFinal'])->middleware(['auth', 'verified'])->name('procesar.reporteHorasFinal');
Route::get('/reportes/horas-py', [ProcesarExcelController::class, 'showReportesHorasPy'])->middleware(['auth', 'verified'])->name('procesar.reportesPy');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/reportes/por-personal', [ReporteController::class, 'reportePorPersonal'])->name('reportes.por-personal');
    Route::get('/reportes/por-profesion', [ReporteController::class, 'reportePorProfesion'])->name('reportes.por-profesion');
    Route::get('/reportes/detallado', [ReporteController::class, 'reporteDetallado'])->name('reportes.detallado');

    // Rutas para el nuevo reporte de horas
    Route::post('/reportes/generar-horas', [ReporteController::class, 'generarReportesHoras'])->name('reportes.generar-horas');
    Route::get('/reportes/download/por-personal-horas', [ReporteController::class, 'downloadPorPersonal'])->name('reportes.download.por-personal-horas');
    Route::get('/reportes/download/por-profesion-horas', [ReporteController::class, 'downloadPorProfesion'])->name('reportes.download.por-profesion-horas');
    Route::get('/reportes/download/detallado-horas', [ReporteController::class, 'downloadDetallado'])->name('reportes.download.detallado-horas');

    // Rutas para descargar los reportes de Python
    Route::get('/reportes/py/download/personal', [ReporteController::class, 'downloadPyPersonal'])->name('reportes.py.download.personal');
    Route::get('/reportes/py/download/profesion', [ReporteController::class, 'downloadPyProfesion'])->name('reportes.py.download.profesion');
    Route::get('/reportes/py/download/detallado', [ReporteController::class, 'downloadPyDetallado'])->name('reportes.py.download.detallado');
});

Route::post('/procesar/update-headers', [ProcesarExcelController::class, 'updateHeaders'])->middleware(['auth', 'verified'])->name('procesar.updateHeaders');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';