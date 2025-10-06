<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Notifications\TarefaNotificacao;

class Tarefa extends Model
{
    protected $table = 'tarefa';
    protected $fillable = [
        'rel_type',
        'rel_id',
        'task_subject',
        'project_status',
        'prioridade',
        'inicio',
        'termino',
        'hora_inicio',
        'hora_termino',
        'descricao',
        'activo',
    
    ];

    public $timestamps = false;


    public function membros()
    {
        return $this->belongsToMany(Admin::class, 'tarefa_membro', 'tarefa_id', 'membro_id');
    }

    public function processo()
    {
        return $this->belongsTo(Processo::class, 'rel_id')->where('rel_type', 'processo');
    }


    public function notificacao($membros, $tarefa)
    {

        $membros->map(function ($membro) {

            return $membro->utilizador;
        })->each->notify(new TarefaNotificacao($tarefa));
    }
}
