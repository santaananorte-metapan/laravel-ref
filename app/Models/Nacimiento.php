<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Nacimiento extends Model
{
    protected $table = 'partida de nacimiento';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;
    protected $guarded = [];
}
