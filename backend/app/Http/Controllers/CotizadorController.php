<?php

namespace App\Http\Controllers;

use App\Actions\CotizarServicios;
use App\Models\Servicio;
use Illuminate\Http\Request;

class CotizadorController extends Controller
{
    public function __invoke(Request $request, CotizarServicios $cotizar)
    {
        if ($request->is('api/*')) {
            return response()->json(['data' => $cotizar->calcular($request)]);
        }

        if ($request->isMethod('post')) {
            $cotizacion = $cotizar->calcular($request);
            $request->session()->put('cotizacion', array_column($cotizacion['servicios'], 'id'));

            return response()->json(['data' => $cotizacion]);
        }

        $servicios = Servicio::where('estado', 'activo')->orderBy('categoria')->orderBy('nombre')->orderBy('id')->get();

        if (! $request->has('servicios')) {
            $ids = array_values(array_intersect($request->session()->get('cotizacion', []), $servicios->modelKeys()));
            if ($request->has('agregar')) {
                $id = $request->integer('agregar');
                if (! $servicios->contains('id', $id)) {
                    return to_route('cotizador')->with('error', 'Ese servicio ya no está disponible.');
                }
                if (! in_array($id, $ids, true)) {
                    if (count($ids) >= 10) {
                        return to_route('cotizador')->with('error', 'Quita un servicio antes de agregar otro. El máximo es 10.');
                    }
                    $ids[] = $id;
                }
            }
            $request->merge(['servicios' => $ids]);
        }
        $cotizacion = $cotizar->calcular($request);
        $request->session()->put('cotizacion', array_column($cotizacion['servicios'], 'id'));

        return view('cotizador.index', compact('servicios', 'cotizacion'));
    }
}
