<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Models\Area;
use App\Models\Incidente;
use App\Support\TableQuery;

class IncidenteController extends Controller
{
    // Listar incidentes (para técnicos/administradores)
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Incidente::with(['trabajador', 'area', 'cerrador'])
            ->leftJoin('trabajadors', 'incidentes.trabajador_id', '=', 'trabajadors.id')
            ->select('incidentes.*');

        if ($user && $user->hasRole('administrador-area') && !$user->hasRole('administrador-principal')) {
            if ($user->trabajador && $user->trabajador->area_id) {
                $query->where('incidentes.area_id', $user->trabajador->area_id);
            }
        }

        if ($request->filled('q')) {
            TableQuery::applySearch(
                $query,
                $request->input('q'),
                [
                    'incidentes.descripcion',
                    'incidentes.estado',
                    'incidentes.gravedad',
                    'trabajadors.nombre',
                    'trabajadors.ap_paterno',
                    'trabajadors.ap_materno',
                    'trabajadors.ci',
                ],
                [
                    "COALESCE(trabajadors.nombre, '') || ' ' || COALESCE(trabajadors.ap_paterno, '') || ' ' || COALESCE(trabajadors.ap_materno, '')",
                    "COALESCE(trabajadors.ap_paterno, '') || ' ' || COALESCE(trabajadors.ap_materno, '') || ' ' || COALESCE(trabajadors.nombre, '')",
                ],
                ['area' => ['nombre']]
            );
        }

        if ($request->filled('estado')) {
            $query->where('incidentes.estado', $request->input('estado'));
        }

        if ($request->filled('gravedad')) {
            $query->where('incidentes.gravedad', $request->input('gravedad'));
        }

        if ($request->filled('area_id')) {
            $query->where('incidentes.area_id', $request->input('area_id'));
        }

        $sort = TableQuery::sort($request, [
            'id' => 'incidentes.id',
            'nombre' => 'trabajadors.nombre',
            'ap_paterno' => 'trabajadors.ap_paterno',
            'ap_materno' => 'trabajadors.ap_materno',
            'ci' => 'trabajadors.ci',
            'gravedad' => 'incidentes.gravedad',
            'estado' => 'incidentes.estado',
            'fecha_reporte' => 'raw:COALESCE(incidentes.fecha_reporte, incidentes.created_at)',
            'created_at' => 'incidentes.created_at',
        ], 'fecha_reporte', 'desc');

        TableQuery::applySort($query, $sort, 'incidentes.id', 'desc');

        $incidentes = $query->paginate(TableQuery::perPage($request))->withQueryString();
        $areas = Area::activo()->orderBy('nombre')->get();

        return view('incidentes.index', compact('incidentes', 'areas', 'sort'));
    }

    // Validar y cambiar estado del incidente
    public function updateEstado(Request $request, Incidente $incidente)
    {
        $request->validate([
            'estado' => 'required|in:pendiente,en_proceso,completado',
            'comentario' => 'nullable|string|max:1000'
        ]);

        try {
            DB::beginTransaction();

            $incidente->estado = $request->estado;

            if ($request->estado === 'completado') {
                $incidente->cerrado_por = Auth::id();
                $incidente->cerrado_en = now();
            } else {
                $incidente->cerrado_por = null;
                $incidente->cerrado_en = null;
            }

            if ($request->filled('comentario')) {
                $incidente->comentario = trim($request->comentario);
            }

            $incidente->save();

            DB::commit();

            Log::info("Estado de incidente ID {$incidente->id} cambiado a {$request->estado} por usuario " . Auth::id());

            return redirect()->back()->with('success', 'Estado del incidente actualizado correctamente');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error cambiando estado del incidente: ' . $e->getMessage(), [
                'incidente_id' => $incidente->id,
                'user_id' => Auth::id()
            ]);
            return redirect()->back()->with('error', 'No se pudo cambiar el estado del incidente. Intenta nuevamente.');
        }
    }
}
