<?php

namespace App\Http\Controllers;

use App\Models\Alerta;
use App\Models\Ingreso;
use App\Models\SensorData;
use App\Services\FirebaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AlertaController extends Controller
{
    protected $firebaseService;

    public function __construct(FirebaseService $firebaseService)
    {
        $this->firebaseService = $firebaseService;
    }

    public function ultimas(Request $request)
    {
        $ultimoId = $request->integer('desde_id', 0);
        $soloNoLeidas = $request->boolean('solo_no_leidas');
        $soloCriticas = $request->boolean('solo_criticas');

        $alertas = collect();

        // 1. Alertas activas desde la tabla alertas (incluye alertas ESP32 deduplicadas)
        $query = Alerta::activas()->orderBy('id', 'desc')->limit(20);

        if ($soloNoLeidas) {
            $query->where('leida', false);
        }

        if ($soloCriticas) {
            $query->whereIn('nivel', ['critico', 'alto']);
        }

        foreach ($query->get() as $a) {
            $alertas->push([
                'id' => $a->id,
                'tipo' => $a->tipo,
                'nivel' => $a->nivel,
                'estado' => $a->estado ?? 'activa',
                'leida' => (bool) $a->leida,
                'mensaje' => $a->mensaje,
                'origen' => $a->origen,
                'sensor_nombre' => $a->sensor_nombre ?? $a->origen,
                'valor_registrado' => $a->valor_registrado,
                'umbral_aplicado' => $a->umbral_aplicado,
                'area' => $a->area ?? 'Mina Subterránea',
                'fecha' => ($a->ultima_medicion_en ?? $a->fecha_alerta)->toIso8601String(),
                'fuente' => 'alertas',
            ]);
        }

        // Ordenar por fecha descendente
        $alertas = $alertas->sortByDesc('fecha')->values();

        // Panel de campana: últimas 8 alertas (activas y resueltas recientes)
        $recientes = Alerta::orderByRaw("CASE WHEN estado = 'activa' THEN 0 ELSE 1 END")
            ->orderByDesc('fecha_alerta')
            ->limit(8)
            ->get()
            ->map(function ($a) {
                return [
                    'id' => $a->id,
                    'tipo' => $a->tipo,
                    'nivel' => $a->nivel,
                    'estado' => $a->estado ?? 'activa',
                    'leida' => (bool) $a->leida,
                    'mensaje' => $a->mensaje,
                    'origen' => $a->origen,
                    'sensor_nombre' => $a->sensor_nombre ?? $a->origen,
                    'area' => $a->area ?? 'Mina Subterránea',
                    'fecha' => ($a->ultima_medicion_en ?? $a->fecha_alerta)->toIso8601String(),
                ];
            })->values();

        $noLeidasCount = Alerta::activas()->where('leida', false)->count();
        $activasCount = Alerta::activas()->count();

        return response()->json([
            'alertas' => $alertas,
            'recientes' => $recientes,
            'hay_nuevas' => $alertas->isNotEmpty(),
            'no_leidas_count' => $noLeidasCount,
            'activas_count' => $activasCount,
            'ultimo_id' => Alerta::max('id') ?? 0,
        ]);
    }

    public function marcarLeidas()
    {
        Alerta::where('leida', false)->update(['leida' => true]);

        return response()->json(['success' => true]);
    }
}
