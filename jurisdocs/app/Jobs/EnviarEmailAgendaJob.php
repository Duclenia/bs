<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use App\Models\Agenda;

class EnviarEmailAgendaJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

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
        $agenda = Agenda::with(['cliente.user', 'advogado'])->find($this->agendaId);

        if (!$agenda) return;

        // Enviar email para cliente
        if ($agenda->cliente && $agenda->cliente->email) {
            $this->enviarEmailCliente($agenda->cliente->email, $agenda);
        }

        // Enviar email para advogado
        if ($agenda->advogado && $agenda->advogado->email) {
            $this->enviarEmailAdvogado($agenda->advogado->email, $agenda);
        }
    }

    private function enviarEmailCliente($email, $agenda)
    {
        $assunto = $this->dadosAdicionais['titulo'] ?? $this->gerarAssuntoEmail($this->tipoNotificacao);
        $corpoHtml = $this->dadosAdicionais['corpo'] ?? 'Email de notificação';

        Mail::send([], [], function ($message) use ($email, $assunto, $corpoHtml) {
            $message->to($email)
                    ->subject($assunto)
                    ->setBody($corpoHtml, 'text/html');
        });
    }

    private function enviarEmailAdvogado($email, $agenda)
    {
        $assunto = $this->dadosAdicionais['titulo'] ?? $this->gerarAssuntoEmail($this->tipoNotificacao);
        $corpoHtml = $this->dadosAdicionais['corpo'] ?? 'Email de notificação';

        Mail::send([], [], function ($message) use ($email, $assunto, $corpoHtml) {
            $message->to($email)
                    ->subject($assunto)
                    ->setBody($corpoHtml, 'text/html');
        });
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
