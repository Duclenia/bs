<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use App\Mail\AgendamentoEmail;

class EnviarEmailAgendaJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 60;
    
    protected $agendaId;
    protected $tipoNotificacao;
    protected $dadosAdicionais;

    public function __construct($agendaId, $tipoNotificacao, $dadosAdicionais = [])
    {
        $this->agendaId = $agendaId;
        $this->tipoNotificacao = $tipoNotificacao;
        $this->dadosAdicionais = $dadosAdicionais;
    }

    public function handle()
    {
        $agenda = $this->buscarDadosAgenda();
        if (!$agenda) return;

        $dados = $this->prepararDados($agenda);
        
        if ($agenda->cliente_email) {
            Mail::to($agenda->cliente_email)->queue(new AgendamentoEmail($dados));
        }

        if ($agenda->advogado_email && $agenda->advogado_email !== $agenda->cliente_email) {
            Mail::to($agenda->advogado_email)->queue(new AgendamentoEmail($dados));
        }
    }
    
    private function buscarDadosAgenda()
    {
        return DB::table('agenda')
            ->leftJoin('cliente', 'agenda.cliente_id', '=', 'cliente.id')
            ->leftJoin('admin', 'agenda.advogado_id', '=', 'admin.id')
            ->leftJoin('pessoasingular as ps', 'admin.pessoasingular_id', '=', 'ps.id')
            ->select(
                'agenda.*',
                'cliente.nome as cliente_nome',
                'cliente.email as cliente_email',
                'admin.email as advogado_email',
                'ps.nome as advogado_nome',
                'ps.sobrenome as advogado_sobrenome'
            )
            ->where('agenda.id', $this->agendaId)
            ->first();
    }

    private function prepararDados($agenda)
    {
        $statusAtual = $this->traduzirStatus($agenda->activo);
        $statusAnterior = isset($this->dadosAdicionais['status_anterior']) 
            ? $this->traduzirStatus($this->dadosAdicionais['status_anterior']) 
            : null;
        $novoStatus = isset($this->dadosAdicionais['novo_status']) 
            ? $this->traduzirStatus($this->dadosAdicionais['novo_status']) 
            : null;

        return [
            'assunto' => $this->gerarAssuntoEmail($this->tipoNotificacao),
            'cliente_nome' => $agenda->cliente_nome ?? 'Cliente',
            'advogado_nome' => trim(($agenda->advogado_nome ?? '') . ' ' . ($agenda->advogado_sobrenome ?? '')),
            'data_agendamento' => $agenda->data ? date('d/m/Y H:i', strtotime($agenda->data . ' ' . $agenda->hora)) : 'Data não disponível',
            'status_atual' => $statusAtual,
            'status_anterior' => $statusAnterior,
            'novo_status' => $novoStatus,
            'tipo_notificacao' => $this->tipoNotificacao
        ];
    }

    private function gerarAssuntoEmail($tipo)
    {
        $assuntos = [
            'novo_agendamento' => 'Novo Agendamento Criado',
            'status_alterado' => 'Status do Agendamento Alterado',
            'reagendamento' => 'Agendamento Reagendado',
            'cancelamento' => 'Agendamento Cancelado'
        ];

        return $assuntos[$tipo] ?? 'Atualização do Agendamento';
    }



    private function traduzirStatus($status)
    {
        $traducoes = [
            'OPEN' => 'Aberto',
            'PENDING' => 'Pendente',
            'CANCEL BY CLIENT' => 'Cancelado pelo cliente',
            'CANCEL BY ADVOCATE' => 'Cancelado pelo advogado',
            'SERVED' => 'Atendido',
            'TO FORWARD' => 'Reencaminhado'
        ];

        return $traducoes[$status] ?? $status;
    }
}
