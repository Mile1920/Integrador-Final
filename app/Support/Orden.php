<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * Ordenamiento seguro mediante lista blanca (whitelist).
 *
 * Evita la inyección SQL porque la columna y la dirección nunca provienen
 * directamente del usuario: solo se aceptan las claves definidas en el mapa.
 */
class Orden
{
    /**
     * Aplica el orden solicitado si existe en la lista blanca; si no, aplica el orden por defecto.
     *
     * Cada elemento del mapa es una lista de pares [columna, dirección]. La columna
     * puede ser un nombre de columna o una expresión (por ejemplo, DB::raw(...)).
     *
     * @param  array<string, array<int, array{0: mixed, 1: string}>>  $mapa
     */
    public static function aplicar(Builder $query, ?string $orden, array $mapa, string $porDefecto): Builder
    {
        $clave = ($orden !== null && isset($mapa[$orden])) ? $orden : $porDefecto;

        foreach ($mapa[$clave] as [$columna, $direccion]) {
            $query->orderBy($columna, $direccion === 'desc' ? 'desc' : 'asc');
        }

        return $query;
    }

    /**
     * Devuelve true si la clave de orden existe en la lista blanca.
     *
     * @param  array<string, mixed>  $mapa
     */
    public static function esValido(?string $orden, array $mapa): bool
    {
        return $orden !== null && isset($mapa[$orden]);
    }
}
