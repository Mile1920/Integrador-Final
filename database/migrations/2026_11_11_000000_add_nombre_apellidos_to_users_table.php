<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase C: separación de nombre y apellidos en la tabla de usuarios.
 *
 * - Solo AGREGA columnas (no elimina ni renombra nada).
 * - Conserva el valor original de "name" como respaldo (no se sobrescribe).
 * - Rellena los nuevos campos a partir del trabajador vinculado (dato real)
 *   y, si no existe vínculo, deriva los apellidos desde el propio "name".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'nombre')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('nombre')->nullable();
                $table->string('ap_paterno')->nullable();
                $table->string('ap_materno')->nullable();
                $table->string('ci')->nullable();
            });
        }

        // 1) Usuarios vinculados a un trabajador: heredar datos ya separados.
        $trabajadores = DB::table('trabajadors')
            ->whereNotNull('user_id')
            ->get(['user_id', 'nombre', 'ap_paterno', 'ap_materno', 'ci']);

        foreach ($trabajadores as $t) {
            DB::table('users')
                ->where('id', $t->user_id)
                ->update([
                    'nombre' => $t->nombre,
                    'ap_paterno' => $t->ap_paterno,
                    'ap_materno' => $t->ap_materno,
                    'ci' => $t->ci,
                ]);
        }

        // 2) Usuarios sin trabajador vinculado: derivar desde "name" sin borrarlo.
        $usuarios = DB::table('users')->whereNull('nombre')->get(['id', 'name']);

        foreach ($usuarios as $u) {
            $partes = preg_split('/\s+/', trim((string) $u->name), -1, PREG_SPLIT_NO_EMPTY);
            if (empty($partes)) {
                continue;
            }

            $nombre = array_shift($partes);
            $apPaterno = null;
            $apMaterno = null;

            if (count($partes) === 1) {
                $apPaterno = $partes[0];
            } elseif (count($partes) >= 2) {
                $apMaterno = array_pop($partes);
                $apPaterno = implode(' ', $partes);
            }

            DB::table('users')->where('id', $u->id)->update([
                'nombre' => $nombre,
                'ap_paterno' => $apPaterno,
                'ap_materno' => $apMaterno,
            ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'nombre')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn(['nombre', 'ap_paterno', 'ap_materno', 'ci']);
            });
        }
    }
};
