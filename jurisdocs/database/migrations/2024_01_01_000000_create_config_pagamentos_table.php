<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateConfigPagamentosTable extends Migration
{
    public function up()
    {
        Schema::create('config_pagamentos', function (Blueprint $table) {
            $table->id();
            $table->string('banco');
            $table->string('iban');
            $table->string('numero_conta');
            $table->string('titular_conta');
            $table->string('swift_code')->nullable();
            $table->string('tipo_pagamento'); // transferencia, multicaixa, etc
            $table->text('observacoes')->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('config_pagamentos');
    }
};
