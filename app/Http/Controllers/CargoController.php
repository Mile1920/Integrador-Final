<?php

namespace App\Http\Controllers;

use App\Models\Cargo;
use App\Support\Orden;
use App\Support\TableQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class CargoController extends Controller
{
    /**
     * Opciones de orden permitidas (lista blanca) para el listado de cargos.
     */
    private const ORDENES = [
        'nombre_asc'  => [['activo', 'desc'], ['nombre', 'asc']],
        'nombre_desc' => [['activo', 'desc'], ['nombre', 'desc']],
        'recientes'   => [['activo', 'desc'], ['id', 'desc']],
        'antiguos'    => [['activo', 'desc'], ['id', 'asc']],
        'id_asc'      => [['id', 'asc']],
        'id_desc'     => [['id', 'desc']],
        'tipo_asc'    => [['tipo', 'asc'], ['nombre', 'asc']],
        'tipo_desc'   => [['tipo', 'desc'], ['nombre', 'asc']],
        'tipo'        => [['activo', 'desc'], ['tipo', 'asc'], ['nombre', 'asc']],
        'estado_desc' => [['activo', 'desc'], ['nombre', 'asc']],
        'estado_asc'  => [['activo', 'asc'], ['nombre', 'asc']],
        'estado'      => [['activo', 'desc'], ['nombre', 'asc']],
        'fecha_desc'  => [['created_at', 'desc'], ['id', 'desc']],
        'fecha_asc'   => [['created_at', 'asc'], ['id', 'asc']],
    ];

    public function index(Request $request)
    {
        $query = Cargo::query();

        // Búsqueda por nombre o descripción (insensible a mayúsculas, incluso con acentos)
        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $pattern = '%' . mb_strtolower($q, 'UTF-8') . '%';
            $query->where(function ($sub) use ($pattern) {
                $sub->whereRaw('LOWER(nombre) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(COALESCE(descripcion, \'\')) LIKE ?', [$pattern]);
            });
        }

        // Filtro por tipo (mina, mantenimiento, administrativo)
        if ($request->filled('tipo')) {
            $query->where('tipo', $request->input('tipo'));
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
        $cargos = $query->paginate(TableQuery::perPage($request))->withQueryString();
        $suggestions = Cargo::orderBy('nombre')->pluck('nombre')->toArray();

        return view('cargos.index', compact('cargos', 'suggestions', 'currentOrden'));
    }

    public function create()
    {
        return view('cargos.create');
    }

    public function store(Request $request)
    {
        $request->merge([
            'nombre' => $request->filled('nombre') ? trim($request->input('nombre')) : null,
            'descripcion' => $request->filled('descripcion') ? trim($request->input('descripcion')) : null,
        ]);

        $request->validate([
            'nombre' => 'required|string|min:2|max:150|unique:cargos,nombre',
            'descripcion' => 'nullable|string|max:500',
            'tipo' => 'required|in:mina,mantenimiento,administrativo',
        ], [
            'nombre.required' => 'El nombre del cargo es obligatorio.',
            'nombre.min' => 'El nombre del cargo debe tener al menos 2 caracteres.',
            'nombre.unique' => 'Ya existe un cargo registrado con este nombre.',
            'nombre.max' => 'El nombre del cargo no debe superar los 150 caracteres.',
            'tipo.required' => 'Debes seleccionar el tipo de cargo.',
            'tipo.in' => 'El tipo de cargo seleccionado no es válido.',
            'descripcion.max' => 'La descripción no debe superar los 500 caracteres.',
        ]);

        try {
            DB::beginTransaction();
            
            $cargo = Cargo::create([
                'nombre' => $request->nombre,
                'descripcion' => $request->descripcion,
                'tipo' => $request->tipo,
                'activo' => true,
            ]);
            
            DB::commit();
            
            Log::info("Cargo creado: {$cargo->nombre} (ID: {$cargo->id})");
            return redirect()->route('cargos.index')->with('success', 'Cargo creado con éxito');
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error al crear cargo: " . $e->getMessage(), [
                'request' => $request->except(['_token'])
            ]);
            return redirect()->back()->withInput()->with('error', 'Error al crear el cargo. Verifica que el nombre no esté duplicado e intenta nuevamente.');
        }
    }

    public function show(Cargo $cargo)
    {
        return view('cargos.show', compact('cargo'));
    }

    public function edit(Cargo $cargo)
    {
        return view('cargos.edit', compact('cargo'));
    }

    public function update(Request $request, Cargo $cargo)
    {
        $request->merge([
            'nombre' => $request->filled('nombre') ? trim($request->input('nombre')) : null,
            'descripcion' => $request->filled('descripcion') ? trim($request->input('descripcion')) : null,
        ]);

        $request->validate([
            'nombre' => 'required|string|min:2|max:150|unique:cargos,nombre,' . $cargo->id,
            'descripcion' => 'nullable|string|max:500',
            'tipo' => 'required|in:mina,mantenimiento,administrativo',
        ], [
            'nombre.required' => 'El nombre del cargo es obligatorio.',
            'nombre.min' => 'El nombre del cargo debe tener al menos 2 caracteres.',
            'nombre.unique' => 'Ya existe otro cargo registrado con este nombre.',
            'nombre.max' => 'El nombre del cargo no debe superar los 150 caracteres.',
            'tipo.required' => 'Debes seleccionar el tipo de cargo.',
            'tipo.in' => 'El tipo de cargo seleccionado no es válido.',
            'descripcion.max' => 'La descripción no debe superar los 500 caracteres.',
        ]);

        try {
            DB::beginTransaction();
            
            $cargo->update([
                'nombre' => $request->nombre,
                'descripcion' => $request->descripcion,
                'tipo' => $request->tipo,
            ]);
            
            DB::commit();
            
            Log::info("Cargo actualizado: {$cargo->nombre} (ID: {$cargo->id})");
            return redirect()->route('cargos.index')->with('success', 'Cargo actualizado con éxito');
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error al actualizar cargo: " . $e->getMessage(), [
                'cargo_id' => $cargo->id
            ]);
            return redirect()->back()->withInput()->with('error', 'Error al actualizar el cargo. Verifica que el nombre no esté duplicado e intenta nuevamente.');
        }
    }

    public function destroy(Cargo $cargo)
    {
        $cargo->activo = !$cargo->activo;
        $cargo->save();

        $estado = $cargo->activo ? 'activado' : 'desactivado';
        Log::info("Cargo {$estado}: {$cargo->nombre} (ID: {$cargo->id})");
        return redirect()->route('cargos.index')->with('success', "Cargo {$estado} correctamente");
    }
}
