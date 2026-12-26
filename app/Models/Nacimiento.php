<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Nacimiento extends Model
{
    protected $table = 'PARTIDA DE NACIMIENTO';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;
    protected $guarded = [];
}
