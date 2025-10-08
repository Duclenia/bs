<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConfigPagamento;
use Illuminate\Http\Request;
use Session;

class ConfigPagamentoController extends Controller
{
    public function index()
    {
        $dados['config_pagamentos'] = ConfigPagamento::orderBy('created_at', 'desc')->get();
        return view('admin.configuracoes.config_pagamento.index', $dados);
    }

    public function create()
    {
        return view('admin.configuracoes.config_pagamento.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'banco' => 'required|string|max:255',
            'iban' => 'required|string|max:255',
            'numero_conta' => 'required|string|max:255',
            'titular_conta' => 'required|string|max:255',
            'tipo_pagamento' => 'required|string|max:255',
        ]);

        ConfigPagamento::create([
            'banco' => $request->banco,
            'iban' => $request->iban,
            'numero_conta' => $request->numero_conta,
            'titular_conta' => $request->titular_conta,
            'swift_code' => $request->swift_code,
            'tipo_pagamento' => $request->tipo_pagamento,
            'observacoes' => $request->observacoes,
            'ativo' => $request->has('ativo')
        ]);

        Session::flash('success', 'Configuração de pagamento criada com sucesso!');
        return redirect()->route('admin.config-pagamento.index');
    }

    public function edit($id)
    {
        $dados['config_pagamento'] = ConfigPagamento::findOrFail($id);
        return view('admin.configuracoes.config_pagamento.edit', $dados);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'banco' => 'required|string|max:255',
            'iban' => 'required|string|max:255',
            'numero_conta' => 'required|string|max:255',
            'titular_conta' => 'required|string|max:255',
            'tipo_pagamento' => 'required|string|max:255',
        ]);

        $config = ConfigPagamento::findOrFail($id);
        $config->update([
            'banco' => $request->banco,
            'iban' => $request->iban,
            'numero_conta' => $request->numero_conta,
            'titular_conta' => $request->titular_conta,
            'swift_code' => $request->swift_code,
            'tipo_pagamento' => $request->tipo_pagamento,
            'observacoes' => $request->observacoes,
            'ativo' => $request->has('ativo')
        ]);

        Session::flash('success', 'Configuração de pagamento atualizada com sucesso!');
        return redirect()->route('admin.config-pagamento.index');
    }

    public function destroy($id)
    {
        ConfigPagamento::findOrFail($id)->delete();
        Session::flash('success', 'Configuração de pagamento removida com sucesso!');
        return redirect()->route('admin.config-pagamento.index');
    }

    public function clienteIndex()
    {
        $dados['config_pagamentos'] = ConfigPagamento::where('ativo', true)->orderBy('tipo_pagamento')->get();
        return view('cliente.config_pagamento.index', $dados);
    }
}