<?php

namespace App\Models;

use App\Traits\General;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Paquete extends Model
{
    use HasFactory, General;

    protected $table = 'paquete';

    protected $fillable = [
        'id_area',
        'descripcion',
        'costo_paquete',
        'status',
        'max_participantes'
    ];

    /** Paquetes que un laboratorio puede inscribir: él, su área y su programa activos, con ensayo activo. */
    public function scopeInscribible($query)
    {
        return $query->active()
            ->whereHas('ensayosAptitud', fn($q) => $q->active())
            ->whereHas('area', fn($q) => $q->active()->whereHas('programa', fn($p) => $p->active()));
    }

    // Relación N:1 con Area
    public function area()
    {
        return $this->belongsTo(Area::class, 'id_area');
    }

    // Relación 1:N con EnsayoAptitud
    public function ensayosAptitud()
    {
        return $this->hasMany(EnsayoAptitud::class, 'id_paquete');
    }


    public function detalleInscripciones()
    {
        return $this->hasMany(DetalleInscripcion::class, 'id_paquete');
    }

    public function tiposLaboratorios()
    {
        return $this->belongsToMany(TipoLaboratorio::class, 'paquete_tipo_laboratorio', 'paquete_id', 'tipo_laboratorio_id')
            ->withTimestamps();
    }
}
