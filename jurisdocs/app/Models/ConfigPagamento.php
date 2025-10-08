<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Model;

class ConfigPagamento extends Model
{


    protected $table = 'config_pagamentos';

    protected $fillable = [
        'banco',
        'iban',
        'numero_conta',
        'titular_conta',
        'swift_code',
        'tipo_pagamento',
        'observacoes',
        'ativo'
    ];

    protected $casts = [
        'ativo' => 'boolean',
    ];
}
