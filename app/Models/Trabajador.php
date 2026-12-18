<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trabajador extends Model
{
    protected $table = 'trabajadors';

    protected $fillable = [
        'nombre',
        'ap_paterno',
        'ap_materno',
        'ci',
        'email',
        'celular',
        'fecha_nacimiento',
        'fecha_ingreso',
        'cargo_id',
        'area_id',
        'user_id',
        'activo',
        'turno',
        'pin',
        'n_ficha',
        'foto_perfil',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'fecha_nacimiento' => 'date',
        'fecha_ingreso' => 'date',
    ];

    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'area_id');
    }

    public function cargo(): BelongsTo
    {
        return $this->belongsTo(Cargo::class, 'cargo_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function ingresos(): HasMany
    {
        return $this->hasMany(Ingreso::class, 'trabajador_id');
    }

    public function incidentes(): HasMany
    {
        return $this->hasMany(Incidente::class, 'trabajador_id');
    }

    public function toolRequests(): HasMany
    {
        return $this->hasMany(ToolRequest::class, 'trabajador_id');
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim("{$this->nombre} {$this->ap_paterno} {$this->ap_materno}");
    }

    // Accessor para calcular la edad del trabajador
    public function getEdadAttribute(): ?int
    {
        if ($this->fecha_nacimiento) {
            return $this->fecha_nacimiento->age;
        }
        return null;
    }

    // Accessor para obtener la URL pública de la foto de perfil garantizando su existencia en public/storage
    public function getFotoUrlAttribute(): string
    {
        $rel = $this->foto_perfil ?: $this->foto;
        if (!$rel) {
            return asset('img/default-avatar.svg');
        }
        $relClean = ltrim($rel, '/\\');
        $publicFile = public_path('storage/' . $relClean);
        $storageFile = storage_path('app/public/' . $relClean);

        if (!is_file($publicFile) && is_file($storageFile)) {
            $dir = dirname($publicFile);
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            @copy($storageFile, $publicFile);
        }

        if (is_file($publicFile)) {
            return asset('storage/' . str_replace('\\', '/', $relClean));
        }

        return asset('img/default-avatar.svg');
    }
}