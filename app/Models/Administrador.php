<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class Administrador extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    protected $table = 'administrador';
    public $timestamps = false;

    protected $guard_name = 'admin';

    protected $fillable = [
        'nombre',
        'usuario',
        'email',
        'password',
        'activo',
        'onesignal_player_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'activo'   => 'boolean',
        ];
    }

    /** AdminLTE usa ->name; nuestra columna es `nombre`. */
    public function getNameAttribute(): string
    {
        return $this->attributes['nombre'] ?? ($this->attributes['usuario'] ?? '');
    }

    /** Descripción bajo el nombre en el menú de usuario. */
    public function adminlte_desc(): string
    {
        return '@' . $this->usuario;
    }

    /** Enlace "Mi perfil" del menú de usuario de AdminLTE. */
    public function adminlte_profile_url(): string
    {
        return route('perfil.edit');
    }
}
