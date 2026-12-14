<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ConsultaDashboard;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;


class DashboardController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, ConsultaDashboard $consulta): Response
    {
        $usuario = $request->user();
        abort_unless($usuario instanceof User, 403);

        return Inertia::render('dashboard', $consulta->datos($usuario));
    }
}
