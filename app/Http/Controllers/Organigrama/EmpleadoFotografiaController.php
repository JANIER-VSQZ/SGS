<?php

namespace App\Http\Controllers\Organigrama;

use App\Http\Controllers\Controller;
use App\Models\Organigrama\Empleado;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmpleadoFotografiaController extends Controller
{
    public function __invoke(Empleado $empleado): StreamedResponse
    {
        $ruta = $empleado->fotografia;
        $disco = Storage::disk('local');
        abort_unless($ruta && str_starts_with($ruta, 'empleados/') && ! str_contains($ruta, '..') && $disco->exists($ruta), 404);

        return $disco->response($ruta, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }
}
