<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Divorcio extends Model
{
    protected $table = 'PARTIDA DE DIVORCIO';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;
    protected $guarded = [];
}
