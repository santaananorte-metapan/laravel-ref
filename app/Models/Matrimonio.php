<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Matrimonio extends Model
{
    protected $table = 'partida de matrimonio';
    protected $primaryKey = 'id';
    public $incrementing = true;
    public $timestamps = false;
    protected $guarded = [];
}
