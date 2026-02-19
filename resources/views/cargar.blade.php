<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cargar y Procesar Horarios</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row">
            <div class="col-md-8 offset-md-2">
                <div class="card">
                    <div class="card-header">
                        <h4>Sistema de Procesamiento de Horas SUSALUD</h4>
                    </div>
                    <div class="card-body">
                        <p>Este sistema automatiza la clasificación y el cálculo de horas a partir de un archivo Excel.</p>
                        
                        @if (session('success'))
                            <div class="alert alert-success">
                                {{ session('success') }}
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form action="{{ route('excel.process') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-3">
                                <label for="archivo_excel" class="form-label">Selecciona el archivo Excel para procesar:</label>
                                <input class="form-control" type="file" id="archivo_excel" name="archivo_excel" required accept=".xlsx, .xls">
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Cargar y Procesar Archivo</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
