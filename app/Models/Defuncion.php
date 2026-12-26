<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Defuncion extends Model
{
    protected $table = 'PARTIDA DE DEFUNCION';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;
    protected $guarded = [];
}
