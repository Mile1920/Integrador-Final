<?php

namespace App\Http\Controllers;

use App\Models\ToolRequest;
use App\Models\Area;
use App\Support\TableQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ToolRequestController extends Controller
{
    // Worker submits request
    public function create()
    {
        $areas = Area::orderBy('nombre')->get();
        return view('mi.solicitar', compact('areas'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'herramienta' => 'required|string',
            'cantidad' => 'required|integer|min:1',
            'area_id' => 'nullable|exists:areas,id',
            'observacion' => 'nullable|string',
        ]);

        $data['trabajador_id'] = Auth::user()->trabajador->id ?? null;
        $data['user_id'] = Auth::id();
        ToolRequest::create($data);

        return redirect()->route('dashboard')->with('success','Solicitud enviada');
    }

    // Admin / Técnico view list
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = ToolRequest::with(['trabajador', 'area'])
            ->leftJoin('trabajadors', 'tool_requests.trabajador_id', '=', 'trabajadors.id')
            ->select('tool_requests.*');

        if ($user && $user->hasRole('administrador-area') && !$user->hasRole('administrador-principal')) {
            if ($user->trabajador && $user->trabajador->area_id) {
                $query->where('tool_requests.area_id', $user->trabajador->area_id);
            }
        }

        if ($request->filled('q')) {
            TableQuery::applySearch(
                $query,
                $request->input('q'),
                [
                    'tool_requests.herramienta',
                    'tool_requests.observacion',
                    'trabajadors.nombre',
                    'trabajadors.ap_paterno',
                    'trabajadors.ap_materno',
                    'trabajadors.ci',
                ],
                [
                    "COALESCE(trabajadors.nombre, '') || ' ' || COALESCE(trabajadors.ap_paterno, '') || ' ' || COALESCE(trabajadors.ap_materno, '')",
                ],
                ['area' => ['nombre']]
            );
        }

        if ($request->filled('estado')) {
            $query->where('tool_requests.estado', $request->input('estado'));
        }

        if ($request->filled('area_id')) {
            $query->where('tool_requests.area_id', $request->input('area_id'));
        }

        $sort = TableQuery::sort($request, [
            'id' => 'tool_requests.id',
            'nombre' => 'trabajadors.nombre',
            'ap_paterno' => 'trabajadors.ap_paterno',
            'ap_materno' => 'trabajadors.ap_materno',
            'ci' => 'trabajadors.ci',
            'herramienta' => 'tool_requests.herramienta',
            'cantidad' => 'tool_requests.cantidad',
            'estado' => 'tool_requests.estado',
            'created_at' => 'tool_requests.created_at',
        ], 'created_at', 'desc');

        TableQuery::applySort($query, $sort, 'tool_requests.id', 'desc');

        $solicitudes = $query->paginate(TableQuery::perPage($request))->withQueryString();
        $areas = Area::activo()->orderBy('nombre')->get();

        return view('tool_requests.index', compact('solicitudes', 'areas', 'sort'));
    }

    public function update(Request $request, ToolRequest $toolRequest)
    {
        $data = $request->validate(['estado' => 'required|in:pendiente,aprobado,rechazado']);
        $toolRequest->update($data);
        return back()->with('success','Estado actualizado');
    }
}
