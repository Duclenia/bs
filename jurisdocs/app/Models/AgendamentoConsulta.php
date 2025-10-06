<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AgendamentoConsulta extends Model
{
     protected $fillable = [

        'vc_tipo', 'area_id','agenda_id', 'it_termo','it_envDocs','vc_caminho_documento'
    ];

    public function agenda()
    {
        return $this->belongsTo(Agenda::class, 'agenda_id', 'id');
    }

    public function area()
    {
        return $this->belongsTo(AreaConsulta::class, 'area_id', 'id');
    }
}
