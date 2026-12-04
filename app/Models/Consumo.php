<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Consumo extends Model
{
    use HasFactory;

    protected $fillable = [
        'estudiante_id',
        'pedido',
        'precio',
        'fecha_consumo',
        'estado',
        'modalidad_entrega',
        'ubicacion_unia',
    ];

    public function estudiante()
    {
        return $this->belongsTo(Estudiante::class);
    }
}