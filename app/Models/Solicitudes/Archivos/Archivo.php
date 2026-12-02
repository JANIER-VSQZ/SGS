<?php

namespace App\Models\Solicitudes\Archivos;

use App\Enums\Solicitudes\TipoAlmacenamiento;
use App\Models\User;
use Database\Factories\Solicitudes\Archivos\ArchivoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property TipoAlmacenamiento|null $tipo_almacenamiento */
#[Fillable(['nombre_original', 'tipo_almacenamiento', 'proveedor', 'url_externa', 'descripcion'])]
#[Hidden(['nombre_original', 'ruta_archivo', 'disco', 'url_externa', 'hash_sha256'])]
class Archivo extends Model
{
    /** @use HasFactory<ArchivoFactory> */
    use HasFactory;

    protected $table = 'archivos';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tipo_almacenamiento' => TipoAlmacenamiento::class,
            'tamano_bytes' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function autorCarga(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subido_por');
    }

    /** @return HasMany<IniciativaArchivo, $this> */
    public function asociacionesIniciativas(): HasMany
    {
        return $this->hasMany(IniciativaArchivo::class, 'archivo_id');
    }

    /** @return HasMany<TrabajoArchivo, $this> */
    public function asociacionesTrabajos(): HasMany
    {
        return $this->hasMany(TrabajoArchivo::class, 'archivo_id');
    }

    /** @return HasMany<EntregableArchivo, $this> */
    public function asociacionesEntregables(): HasMany
    {
        return $this->hasMany(EntregableArchivo::class, 'archivo_id');
    }

    /** @return HasMany<RecursoComunicacional, $this> */
    public function recursos(): HasMany
    {
        return $this->hasMany(RecursoComunicacional::class, 'archivo_id');
    }

    /** @param Builder<static> $query */
    public function scopeAdministrados(Builder $query): void
    {
        $query->where($query->qualifyColumn('tipo_almacenamiento'), TipoAlmacenamiento::ADMINISTRADO->value);
    }

    /** @param Builder<static> $query */
    public function scopeExternos(Builder $query): void
    {
        $query->where($query->qualifyColumn('tipo_almacenamiento'), TipoAlmacenamiento::ENLACE_EXTERNO->value);
    }

    public function esArchivoExterno(): bool
    {
        return $this->tipo_almacenamiento === TipoAlmacenamiento::ENLACE_EXTERNO;
    }
}
