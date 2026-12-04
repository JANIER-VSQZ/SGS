<?php

namespace App\Models\Solicitudes\Catalogos;

use App\Models\Solicitudes\Archivos\EntregableArchivo;
use App\Models\Solicitudes\Archivos\IniciativaArchivo;
use App\Models\Solicitudes\Archivos\RecursoComunicacional;
use App\Models\Solicitudes\Archivos\TipoServicioUsoArchivo;
use App\Models\Solicitudes\Archivos\TrabajoArchivo;
use App\Models\Solicitudes\Concerns\FiltraPorActivo;
use Database\Factories\Solicitudes\Catalogos\UsoArchivoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nombre', 'codigo', 'activo'])]
class UsoArchivo extends Model
{
    use FiltraPorActivo;

    /** @use HasFactory<UsoArchivoFactory> */
    use HasFactory;

    protected $table = 'usos_archivos';

    protected $attributes = [
        'activo' => true,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    /** @return HasMany<TipoServicioUsoArchivo, $this> */
    public function requisitosArchivos(): HasMany
    {
        return $this->hasMany(TipoServicioUsoArchivo::class, 'uso_archivo_id');
    }

    /** @return HasMany<IniciativaArchivo, $this> */
    public function asociacionesIniciativas(): HasMany
    {
        return $this->hasMany(IniciativaArchivo::class, 'uso_archivo_id');
    }

    /** @return HasMany<TrabajoArchivo, $this> */
    public function asociacionesTrabajos(): HasMany
    {
        return $this->hasMany(TrabajoArchivo::class, 'uso_archivo_id');
    }

    /** @return HasMany<EntregableArchivo, $this> */
    public function asociacionesEntregables(): HasMany
    {
        return $this->hasMany(EntregableArchivo::class, 'uso_archivo_id');
    }

    /** @return HasMany<RecursoComunicacional, $this> */
    public function recursos(): HasMany
    {
        return $this->hasMany(RecursoComunicacional::class, 'uso_archivo_id');
    }
}
