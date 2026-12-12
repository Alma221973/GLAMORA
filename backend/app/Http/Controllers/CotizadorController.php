<?php

namespace App\Http\Controllers;

use App\Actions\CotizarServicios;
use App\Models\Servicio;
use Illuminate\Http\Request;

class CotizadorController extends Controller
{
    public function __invoke(Request $request, CotizarServicios $cotizar)
    {
        $cotizacion = $cotizar->calcular($request);
        if ($request->is('api/*')) {
            return response()->json(['data' => $cotizacion]);
        }

        $servicios = Servicio::where('estado', 'activo')->orderBy('categoria')->orderBy('nombre')->orderBy('id')->get();

        return view('cotizador.index', compact('servicios', 'cotizacion'));
    }
}
