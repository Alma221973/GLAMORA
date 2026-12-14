<?php

namespace App\Http\Controllers\Web;

use App\Models\Pedido;
use App\Models\Reservacion;
use App\Models\Venta;
use Illuminate\View\View;

class PanelController
{
    public function __invoke(): View
    {
        // La autenticación también funciona durante una instalación parcial.
        if (! auth()->user()->rol_id || ! auth()->user()->can('access-admin')) {
            return view('admin.dashboard');
        }

        $hoy = now('America/Tegucigalpa')->toImmutable()->startOfDay();
        $pedidos = Pedido::whereIn('estado', ['pendiente_retiro', 'listo_retiro'])
            ->selectRaw('estado, count(*) as cantidad')->groupBy('estado')->pluck('cantidad', 'estado');

        return view('admin.dashboard', [
            'fecha' => $hoy->locale('es')->isoFormat('dddd D [de] MMMM'),
            'citasHoy' => Reservacion::whereIn('estado', ['pendiente', 'confirmada'])
                ->where('inicio_at', '>=', $hoy->utc())->where('inicio_at', '<', $hoy->addDay()->utc())->count(),
            'preparacion' => $pedidos['pendiente_retiro'] ?? 0,
            'retiro' => $pedidos['listo_retiro'] ?? 0,
            'porCobrar' => Venta::where('estado', 'borrador')->count(),
        ]);
    }
}
