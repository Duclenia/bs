<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use App\Models\Tarefa;

class EnviarEmailTarefaJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $tarefaId;
    protected $novoStatus;
    protected $statusAnterior;

    public function __construct($tarefaId, $novoStatus, $statusAnterior = null)
    {
        $this->tarefaId = $tarefaId;
        $this->novoStatus = $novoStatus;
        $this->statusAnterior = $statusAnterior;
    }

    public function handle()
    {
        $tarefa = Tarefa::with(['membros.pessoasingular', 'processo.cliente'])->find($this->tarefaId);
        
        if (!$tarefa) return;

        // Enviar email para membros da tarefa
        foreach ($tarefa->membros as $membro) {
            if ($membro->user && $membro->user->email) {
                $this->enviarEmailMembro($membro->user->email, $tarefa);
            }
        }

        // Enviar email para cliente se tarefa relacionada a processo
        if ($tarefa->rel_type === 'processo' && $tarefa->processo && $tarefa->processo->cliente) {
            $cliente = $tarefa->processo->cliente;
            if ($cliente->email) {
                $this->enviarEmailCliente($cliente->email, $tarefa, $cliente);
            }
        }
    }

    private function enviarEmailMembro($email, $tarefa)
    {
        $assunto = "Atualização de Tarefa: {$tarefa->task_subject}";
        $mensagem = "A tarefa '{$tarefa->task_subject}' foi atualizada para o status: {$this->novoStatus}";
        
        Mail::raw($mensagem, function ($message) use ($email, $assunto) {
            $message->to($email)->subject($assunto);
        });
    }

    private function enviarEmailCliente($email, $tarefa, $cliente)
    {
        $assunto = "Atualização do seu processo";
        $mensagem = "Caro(a) {$cliente->nome},\n\n";
        $mensagem .= "Informamos que houve uma atualização no seu processo.\n";
        $mensagem .= "Tarefa: {$tarefa->task_subject}\n";
        $mensagem .= "Novo status: {$this->novoStatus}\n\n";
        $mensagem .= "Atenciosamente,\nEquipe Jurídica";
        
        Mail::raw($mensagem, function ($message) use ($email, $assunto) {
            $message->to($email)->subject($assunto);
        });
    }
}