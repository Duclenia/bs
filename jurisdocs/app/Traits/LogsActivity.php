<?php

namespace App\Traits;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;

trait LogsActivity
{
    public static function bootLogsActivity()
    {
        static::created(function ($model) {
            $model->logActivity('CRIAR', $model->getLogMessage('criou'));
        });

        static::updated(function ($model) {
            $model->logActivity('ATUALIZAR', $model->getLogMessage('atualizou'));
        });

        static::deleted(function ($model) {
            $model->logActivity('EXCLUIR', $model->getLogMessage('excluiu'));
        });
    }

    public function logActivity($acao, $descricao)
    {
        ActivityLog::log($acao, $descricao);
    }

    protected function getLogMessage($acao)
    {
        $user = Auth::user();
        $userName = $user ? $user->name : 'Sistema';
        $modelName = class_basename($this);
        
        return "{$userName} {$acao} {$modelName} #{$this->id}";
    }
}