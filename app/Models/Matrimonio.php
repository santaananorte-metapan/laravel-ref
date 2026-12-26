<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Matrimonio extends Model
{
    protected $table = 'PARTIDA DE MATRIMONIO';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;
    protected $guarded = [];
}
