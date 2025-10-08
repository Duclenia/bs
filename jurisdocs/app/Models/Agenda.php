<?php

namespace App\Models;

use App\User;
use App\Traits\LogsAgendaActivity;
use Illuminate\Database\Eloquent\Model;

class Agenda extends Model
{
    use LogsAgendaActivity;
    protected $table = 'agenda';
    protected $fillable = [
        'advogado_id',
        'cliente_id',
        'data',
        'hora',
        'type',
        'telefone',
        'nome',
        'observacao',
        'activo',
        'vc_plataforma',
        'join_url',
        'start_url',
        'email',
        'vc_caminho_pdf',
        'custo',
        'id_old_advogado'
    ];

    public function advogado()
    {
        return $this->belongsTo(User::class, 'advogado_id');
    }
    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }
}
