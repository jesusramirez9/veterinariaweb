<?php

namespace App\Http\Controllers;

use App\Models\Adjunto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdjuntoController extends Controller
{
    /**
     * Sirve un archivo privado: al dueño de la mascota o al personal con acceso a pacientes.
     */
    public function show(Request $request, Adjunto $adjunto): StreamedResponse
    {
        $u = $request->user();
        abort_unless($u !== null && ($adjunto->mascota->user_id === $u->id || $u->can('ver-pacientes')), 403);

        return Storage::disk('local')->response($adjunto->path, $adjunto->nombre, ['Content-Type' => $adjunto->mime]);
    }
}
