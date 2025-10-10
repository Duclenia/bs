<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLog extends Model
{
    protected $fillable = [
        'user_id',
        'acao',
        'descricao',
        'dispositivo'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function log($acao, $descricao)
    {
        return self::create([
            'user_id' => Auth::id() ?? 1,
            'acao' => $acao,
            'descricao' => $descricao,
            'dispositivo' => request()->header('User-Agent')
        ]);
    }
}