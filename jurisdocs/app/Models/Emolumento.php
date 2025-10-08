<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Emolumento extends Model
{
    protected $table = 'emolumento';
    protected $fillable = ['servico', 'valor', 'activo'];

    public $timestamps = false;
}