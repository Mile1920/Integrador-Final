<?php

namespace App\Http\Controllers;

use App\Models\Area;
use App\Support\Orden;
use App\Support\TableQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class AreaController extends Controller
{
    /**
     * Opciones de orden permitidas (lista blanca) para el listado de áreas.
     */
    private const ORDENES = [
        'nombre_asc'  => [['activo', 'desc'], ['nombre', 'asc']],
        'nombre_desc' => [['activo', 'desc'], ['nombre', 'desc']],
        'recientes'   => [['activo', 'desc'], ['id', 'desc']],
        'antiguos'    => [['activo', 'desc'], ['id', 'asc']],
        'id_asc'      => [['id', 'asc']],
        'id_desc'     => [['id', 'desc']],
        'nivel_asc'   => [['nivel', 'asc'], ['nombre', 'asc']],
        'nivel_desc'  => [['nivel', 'desc'], ['nombre', 'asc']],
        'nivel'       => [['activo', 'desc'], ['nivel', 'asc'], ['nombre', 'asc']],
        'estado_desc' => [['activo', 'desc'], ['nombre', 'asc']],
        'estado_asc'  => [['activo', 'asc'], ['nombre', 'asc']],
        'estado'      => [['activo', 'desc'], ['nombre', 'asc']],
        'fecha_desc'  => [['created_at', 'desc'], ['id', 'desc']],
        'fecha_asc'   => [['created_at', 'asc'], ['id', 'asc']],
    ];

    public function index(Request $request)
    {
        $user = auth()->user();

        $query = Area::query();

        // Si el usuario es administrador de área, solo mostrar su área
        if ($user && $user->hasRole('administrador-area') && !empty($user->area)) {
            $query->where('id', $user->area);
        }

        // Búsqueda por nombre o nivel (insensible a mayúsculas, incluso con acentos)
        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $pattern = '%' . mb_strtolower($q, 'UTF-8') . '%';
            $query->where(function ($sub) use ($pattern) {
                $sub->whereRaw('LOWER(nombre) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(COALESCE(nivel, \'\')) LIKE ?', [$pattern]);
            });
        }

        // Filtro por nivel específico
        if ($request->filled('nivel')) {
            $query->where('nivel', $request->input('nivel'));
        }

        // Filtro por estado (activo / inactivo)
        if ($request->filled('estado')) {
            $estado = $request->input('estado');
            if ($estado === 'activo' || $estado === '1') {
                $query->where('activo', true);
            } elseif ($estado === 'inactivo' || $estado === '0') {
                $query->where('activo', false);
            }
        }

        $currentOrden = Orden::esValido($request->input('orden'), self::ORDENES)
            ? (string) $request->input('orden')
            : 'nombre_asc';
        $query = Orden::aplicar($query, $currentOrden, self::ORDENES, 'nombre_asc');
        $areas = $query->paginate(TableQuery::perPage($request))->withQueryString();

        // Opciones de filtro para la vista
        $niveles = Area::whereNotNull('nivel')
            ->where('nivel', '!=', '')
            ->distinct()
            ->orderBy('nivel')
            ->pluck('nivel');

        $suggestions = Area::orderBy('nombre')->pluck('nombre')->toArray();

        return view('areas.index', compact('areas', 'niveles', 'suggestions', 'currentOrden'));
    }

    public function create()
    {
        $user = auth()->user();

        // Solo administrador principal puede crear áreas
        if ($user && $user->hasRole('administrador-area')) {
            return redirect()->route('areas.index')->with('error', 'No tiene permisos para crear áreas.');
        }

        return view('areas.create');
    }

    public function store(Request $request)
    {
        $request->merge([
            'nombre' => $request->filled('nombre') ? trim($request->input('nombre')) : null,
            'nivel' => $request->filled('nivel') ? trim($request->input('nivel')) : null,
        ]);

        $request->validate([
            'nombre' => 'required|string|min:2|max:150|unique:areas,nombre',
            'nivel' => 'nullable|string|max:100',
        ], [
            'nombre.required' => 'El nombre del área es obligatorio.',
            'nombre.min' => 'El nombre del área debe tener al menos 2 caracteres.',
            'nombre.unique' => 'Ya existe un área registrada con este nombre.',
            'nombre.max' => 'El nombre del área no debe superar los 150 caracteres.',
            'nivel.max' => 'El nivel no debe superar los 100 caracteres.',
        ]);

        try {
            DB::beginTransaction();
            
            $area = Area::create([
                'nombre' => $request->nombre,
                'nivel' => $request->nivel,
                'activo' => true,
            ]);
            
            DB::commit();
            
            Log::info("Área creada: {$area->nombre} (ID: {$area->id})");
            return redirect()->route('areas.index')->with('success', 'Área creada con éxito');
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error al crear área: " . $e->getMessage(), [
                'request' => $request->except(['_token'])
            ]);
            return redirect()->back()->withInput()->with('error', 'Error al crear el área. Verifica que el nombre no esté duplicado e intenta nuevamente.');
        }
    }

    public function show(Area $area)
    {
        return view('areas.show', compact('area'));
    }

    public function edit(Area $area)
    {
        return view('areas.edit', compact('area'));
    }

    public function update(Request $request, Area $area)
    {
        $request->merge([
            'nombre' => $request->filled('nombre') ? trim($request->input('nombre')) : null,
            'nivel' => $request->filled('nivel') ? trim($request->input('nivel')) : null,
        ]);

        $request->validate([
            'nombre' => 'required|string|min:2|max:150|unique:areas,nombre,' . $area->id,
            'nivel' => 'nullable|string|max:100',
        ], [
            'nombre.required' => 'El nombre del área es obligatorio.',
            'nombre.min' => 'El nombre del área debe tener al menos 2 caracteres.',
            'nombre.unique' => 'Ya existe otra área registrada con este nombre.',
            'nombre.max' => 'El nombre del área no debe superar los 150 caracteres.',
            'nivel.max' => 'El nivel no debe superar los 100 caracteres.',
        ]);

        try {
            DB::beginTransaction();
            
            $area->update([
                'nombre' => $request->nombre,
                'nivel' => $request->nivel,
            ]);
            
            DB::commit();
            
            Log::info("Área actualizada: {$area->nombre} (ID: {$area->id})");
            return redirect()->route('areas.index')->with('success', 'Área actualizada con éxito');
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error al actualizar área: " . $e->getMessage(), [
                'area_id' => $area->id
            ]);
            return redirect()->back()->withInput()->with('error', 'Error al actualizar el área. Verifica que el nombre no esté duplicado e intenta nuevamente.');
        }
    }

    public function destroy(Area $area)
    {
        $area->activo = !$area->activo;
        $area->save();

        $estado = $area->activo ? 'activada' : 'desactivada';
        Log::info("Área {$estado}: {$area->nombre} (ID: {$area->id})");
        return redirect()->route('areas.index')->with('success', "Área {$estado} correctamente");
    }
}
