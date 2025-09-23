<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotaAgenda extends Model
{
     protected $table = 'nota_agenda';

    protected $fillable = [
        'nota', 'agenda_id', 'user_id'
    ];

}
