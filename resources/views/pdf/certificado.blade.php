<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><title>{{ $cert->codigo }}</title>@include('pdf._estilos')</head>
<body>@include('pdf._certificado', ['tipo' => $cert->tipo, 'm' => $cert->mascota, 'codigo' => $cert->codigo, 'cert' => $cert, 'firmante' => $cert->firmante])</body></html>
