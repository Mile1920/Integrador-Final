<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'nombre',
        'ap_paterno',
        'ap_materno',
        'email',
        'password',
        'ci',
        'telefono',
        'cargo',
        'area',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function trabajador(): HasOne
    {
        return $this->hasOne(Trabajador::class, 'user_id');
    }

    public function areaAsignada(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'area');
    }

    /**
     * Nombre completo para mostrar: usa los campos separados si existen
     * y, en su defecto, el campo "name" original (respaldo).
     */
    public function getNombreCompletoAttribute(): string
    {
        $partes = array_filter([
            $this->nombre,
            $this->ap_paterno,
            $this->ap_materno,
        ], fn ($valor) => trim((string) $valor) !== '');

        if (!empty($partes)) {
            return trim(preg_replace('/\s+/', ' ', implode(' ', $partes)));
        }

        return (string) $this->name;
    }

    /**
     * Apellidos separados (paterno + materno).
     */
    public function getApellidosAttribute(): string
    {
        return trim(preg_replace('/\s+/', ' ', ($this->ap_paterno ?? '') . ' ' . ($this->ap_materno ?? '')));
    }
}