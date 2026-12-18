<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Support\TableQuery;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'accion' => 'nullable|string|max:100',
            'tabla' => 'nullable|string|max:50',
            'busqueda' => 'nullable|string|max:200',
            'desde' => 'nullable|date',
            'hasta' => 'nullable|date|after_or_equal:desde',
        ]);

        $query = Auditoria::with(['usuario.trabajador'])
            ->leftJoin('users', 'auditoria.Id_Usuario', '=', 'users.id')
            ->select('auditoria.*');

        if ($request->filled('accion')) {
            $query->where('auditoria.Accion', $request->accion);
        }
        if ($request->filled('tabla')) {
            $tablaPattern = '%' . mb_strtolower(trim($request->tabla), 'UTF-8') . '%';
            $query->whereRaw('LOWER(auditoria."Tabla_Afectada") LIKE ?', [$tablaPattern]);
        }
        if ($request->filled('busqueda')) {
            $qPattern = '%' . mb_strtolower(trim($request->busqueda), 'UTF-8') . '%';
            $query->where(function ($w) use ($qPattern) {
                $w->whereRaw('LOWER(COALESCE(auditoria."Detalle", \'\')) LIKE ?', [$qPattern])
                  ->orWhereRaw('LOWER(COALESCE(auditoria."IP_Origen", \'\')) LIKE ?', [$qPattern])
                  ->orWhereRaw('LOWER(COALESCE(users.nombre, users.name, \'\')) LIKE ?', [$qPattern])
                  ->orWhereRaw('LOWER(COALESCE(users.ap_paterno, \'\')) LIKE ?', [$qPattern])
                  ->orWhereRaw('LOWER(COALESCE(users.ap_materno, \'\')) LIKE ?', [$qPattern])
                  ->orWhereRaw('LOWER(COALESCE(users.ci, \'\')) LIKE ?', [$qPattern]);
            });
        }
        if ($request->filled('desde')) {
            $query->whereDate('auditoria.Fecha', '>=', $request->desde);
        }
        if ($request->filled('hasta')) {
            $query->whereDate('auditoria.Fecha', '<=', $request->hasta);
        }

        $sort = TableQuery::sort($request, [
            'Id_Auditoria' => 'auditoria.Id_Auditoria',
            'Fecha' => 'auditoria.Fecha',
            'Accion' => 'auditoria.Accion',
            'Tabla_Afectada' => 'auditoria.Tabla_Afectada',
            'Id_Registro' => 'auditoria.Id_Registro',
            'IP_Origen' => 'auditoria.IP_Origen',
            'nombre' => 'raw:COALESCE(users.nombre, users.name)',
            'ap_paterno' => 'users.ap_paterno',
            'ap_materno' => 'users.ap_materno',
            'ci' => 'users.ci',
        ], 'Fecha', 'desc');

        TableQuery::applySort($query, $sort, 'auditoria.Id_Auditoria', 'desc');

        $logs = $query->paginate(TableQuery::perPage($request))->withQueryString();

        $acciones = Auditoria::select('Accion')->distinct()->orderBy('Accion')->pluck('Accion');
        $tablas = Auditoria::select('Tabla_Afectada')->distinct()->orderBy('Tabla_Afectada')->pluck('Tabla_Afectada');

        return view('auditoria.index', compact('logs', 'acciones', 'tablas', 'sort'));
    }

    public function show($id)
    {
        $log = Auditoria::with('usuario.trabajador')->findOrFail($id);
        return view('auditoria.show', compact('log'));
    }

    public function limpiar()
    {
        $limite = now()->subMonths(3);
        $eliminados = Auditoria::where('Fecha', '<', $limite)->delete();

        return redirect()->route('auditoria.index')
            ->with('success', "Logs anteriores a 3 meses eliminados: {$eliminados} registros");
    }
}
