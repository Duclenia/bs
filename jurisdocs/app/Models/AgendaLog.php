<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;

class AgendaLog extends Model
{
    protected $fillable = [
        'agenda_id',
        'user_id',
        'acao',
        'dados_anteriores',
        'dados_novos',
        'ip_address'
    ];

    protected $casts = [
        'dados_anteriores' => 'array',
        'dados_novos' => 'array'
    ];

    public function agenda()
    {
        return $this->belongsTo(Agenda::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}