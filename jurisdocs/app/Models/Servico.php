<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Servico extends Model
{
    protected $table = 'servico';
    protected $fillable = ['nome', 'valor', 'activo'];

    public $timestamps = false;
}
