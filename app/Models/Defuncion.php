<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Defuncion extends Model
{
    protected $table = 'partida de defuncion';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;
    protected $guarded = [];
}
