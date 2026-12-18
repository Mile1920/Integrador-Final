<?php

namespace App\Http\Controllers;

use App\Models\Trabajador;
use App\Models\Area;
use App\Models\Cargo;
use App\Models\User;
use App\Models\Ingreso;
use App\Models\Incidente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Mail\CredencialesTrabajadorMail;
use App\Support\Orden;
use App\Support\TableQuery;
use Spatie\Permission\Models\Role;

class TrabajadorController extends Controller
{
    /**
     * Opciones de orden permitidas (lista blanca) para el listado de trabajadores.
     * Formato: clave => [ [columna, dirección], ... ].
     *
     * El CI se guarda como texto (puede incluir complemento, ej. 8360821-1A),
     * por lo que se ordena por longitud y luego por valor para respetar el
     * orden numérico cuando todos son solo dígitos.
     */
    private static function ordenes(): array
    {
        return [
            'recientes'       => [['activo', 'desc'], ['id', 'desc']],
            'antiguos'        => [['activo', 'desc'], ['id', 'asc']],
            'id_asc'          => [['id', 'asc']],
            'id_desc'         => [['id', 'desc']],
            'nombre_asc'      => [['activo', 'desc'], ['nombre', 'asc'], ['ap_paterno', 'asc']],
            'nombre_desc'     => [['activo', 'desc'], ['nombre', 'desc'], ['ap_paterno', 'desc']],
            'apellidos_asc'   => [['activo', 'desc'], ['ap_paterno', 'asc'], ['ap_materno', 'asc'], ['nombre', 'asc']],
            'apellidos_desc'  => [['activo', 'desc'], ['ap_paterno', 'desc'], ['ap_materno', 'desc'], ['nombre', 'desc']],
            'ap_paterno_asc'  => [['activo', 'desc'], ['ap_paterno', 'asc'], ['ap_materno', 'asc'], ['nombre', 'asc']],
            'ap_paterno_desc' => [['activo', 'desc'], ['ap_paterno', 'desc'], ['ap_materno', 'desc'], ['nombre', 'desc']],
            'ap_materno_asc'  => [['activo', 'desc'], ['ap_materno', 'asc'], ['ap_paterno', 'asc'], ['nombre', 'asc']],
            'ap_materno_desc' => [['activo', 'desc'], ['ap_materno', 'desc'], ['ap_paterno', 'desc'], ['nombre', 'desc']],
            'ci_asc'          => [['activo', 'desc'], [DB::raw('LENGTH(ci)'), 'asc'], ['ci', 'asc']],
            'ci_desc'         => [['activo', 'desc'], [DB::raw('LENGTH(ci)'), 'desc'], ['ci', 'desc']],
            'fecha'           => [['activo', 'desc'], ['created_at', 'desc']],
            'fecha_desc'      => [['created_at', 'desc'], ['id', 'desc']],
            'fecha_asc'       => [['created_at', 'asc'], ['id', 'asc']],
            'estado'          => [['activo', 'desc'], ['ap_paterno', 'asc'], ['nombre', 'asc']],
            'estado_asc'      => [['activo', 'asc'], ['ap_paterno', 'asc'], ['nombre', 'asc']],
            'estado_desc'     => [['activo', 'desc'], ['ap_paterno', 'asc'], ['nombre', 'asc']],
        ];
    }

    public function index()
    {
        $request = request();

        $query = Trabajador::with(['area', 'cargo']);

        // Si el usuario es administrador de area (y no administrador principal), limitar a su área
        $user = auth()->user();
        if ($user && $user->hasRole('administrador-area') && !$user->hasRole('administrador-principal')) {
            if ($user->trabajador && $user->trabajador->area_id) {
                $query->where('area_id', $user->trabajador->area_id);
            }
        }

        // Filtros de búsqueda insensibles a mayúsculas/minúsculas, con espacios y área relacionada
        if ($request->filled('q')) {
            TableQuery::applySearch(
                $query,
                $request->input('q'),
                ['nombre', 'ap_paterno', 'ap_materno', 'ci', 'email', 'celular', 'pin', 'n_ficha'],
                [
                    "nombre || ' ' || ap_paterno || ' ' || COALESCE(ap_materno, '')",
                    "ap_paterno || ' ' || COALESCE(ap_materno, '') || ' ' || nombre",
                ],
                ['area' => ['nombre', 'nivel']]
            );
        }

        if ($request->filled('cargo_id')) {
            $query->where('cargo_id', $request->input('cargo_id'));
        }

        if ($request->filled('area_id')) {
            $query->where('area_id', $request->input('area_id'));
        }

        if ($request->filled('estado')) {
            if ($request->input('estado') === 'activo') {
                $query->where('activo', true);
            } elseif ($request->input('estado') === 'inactivo') {
                $query->where('activo', false);
            }
        }

        // Ordenar por nombre completo (ap_paterno ap_materno nombre) usando SQL para Postgres
        // Si se solicita exportar a PDF, generar y enviar (intenta usar DomPDF si está disponible)
        if ($request->filled('export') && $request->input('export') === 'pdf') {
            $rows = $query->orderBy('ap_paterno')->orderBy('nombre')->get();

            $filename = 'trabajadores_' . date('Ymd_His') . '.pdf';

            $viewHtml = view('trabajadores.pdf', compact('rows'))->render();

            // Preferir la fachada de Barryvdh\DomPDF si está instalada
            if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($viewHtml)->setPaper('letter');
                return $pdf->download($filename);
            }

            // Si Dompdf está disponible directamente
            if (class_exists(\Dompdf\Dompdf::class)) {
                $dompdf = new \Dompdf\Dompdf();
                $dompdf->loadHtml($viewHtml);
                $dompdf->setPaper('letter');
                $dompdf->render();
                return response($dompdf->output(), 200, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => "attachment; filename=\"{$filename}\"",
                ]);
            }

