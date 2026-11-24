<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Usuarios extends Model
{
    protected $table = 'usuarios';
    public $timestamps = true;

    protected $fillable = ['nombre', 'correo', 'usuario', 'rol', 'estado'];
    protected $hidden = ['contrasena', 'token'];
    protected $casts = ['sesion_activa' => 'boolean'];
}
