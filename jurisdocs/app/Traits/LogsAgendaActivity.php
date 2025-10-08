<?php

namespace App\Traits;

use App\Models\AgendaLog;
use Illuminate\Support\Facades\Auth;

trait LogsAgendaActivity
{
    public static function bootLogsAgendaActivity()
    {
        static::created(function ($model) {
            $model->logActivity('CREATE', null, $model->toArray());
        });

        static::updated(function ($model) {
            $model->logActivity('UPDATE', $model->getOriginal(), $model->getChanges());
        });

        static::deleted(function ($model) {
            $model->logActivity('DELETE', $model->toArray(), null);
        });
    }

    public function logActivity($acao, $dadosAnteriores = null, $dadosNovos = null)
    {
        AgendaLog::create([
            'agenda_id' => $this->id,
            'user_id' => Auth::id() ?? 1,
            'acao' => $acao,
            'dados_anteriores' => $dadosAnteriores,
            'dados_novos' => $dadosNovos,
            'ip_address' => request()->ip()
        ]);
    }

    public function logs()
    {
        return $this->hasMany(AgendaLog::class, 'agenda_id');
    }
}