            // Fallback: enviar HTML (como descarga) y notificar que para PDF real se instale barryvdh/laravel-dompdf
            return response($viewHtml, 200, [
                'Content-Type' => 'text/html',
                'Content-Disposition' => "attachment; filename=\"trabajadores_" . date('Ymd_His') . ".html\"",
            ])->withHeaders(['X-Notice' => 'Para exportar PDF instale barryvdh/laravel-dompdf via composer']);
        }

        // Ordenamiento con lista blanca (seguro frente a inyección SQL)
        $currentOrden = Orden::esValido($request->input('orden'), self::ordenes())
            ? (string) $request->input('orden')
            : 'recientes';
        $query = Orden::aplicar($query, $currentOrden, self::ordenes(), 'recientes');

        $perPage = TableQuery::perPage($request);
        $trabajadores = $query->paginate($perPage)->withQueryString();

        $areas = Area::activo()->get();
        $cargos = Cargo::activo()->get();

        // Suggestions para typeahead (datalist) incluyendo los más recientes primero
        $suggestions = Trabajador::query()
            ->orderBy('id', 'desc')
            ->limit(300)
            ->get(['nombre', 'ap_paterno', 'ap_materno'])
            ->map(fn ($t) => $t->nombre_completo)
            ->toArray();

        return view('trabajadores.index', compact('trabajadores', 'areas', 'cargos', 'suggestions', 'currentOrden'));
    }

    /**
     * Consulta completa del trabajador en modo exclusivamente lectura.
     */
    public function show(Trabajador $trabajador)
    {
        $user = auth()->user();
        if ($user && $user->hasRole('administrador-area') && !$user->hasRole('administrador-principal')) {
            if (!$user->trabajador || (int) $user->trabajador->area_id !== (int) $trabajador->area_id) {
                abort(403, 'No tienes autorización para consultar trabajadores de otra área.');
            }
        }

        $trabajador->load(['area', 'cargo', 'user.roles']);

        $ingresos = $trabajador->ingresos()->with('area')->orderBy('registrado_en', 'desc')->limit(10)->get();
        $incidentes = $trabajador->incidentes()->with('area')->orderByRaw('COALESCE(fecha_reporte, created_at) DESC')->limit(10)->get();
        $solicitudesHerramientas = $trabajador->toolRequests()->with('area')->orderBy('created_at', 'desc')->limit(10)->get();

        $totales = [
            'ingresos' => $trabajador->ingresos()->count(),
            'incidentes' => $trabajador->incidentes()->count(),
            'solicitudes' => $trabajador->toolRequests()->count(),
        ];

        $responsableArea = null;
        if ($trabajador->area_id) {
            $responsableArea = Trabajador::where('area_id', $trabajador->area_id)
                ->where('id', '!=', $trabajador->id)
                ->where('activo', true)
                ->whereHas('user.roles', fn ($q) => $q->where('name', 'administrador-area'))
                ->first();
        }

        return view('trabajadores.show', compact(
            'trabajador',
            'ingresos',
            'incidentes',
            'solicitudesHerramientas',
            'totales',
            'responsableArea'
        ));
    }

    public function create()
    {
        $areas = Area::activo()->get();
        $cargos = Cargo::activo()->get();
        return view('trabajadores.create', compact('areas', 'cargos'));
    }

    public function store(Request $request)
    {
        // Normalizar espacios y campos opcionales vacíos antes de validar
        $request->merge([
            'nombre' => $request->filled('nombre') ? trim($request->input('nombre')) : null,
            'ap_paterno' => $request->filled('ap_paterno') ? trim($request->input('ap_paterno')) : null,
            'ap_materno' => $request->filled('ap_materno') ? trim($request->input('ap_materno')) : null,
            'ci' => $request->filled('ci') ? trim($request->input('ci')) : null,
            'email' => $request->filled('email') ? strtolower(trim($request->input('email'))) : null,
            'celular' => $request->filled('celular') ? trim($request->input('celular')) : null,
            'pin' => $request->filled('pin') ? trim($request->input('pin')) : null,
            'fecha_nacimiento' => $request->filled('fecha_nacimiento') ? trim($request->input('fecha_nacimiento')) : null,
        ]);

        $request->validate([
            'nombre' => ['required', 'string', 'min:2', 'max:255', 'regex:/^[\pL\sáéíóúÁÉÍÓÚñÑüÜ]+$/u'],
            'ap_paterno' => ['required', 'string', 'min:2', 'max:255', 'regex:/^[\pL\sáéíóúÁÉÍÓÚñÑüÜ]+$/u'],
            'ap_materno' => ['nullable', 'string', 'max:255', 'regex:/^[\pL\sáéíóúÁÉÍÓÚñÑüÜ]+$/u'],
            'ci' => ['required', 'string', 'min:5', 'max:20', 'regex:/^[0-9]{5,10}(-[0-9A-Za-z]{1,3})?$/', 'unique:trabajadors,ci'],
            'email' => 'required|email|max:255|unique:trabajadors,email|unique:users,email',
            'celular' => ['nullable', 'string', 'min:6', 'max:20', 'regex:/^[0-9+\s-]{6,20}$/', 'unique:trabajadors,celular'],
            'fecha_nacimiento' => [
                'nullable',
                'date',
                function ($attribute, $value, $fail) {
                    try {
                        $fechaNacimiento = Carbon::parse($value);
                        if ($fechaNacimiento->isFuture()) {
                            $fail('La fecha de nacimiento no puede ser una fecha futura.');
                            return;
                        }
                        if ($fechaNacimiento->age < 18) {
                            $fail('No se puede registrar trabajadores menores de 18 años (edad calculada: ' . $fechaNacimiento->age . ' años). La edad mínima requerida es 18 años.');
                            return;
                        }
                        if ($fechaNacimiento->age > 85) {
                            $fail('Verifica la fecha de nacimiento ingresada (edad calculada: ' . $fechaNacimiento->age . ' años).');
                        }
                    } catch (\Exception $e) {
                        $fail('La fecha de nacimiento proporcionada no es válida.');
                    }
                },
            ],
            'pin' => ['nullable', 'string', 'max:20', 'regex:/^[0-9A-Za-z-]+$/', 'unique:trabajadors,pin'],
            'foto_perfil' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'area_id' => 'required|exists:areas,id',
            'cargo_id' => 'required|exists:cargos,id',
            'rol' => 'required|in:trabajador,tecnico,administrador-area,administrador-principal',
            'turno' => 'required|in:mañana,tarde,noche',
        ], [
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.min' => 'El nombre debe tener al menos 2 caracteres.',
            'nombre.regex' => 'El nombre solo puede contener letras y espacios.',
            'ap_paterno.required' => 'El apellido paterno es obligatorio.',
            'ap_paterno.min' => 'El apellido paterno debe tener al menos 2 caracteres.',
            'ap_paterno.regex' => 'El apellido paterno solo puede contener letras y espacios.',
            'ap_materno.regex' => 'El apellido materno solo puede contener letras y espacios.',
            'ci.required' => 'El Carnet de Identidad (CI) es obligatorio.',
            'ci.min' => 'El Carnet de Identidad (CI) debe tener al menos 5 dígitos.',
            'ci.regex' => 'El Carnet de Identidad (CI) solo permite números (5 a 10 dígitos, o complemento con guion ej: 8360821-1A).',
            'ci.unique' => 'Este Carnet de Identidad (CI) ya está registrado en otro trabajador.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Ingresa un correo electrónico con formato válido.',
            'email.unique' => 'Este correo electrónico ya está registrado en el sistema.',
            'celular.min' => 'El número de celular debe tener al menos 6 dígitos.',
            'celular.regex' => 'El celular solo puede contener números, espacios, + y -.',
            'celular.unique' => 'Este número de celular ya está registrado en otro trabajador.',
            'pin.regex' => 'El PIN / N° de ficha solo permite números y letras sin espacios.',
            'pin.unique' => 'Este PIN / N° de ficha ya está asignado a otro trabajador.',
            'foto_perfil.image' => 'La foto debe ser un archivo de imagen válido.',
            'foto_perfil.mimes' => 'La foto debe ser de formato JPEG, PNG, JPG, GIF o WEBP.',
            'foto_perfil.max' => 'La foto no debe superar los 2 MB.',
            'area_id.required' => 'Debes seleccionar un área de trabajo.',
            'area_id.exists' => 'El área seleccionada no es válida.',
            'cargo_id.required' => 'Debes seleccionar un cargo.',
            'cargo_id.exists' => 'El cargo seleccionado no es válido.',
            'rol.required' => 'Debes seleccionar el rol del usuario.',
            'rol.in' => 'El rol seleccionado no es válido.',
            'turno.required' => 'Debes seleccionar un turno.',
            'turno.in' => 'El turno seleccionado no es válido.',
        ]);

        try {
            DB::beginTransaction();
            
            $data = $request->only([
                'nombre', 'ap_paterno', 'ap_materno', 'ci', 'email', 
                'celular', 'fecha_nacimiento', 'area_id', 'cargo_id', 'turno', 'pin'
            ]);

            // Subir foto si se adjuntó y sincronizar con public/storage
            if ($request->hasFile('foto_perfil')) {
                $path = $request->file('foto_perfil')->store('trabajadores/fotos', 'public');
                $this->sincronizarFotoPublica($path);
                $data['foto_perfil'] = $path;
            }

            $trabajador = Trabajador::create($data + ['activo' => true]);

            $password = Str::random(12);

            $user = User::create([
                'name' => $trabajador->nombre_completo,
                'nombre' => $trabajador->nombre,
                'ap_paterno' => $trabajador->ap_paterno,
                'ap_materno' => $trabajador->ap_materno,
                'ci' => $trabajador->ci,
                'email' => $trabajador->email,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]);

            // Asegurar que el rol exista antes de asignarlo
            $roleName = $request->rol;
            Role::firstOrCreate(
                ['name' => $roleName],
                ['guard_name' => 'web']
            );

            // Asignar el rol al usuario
            $user->assignRole($roleName);
            
            // Limpiar el cache de permisos para que se apliquen inmediatamente
            app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
            $user->refresh();

            // Vincular el usuario creado con el registro del trabajador
            $trabajador->user_id = $user->id;
            $trabajador->save();

            DB::commit();

            // Intentar enviar correo electrónico (fuera de la transacción)
            try {
                Mail::to($trabajador->email)->send(new CredencialesTrabajadorMail($trabajador, $password));
                Log::info("Correo de credenciales enviado a: {$trabajador->email}");
            } catch (\Exception $mailException) {
                Log::warning("No se pudo enviar correo a {$trabajador->email}: " . $mailException->getMessage());
            }

            Log::info("Trabajador creado: {$trabajador->nombre_completo} (ID: {$trabajador->id}) con rol {$request->rol}");

            return redirect()->route('trabajadores.index')
                ->with('success', 'Trabajador registrado correctamente');
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error al crear trabajador: " . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->except(['password'])
            ]);
            return redirect()->back()->withInput()->with('error', 'Ocurrió un error al guardar el trabajador: ' . $e->getMessage());
        }
    }

    public function edit(Trabajador $trabajador)
    {
        $areas = Area::activo()->get();
        $cargos = Cargo::activo()->get();
        return view('trabajadores.edit', compact('trabajador', 'areas', 'cargos'));
    }

    public function update(Request $request, Trabajador $trabajador)
    {
        // Normalizar espacios y campos opcionales vacíos antes de validar
        $request->merge([
            'nombre' => $request->filled('nombre') ? trim($request->input('nombre')) : null,
            'ap_paterno' => $request->filled('ap_paterno') ? trim($request->input('ap_paterno')) : null,
            'ap_materno' => $request->filled('ap_materno') ? trim($request->input('ap_materno')) : null,
            'ci' => $request->filled('ci') ? trim($request->input('ci')) : null,
            'email' => $request->filled('email') ? strtolower(trim($request->input('email'))) : null,
            'celular' => $request->filled('celular') ? trim($request->input('celular')) : null,
            'pin' => $request->filled('pin') ? trim($request->input('pin')) : null,
            'fecha_nacimiento' => $request->filled('fecha_nacimiento') ? trim($request->input('fecha_nacimiento')) : null,
        ]);

        $request->validate([
            'nombre' => ['required', 'string', 'min:2', 'max:255', 'regex:/^[\pL\sáéíóúÁÉÍÓÚñÑüÜ]+$/u'],
            'ap_paterno' => ['required', 'string', 'min:2', 'max:255', 'regex:/^[\pL\sáéíóúÁÉÍÓÚñÑüÜ]+$/u'],
            'ap_materno' => ['nullable', 'string', 'max:255', 'regex:/^[\pL\sáéíóúÁÉÍÓÚñÑüÜ]+$/u'],
            'ci' => ['required', 'string', 'min:5', 'max:20', 'regex:/^[0-9]{5,10}(-[0-9A-Za-z]{1,3})?$/', 'unique:trabajadors,ci,' . $trabajador->id],
            'email' => 'required|email|max:255|unique:trabajadors,email,' . $trabajador->id . '|unique:users,email,' . ($trabajador->user_id ?? 'null'),
            'celular' => ['nullable', 'string', 'min:6', 'max:20', 'regex:/^[0-9+\s-]{6,20}$/', 'unique:trabajadors,celular,' . $trabajador->id],
            'fecha_nacimiento' => [
                'nullable',
                'date',
                function ($attribute, $value, $fail) {
                    try {
                        $fechaNacimiento = Carbon::parse($value);
                        if ($fechaNacimiento->isFuture()) {
                            $fail('La fecha de nacimiento no puede ser una fecha futura.');
                            return;
                        }
                        if ($fechaNacimiento->age < 18) {
                            $fail('No se puede registrar trabajadores menores de 18 años (edad calculada: ' . $fechaNacimiento->age . ' años). La edad mínima requerida es 18 años.');
                            return;
                        }
                        if ($fechaNacimiento->age > 85) {
                            $fail('Verifica la fecha de nacimiento ingresada (edad calculada: ' . $fechaNacimiento->age . ' años).');
                        }
                    } catch (\Exception $e) {
                        $fail('La fecha de nacimiento proporcionada no es válida.');
                    }
                },
            ],
            'pin' => ['nullable', 'string', 'max:20', 'regex:/^[0-9A-Za-z-]+$/', 'unique:trabajadors,pin,' . $trabajador->id],
            'foto_perfil' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'area_id' => 'required|exists:areas,id',
            'cargo_id' => 'required|exists:cargos,id',
            'turno' => 'required|in:mañana,tarde,noche',
        ], [
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.min' => 'El nombre debe tener al menos 2 caracteres.',
            'nombre.regex' => 'El nombre solo puede contener letras y espacios.',
            'ap_paterno.required' => 'El apellido paterno es obligatorio.',
            'ap_paterno.min' => 'El apellido paterno debe tener al menos 2 caracteres.',
            'ap_paterno.regex' => 'El apellido paterno solo puede contener letras y espacios.',
            'ap_materno.regex' => 'El apellido materno solo puede contener letras y espacios.',
            'ci.required' => 'El Carnet de Identidad (CI) es obligatorio.',
            'ci.min' => 'El Carnet de Identidad (CI) debe tener al menos 5 dígitos.',
            'ci.regex' => 'El Carnet de Identidad (CI) solo permite números (5 a 10 dígitos, o complemento con guion ej: 8360821-1A).',
            'ci.unique' => 'Este Carnet de Identidad (CI) ya está registrado en otro trabajador.',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Ingresa un correo electrónico con formato válido.',
            'email.unique' => 'Este correo electrónico ya está registrado en el sistema.',
            'celular.min' => 'El número de celular debe tener al menos 6 dígitos.',
            'celular.regex' => 'El celular solo puede contener números, espacios, + y -.',
            'celular.unique' => 'Este número de celular ya está registrado en otro trabajador.',
            'pin.regex' => 'El PIN / N° de ficha solo permite números y letras sin espacios.',
            'pin.unique' => 'Este PIN / N° de ficha ya está asignado a otro trabajador.',
            'foto_perfil.image' => 'La foto debe ser un archivo de imagen válido.',
            'foto_perfil.mimes' => 'La foto debe ser de formato JPEG, PNG, JPG, GIF o WEBP.',
            'foto_perfil.max' => 'La foto no debe superar los 2 MB.',
            'area_id.required' => 'Debes seleccionar un área de trabajo.',
            'area_id.exists' => 'El área seleccionada no es válida.',
            'cargo_id.required' => 'Debes seleccionar un cargo.',
            'cargo_id.exists' => 'El cargo seleccionado no es válido.',
            'turno.required' => 'Debes seleccionar un turno.',
            'turno.in' => 'El turno seleccionado no es válido.',
        ]);

        try {
            DB::beginTransaction();

            $data = $request->only([
                'nombre', 'ap_paterno', 'ap_materno', 'ci', 'email',
                'celular', 'fecha_nacimiento', 'area_id', 'cargo_id', 'turno', 'pin'
            ]);

            if ($request->hasFile('foto_perfil')) {
                $path = $request->file('foto_perfil')->store('trabajadores/fotos', 'public');
                $this->sincronizarFotoPublica($path);
                $data['foto_perfil'] = $path;
            }

            $trabajador->update($data);

            // Sincronizar nombre y correo con el usuario vinculado si existe
            if ($trabajador->user) {
                $trabajador->user->update([
                    'name' => $trabajador->nombre_completo,
                    'nombre' => $trabajador->nombre,
                    'ap_paterno' => $trabajador->ap_paterno,
                    'ap_materno' => $trabajador->ap_materno,
                    'ci' => $trabajador->ci,
                    'email' => $trabajador->email,
                ]);
            }

            DB::commit();
            
            Log::info("Trabajador actualizado: {$trabajador->nombre_completo} (ID: {$trabajador->id})");

            return redirect()->route('trabajadores.index')->with('success', 'Trabajador actualizado correctamente');
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error al actualizar trabajador: " . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'No se pudo actualizar el trabajador: ' . $e->getMessage());
        }
    }

    /**
     * Garantiza que la foto guardada en storage/app/public esté disponible en public/storage
     * incluso cuando en Windows public/storage es un directorio físico y no un enlace simbólico.
     */
    private function sincronizarFotoPublica(string $relativePath): void
    {
        try {
            $source = storage_path('app/public/' . ltrim($relativePath, '/\\'));
            $target = public_path('storage/' . ltrim($relativePath, '/\\'));
            if (is_file($source) && !is_link(public_path('storage'))) {
                $targetDir = dirname($target);
                if (!is_dir($targetDir)) {
                    @mkdir($targetDir, 0755, true);
                }
                @copy($source, $target);
            }
        } catch (\Throwable $e) {
            Log::warning('No se pudo sincronizar foto en public/storage: ' . $e->getMessage());
        }
    }

    public function destroy(Trabajador $trabajador)
    {
        $trabajador->activo = !$trabajador->activo;
        $trabajador->save();

        $estado = $trabajador->activo ? 'reactivado' : 'desactivado';
        
        Log::info("Trabajador {$estado}: {$trabajador->nombre_completo} (ID: {$trabajador->id})");

        return redirect()->route('trabajadores.index')->with('success', "Trabajador {$estado} correctamente");
    }

    // Registrar ingreso manual desde UI (o check-in)
    public function registrarIngreso(Request $request, Trabajador $trabajador)
    {
        $request->validate([
            'area_id' => 'nullable|exists:areas,id',
            'observacion' => 'nullable|string|max:200',
        ]);

        // Si no se proporciona area_id, usar el área del trabajador
        $areaId = $request->input('area_id') ?: $trabajador->area_id;

        $ingresosCount = Ingreso::where('trabajador_id', $trabajador->id)->where('tipo', 'ingreso')->count();
        $salidasCount = Ingreso::where('trabajador_id', $trabajador->id)->where('tipo', 'salida')->count();

        if ($ingresosCount > $salidasCount) {
            $message = 'El trabajador ya tiene un ingreso registrado sin una salida previa.';
            return $request->ajax()
                ? response()->json(['success' => false, 'message' => $message], 422)
                : redirect()->back()->with('error', $message);
        }

        $turnoActual = $this->determinarTurno();
        $trabajador->turno = $turnoActual;
        $trabajador->save();

        try {
            Ingreso::create([
                'trabajador_id' => $trabajador->id,
                'area_id' => $areaId,
                'observacion' => $request->input('observacion'),
                'tipo' => 'ingreso',
                'registrado_en' => now(),
            ]);

            Log::info("Ingreso registrado para trabajador ID {$trabajador->id} en turno {$turnoActual} por un administrador.");
            $message = 'Ingreso registrado correctamente. Turno: ' . ucfirst($turnoActual);

            return $request->ajax()
                ? response()->json(['success' => true, 'message' => $message])
                : redirect()->route('dashboard')->with('success', $message);

        } catch (\Exception $e) {
            Log::error("Error al registrar ingreso para trabajador ID {$trabajador->id}: " . $e->getMessage());
            $message = 'Ocurrió un error inesperado al registrar el ingreso.';

            return $request->ajax()
                ? response()->json(['success' => false, 'message' => $message], 500)
                : redirect()->back()->with('error', $message);
        }
    }

    // Registrar salida manual (check-out)
    public function registrarSalida(Request $request, Trabajador $trabajador)
    {
        $request->validate([
            'area_id' => 'nullable|exists:areas,id',
            'observacion' => 'nullable|string|max:200',
        ]);

        // Si no se proporciona area_id, usar el área del trabajador
        $areaId = $request->input('area_id') ?: $trabajador->area_id;

        $ultimoRegistro = Ingreso::where('trabajador_id', $trabajador->id)->latest('registrado_en')->first();

        if (!$ultimoRegistro || $ultimoRegistro->tipo !== 'ingreso') {
            $message = 'El trabajador no tiene un ingreso activo para registrar una salida.';
            return $request->ajax()
                ? response()->json(['success' => false, 'message' => $message], 422)
                : redirect()->back()->with('error', $message);
        }

        if ($ultimoRegistro->area_id != $areaId || $ultimoRegistro->observacion != $request->input('observacion')) {
            $areaNombre = $ultimoRegistro->area ? $ultimoRegistro->area->nombre : 'N/A';
            $observacion = $ultimoRegistro->observacion ?? 'N/A';
            $message = "El área y observación de salida deben coincidir con los del ingreso (Área: {$areaNombre}, Observación: {$observacion}).";

            return $request->ajax()
                ? response()->json(['success' => false, 'message' => $message], 422)
                : redirect()->back()->with('error', $message);
        }

        try {
            Ingreso::create([
                'trabajador_id' => $trabajador->id,
                'area_id' => $areaId,
                'observacion' => $request->input('observacion'),
                'tipo' => 'salida',
                'registrado_en' => now(),
            ]);

            Log::info("Salida registrada para trabajador ID {$trabajador->id} por un administrador.");
            $message = 'Salida registrada correctamente para el trabajador.';

            return $request->ajax()
                ? response()->json(['success' => true, 'message' => $message])
                : redirect()->route('dashboard')->with('success', $message);

        } catch (\Exception $e) {
            Log::error("Error al registrar salida para trabajador ID {$trabajador->id}: " . $e->getMessage());
            $message = 'Ocurrió un error inesperado al registrar la salida.';
            
            return $request->ajax()
                ? response()->json(['success' => false, 'message' => $message], 500)
                : redirect()->back()->with('error', $message);
        }
    }

    // Reportar condición / incidente por parte del trabajador
    public function reportarCondicion(Request $request, Trabajador $trabajador)
    {
        $request->validate([
            'descripcion' => 'required|string|max:2000',
            'gravedad' => 'required|in:baja,media,alta,critica',
            'area_id' => 'nullable|exists:areas,id',
        ]);

        try {
            $incidente = \App\Models\Incidente::create([
                'trabajador_id' => $trabajador->id,
                'area_id' => $request->input('area_id'),
                'descripcion' => $request->input('descripcion'),
                'gravedad' => $request->input('gravedad'),
                'estado' => 'pendiente',
                'fecha_reporte' => now(),
            ]);

            Log::info("Incidente reportado ID {$incidente->id} por trabajador ID {$trabajador->id}");

            return redirect()->route('dashboard')->with('success', 'Incidente reportado correctamente');
        } catch (\Exception $e) {
            Log::error('Error al reportar incidente: ' . $e->getMessage());
            return redirect()->back()->with('error', 'No se pudo reportar la condición.');
        }
    }

    // Disparo manual de SOS cuando el sensor no lo detecta
    public function enviarSos(Trabajador $trabajador)
    {
        $abierto = Incidente::where('trabajador_id', $trabajador->id)
            ->whereIn('estado', ['pendiente', 'en_proceso'])
            ->where('descripcion', 'like', 'SOS%')
            ->latest()
            ->first();

        if ($abierto) {
            return back()->with('info', 'Ya existe un SOS abierto para este trabajador.');
        }

        try {
            $incidente = Incidente::create([
                'trabajador_id' => $trabajador->id,
                'area_id' => $trabajador->area_id,
                'descripcion' => 'SOS manual: accidente reportado por supervisor',
                'gravedad' => 'critica',
                'estado' => 'pendiente',
                'fecha_reporte' => now(),
            ]);

            Log::warning("SOS manual generado para trabajador {$trabajador->id} incidente {$incidente->id}");

            return back()->with('success', 'SOS enviado. Se registró un incidente crítico.');
        } catch (\Exception $e) {
            Log::error('Error al generar SOS: ' . $e->getMessage());
            return back()->with('error', 'No se pudo enviar el SOS.');
        }
    }

    // Obtener historial del día para un trabajador
    public function historialHoy(Trabajador $trabajador)
    {
        $historial = Ingreso::with('area')
            ->where('trabajador_id', $trabajador->id)
            ->whereDate('registrado_en', today())
            ->orderBy('registrado_en', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'historial' => $historial
        ]);
    }

    // Función para determinar el turno basado en la hora actual
    private function determinarTurno()
    {
        $hora = now()->hour;
        $minuto = now()->minute;
        $horaDecimal = $hora + ($minuto / 60);

        // Turno 1: 7:00 AM - 4:00 PM (7.0 - 16.0)
        if ($horaDecimal >= 7 && $horaDecimal < 16) {
            return 'mañana';
        }
        // Turno 2: 3:00 PM - 11:59 PM (15.0 - 23.983)
        elseif ($horaDecimal >= 15 && $horaDecimal < 24) {
            return 'tarde';
        }
        // Turno 3: 11:00 PM - 7:00 AM (23.0 - 6.983 + 0.0 - 7.0)
        else {
            return 'noche';
        }
    }

    // Registrar ingreso por el trabajador autenticado (para sí mismo)
    public function registrarMiIngreso(Request $request)
    {
        $user = auth()->user();
        if (!$user || !$user->trabajador) {
            return redirect()->route('login')->with('error', 'No se encontró un perfil de trabajador asociado a tu usuario.');
        }
        
        $trabajador = $user->trabajador;

        $request->validate([
            'area_id' => 'required|exists:areas,id',
            'observacion' => 'nullable|string|max:100',
        ]);

        $ultimoRegistro = Ingreso::where('trabajador_id', $trabajador->id)->latest('registrado_en')->first();

        // Si ya hay un ingreso activo (último registro fue ingreso), no permitir otro
        if ($ultimoRegistro && $ultimoRegistro->tipo === 'ingreso') {
            $message = 'Ya tienes un ingreso activo. Registra tu salida primero.';
            return $request->ajax()
                ? response()->json(['success' => false, 'message' => $message], 422)
                : redirect()->back()->with('error', $message);
        }

        try {
            Ingreso::create([
                'trabajador_id' => $trabajador->id,
                'area_id' => $request->input('area_id'),
                'observacion' => $request->input('observacion'),
                'tipo' => 'ingreso',
                'registrado_en' => now(),
            ]);

            Log::info("[MiIngreso] Trabajador ID {$trabajador->id} registró su ingreso.");
            $message = 'Ingreso registrado correctamente.';

            return $request->ajax()
                ? response()->json(['success' => true, 'message' => $message])
                : redirect()->route('dashboard')->with('success', $message);

        } catch (\Exception $e) {
            Log::error("Error al registrar mi ingreso para trabajador ID {$trabajador->id}: " . $e->getMessage());
            $message = 'Ocurrió un error inesperado al intentar registrar el ingreso.';
            
            return $request->ajax()
                ? response()->json(['success' => false, 'message' => $message], 500)
                : redirect()->back()->with('error', $message);
        }
    }

    // Registrar salida por el trabajador autenticado (para sí mismo)
    public function registrarMiSalida(Request $request)
    {
        $user = auth()->user();
        if (!$user || !$user->trabajador) {
            return redirect()->route('login')->with('error', 'No se encontró un perfil de trabajador asociado a tu usuario.');
        }
        
        $trabajador = $user->trabajador;

        $request->validate([
            'area_id' => 'required|exists:areas,id',
            'observacion' => 'nullable|string|max:100',
        ]);

        $ultimoRegistro = Ingreso::where('trabajador_id', $trabajador->id)->latest('registrado_en')->first();

        // Si no hay registro o el último no fue un ingreso, no se puede registrar salida
        if (!$ultimoRegistro || $ultimoRegistro->tipo !== 'ingreso') {
            $message = 'No tienes un ingreso activo para registrar una salida.';
            return $request->ajax()
                ? response()->json(['success' => false, 'message' => $message], 422)
                : redirect()->back()->with('error', $message);
        }

        // Si el área o observacion no coinciden con el último ingreso
        if ($ultimoRegistro->area_id != $request->input('area_id') || $ultimoRegistro->observacion != $request->input('observacion')) {
            $areaNombre = $ultimoRegistro->area ? $ultimoRegistro->area->nombre : 'N/A';
            $observacion = $ultimoRegistro->observacion ?? 'N/A';
            $message = "El área y observación de salida deben coincidir con los del ingreso (Área: {$areaNombre}, Observación: {$observacion}).";
            
            return $request->ajax()
                ? response()->json(['success' => false, 'message' => $message], 422)
                : redirect()->back()->with('error', $message);
        }

        try {
            Ingreso::create([
                'trabajador_id' => $trabajador->id,
                'area_id' => $request->input('area_id'),
                'observacion' => $request->input('observacion'),
                'tipo' => 'salida',
                'registrado_en' => now(),
            ]);

            Log::info("[MiSalida] Trabajador ID {$trabajador->id} registró su salida.");
            $message = 'Salida registrada correctamente.';

            return $request->ajax()
                ? response()->json(['success' => true, 'message' => $message])
                : redirect()->route('dashboard')->with('success', $message);

        } catch (\Exception $e) {
            Log::error("Error al registrar mi salida para trabajador ID {$trabajador->id}: " . $e->getMessage());
            $message = 'Ocurrió un error inesperado al intentar registrar la salida.';
            
            return $request->ajax()
                ? response()->json(['success' => false, 'message' => $message], 500)
                : redirect()->back()->with('error', $message);
        }
    }

    // Reportar condición por trabajador autenticado
    public function reportarMiCondicion(Request $request)
    {
        $user = auth()->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $trabajador = $user->trabajador;
        if (!$trabajador) {
            return redirect()->back()->with('error', 'No se encontró perfil de trabajador para su usuario.');
        }

        $request->validate([
            'descripcion' => 'required|string|max:2000',
            'gravedad' => 'required|in:baja,media,alta,critica',
            'area_id' => 'nullable|exists:areas,id',
        ]);

        try {
            $incidente = \App\Models\Incidente::create([
                'trabajador_id' => $trabajador->id,
                'area_id' => $request->input('area_id'),
                'descripcion' => $request->input('descripcion'),
                'gravedad' => $request->input('gravedad'),
                'estado' => 'pendiente',
                'fecha_reporte' => now(),
            ]);

            Log::info("[MiReporte] Incidente {$incidente->id} reportado por trabajador {$trabajador->id}");

            return redirect()->route('dashboard')->with('success', 'Incidente reportado correctamente');
        } catch (\Exception $e) {
            Log::error('Error al reportar incidente (mi): ' . $e->getMessage());
            return redirect()->back()->with('error', 'No se pudo reportar la condición.');
        }
    }

    // Mostrar formulario de reporte para el trabajador autenticado
    public function showReportForm()
    {
        $user = auth()->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $trabajador = $user->trabajador;
        if (!$trabajador) {
            return redirect()->back()->with('error', 'No se encontró perfil de trabajador para su usuario.');
        }

        $areas = Area::activo()->get();
        return view('mi.reportar', compact('areas'));
    }

    // Panel personal del trabajador
    public function miDashboard()
    {
        $user = auth()->user();
        if (!$user) return redirect()->route('login');

        $trabajador = $user->trabajador;
        if (!$trabajador) return redirect()->back()->with('error', 'No se encontró perfil de trabajador para su usuario.');

        $areas = Area::activo()->get();
        return view('mi.index', compact('trabajador', 'areas'));
    }

    // Mostrar reportes personales (ingresos/salidas e incidentes)
    public function miReports()
    {
        $user = auth()->user();
        if (!$user) return redirect()->route('login');

        $trabajador = $user->trabajador;
        if (!$trabajador) return redirect()->back()->with('error', 'No se encontró perfil de trabajador para su usuario.');

        $request = request();

        // filtros
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $areaId = $request->input('area_id');
        $type = $request->input('type', 'all'); // all | ingresos | incidentes
        $gravedad = $request->input('gravedad');

        $ingSort = TableQuery::sort($request, [
            'registrado_en' => 'registrado_en',
            'tipo' => 'tipo',
        ], 'registrado_en', 'desc', 'ing_sort', 'ing_dir');

        $incSort = TableQuery::sort($request, [
            'created_at' => 'raw:COALESCE(fecha_reporte, created_at)',
            'gravedad' => 'gravedad',
        ], 'created_at', 'desc', 'inc_sort', 'inc_dir');

        $ingresosQuery = Ingreso::with('area')->where('trabajador_id', $trabajador->id);
        $incidentesQuery = Incidente::with('area')->where('trabajador_id', $trabajador->id);

        if ($dateFrom) {
            try { $ingresosQuery->where('registrado_en', '>=', $dateFrom); } catch (\Exception $e) {}
            try { $incidentesQuery->whereRaw('COALESCE(fecha_reporte, created_at) >= ?', [$dateFrom]); } catch (\Exception $e) {}
        }
        if ($dateTo) {
            try { $ingresosQuery->where('registrado_en', '<=', $dateTo . ' 23:59:59'); } catch (\Exception $e) {}
            try { $incidentesQuery->whereRaw('COALESCE(fecha_reporte, created_at) <= ?', [$dateTo . ' 23:59:59']); } catch (\Exception $e) {}
        }

        // filtro por área (aplica a ingresos e incidentes)
        if ($areaId) {
            try { $ingresosQuery->where('area_id', $areaId); } catch (\Exception $e) {}
            try { $incidentesQuery->where('area_id', $areaId); } catch (\Exception $e) {}
        }

        // filtro por gravedad para incidentes
        if ($gravedad) {
            try { $incidentesQuery->where('gravedad', $gravedad); } catch (\Exception $e) {}
        }

        TableQuery::applySort($ingresosQuery, $ingSort, 'id', 'desc');
        TableQuery::applySort($incidentesQuery, $incSort, 'id', 'desc');

        $ingPerPage = TableQuery::perPage($request, 'ing_per_page');
        $incPerPage = TableQuery::perPage($request, 'inc_per_page');

        // paginadores separados (evitan que la paginación de uno afecte al otro)
        $ingresos = $ingresosQuery->paginate($ingPerPage, ['*'], 'ingresos_page')->withQueryString();
        $incidentes = $incidentesQuery->paginate($incPerPage, ['*'], 'incidentes_page')->withQueryString();

        // Exportar a PDF si se solicita (posibilidad de exportar solo ingresos o solo incidentes)
        if ($request->filled('export') && $request->input('export') === 'pdf') {
            $only = $request->input('only'); // ingresos | incidentes | null
            $rowsIngreso = $ingresosQuery->get();
            $rowsIncidente = $incidentesQuery->get();

            // render view para PDF
            $viewHtml = view('mi.reportes_pdf', compact('trabajador', 'rowsIngreso', 'rowsIncidente', 'dateFrom', 'dateTo', 'only'))->render();

            if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($viewHtml)->setPaper('letter');
                return $pdf->download('mis_reportes_' . date('Ymd_His') . '.pdf');
            }

            if (class_exists(\Dompdf\Dompdf::class)) {
                $dompdf = new \Dompdf\Dompdf();
                $dompdf->loadHtml($viewHtml);
                $dompdf->setPaper('letter');
                $dompdf->render();
                return response($dompdf->output(), 200, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'attachment; filename="mis_reportes_' . date('Ymd_His') . '.pdf"',
                ]);
            }

            return response($viewHtml, 200, [
                'Content-Type' => 'text/html',
                'Content-Disposition' => 'attachment; filename="mis_reportes_' . date('Ymd_His') . '.html"',
            ]);
        }

        // Areas para filtro
        $areas = Area::activo()->get();

        return view('mi.reportes', compact('trabajador', 'ingresos', 'incidentes', 'dateFrom', 'dateTo', 'type', 'areas', 'gravedad', 'areaId', 'ingSort', 'incSort'));
    }

    // Import feature removed per user request

    // Mostrar formulario de ingreso para trabajador autenticado
    public function showIngresoForm()
    {
        $user = auth()->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $trabajador = $user->trabajador;
        if (!$trabajador) {
            return redirect()->back()->with('error', 'No se encontró perfil de trabajador para su usuario.');
        }

        $areas = Area::activo()->get();
        return view('mi.ingreso', compact('areas'));
    }

    // Mostrar formulario de salida para trabajador autenticado
    public function showSalidaForm()
    {
        $user = auth()->user();
        if (!$user) {
            return redirect()->route('login');
        }

        $trabajador = $user->trabajador;
        if (!$trabajador) {
            return redirect()->back()->with('error', 'No se encontró perfil de trabajador para su usuario.');
        }

        $areas = Area::activo()->get();
        return view('mi.salida', compact('areas'));
    }

    public function clasificacion(Request $request)
    {
        $query = Trabajador::with(['area', 'cargo'])->where('activo', true);

        $user = auth()->user();
        if ($user && $user->hasRole('administrador-area') && !$user->hasRole('administrador-principal')) {
            if ($user->trabajador && $user->trabajador->area_id) {
                $query->where('area_id', $user->trabajador->area_id);
            }
        }

        if ($request->filled('q')) {
            TableQuery::applySearch(
                $query,
                $request->input('q'),
                ['nombre', 'ap_paterno', 'ap_materno', 'ci', 'pin', 'n_ficha'],
                [
                    "nombre || ' ' || ap_paterno || ' ' || COALESCE(ap_materno, '')",
                    "ap_paterno || ' ' || COALESCE(ap_materno, '') || ' ' || nombre",
                ],
                ['area' => ['nombre']]
            );
        }

        // Filtros
        if ($request->filled('turno')) {
            $query->where('turno', $request->input('turno'));
        }

        if ($request->filled('cargo_id')) {
            $query->where('cargo_id', $request->input('cargo_id'));
        }

        if ($request->filled('area_id')) {
            $query->where('area_id', $request->input('area_id'));
        }

        if ($request->filled('observacion')) {
            $observacion = $request->input('observacion');
            $query->whereHas('ingresos', function ($q) use ($observacion) {
                $q->where('observacion', $observacion)->where('tipo', 'ingreso');
            });
        }

        $currentOrden = Orden::esValido($request->input('orden'), self::ordenes())
            ? (string) $request->input('orden')
            : 'ap_paterno_asc';
        $query = Orden::aplicar($query, $currentOrden, self::ordenes(), 'ap_paterno_asc');

        $trabajadores = $query->paginate(TableQuery::perPage($request))->withQueryString();

        // Obtener datos para los filtros
        $observaciones = Ingreso::whereNotNull('observacion')
            ->where('observacion', '!=', '')
            ->distinct()
            ->orderBy('observacion')
            ->pluck('observacion');

        $cargos = Cargo::activo()->orderBy('nombre')->get();
        $areas = Area::activo()->orderBy('nombre')->get();

        return view('trabajadores.clasificacion', compact('trabajadores', 'observaciones', 'cargos', 'areas', 'currentOrden'));
    }
}