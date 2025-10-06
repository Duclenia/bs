<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AgendaNotificacao extends Model
{
    protected $table = 'agenda_notificacoes';

    protected $fillable = [
        'agenda_id',
        'user_id',
        'tipo',
        'titulo',
        'mensagem',
        'lida',
        'data_leitura'
    ];

    protected $casts = [
        'lida' => 'boolean',
        'data_leitura' => 'datetime'
    ];

    public function agenda()
    {
        return $this->belongsTo(Agenda::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public static function criarNotificacao($agendaId, $tipo = 'novo_agendamento', $mensagemCustom = null, $tituloCustom = null, $dadosEmail = [])
    {
        $agenda = Agenda::with(['cliente', 'advogado'])->find($agendaId);

        if (!$agenda) return false;

        $destinatarios = self::obterDestinatarios($agenda, $tipo);
        $mensagem = $mensagemCustom ?: self::gerarMensagem($agenda, $tipo);
        $titulo = $tituloCustom ?: self::gerarTitulo($tipo);

        foreach ($destinatarios as $userId) {
            self::create([
                'agenda_id' => $agendaId,
                'user_id' => $userId,
                'tipo' => $tipo,
                'titulo' => $titulo,
                'mensagem' => $mensagem,
                'lida' => false
            ]);
        }

        // Disparar job de email com dados customizados
        \App\Jobs\EnviarEmailAgendaJob::dispatch($agendaId, $tipo, $dadosEmail);
        
        return true;
    }

    private static function obterDestinatarios($agenda, $tipo)
    {
        static $superAdmins = null;
        
        if ($superAdmins === null) {
            $superAdmins = DB::table('users')->where('user_type', 'SuperAdmin')->pluck('id')->toArray();
        }
        
        $destinatarios = $superAdmins;

        // Incluir advogado responsável
        if ($agenda->advogado_id) {
            $destinatarios[] = $agenda->advogado_id;
        }

        // Para cliente (se tiver conta no sistema)
        if ($agenda->cliente && $agenda->cliente->user_id) {
            $destinatarios[] = $agenda->cliente->user_id;
        }

        return array_unique($destinatarios);
    }

    private static function gerarTitulo($tipo)
    {
        $titulos = [
            'novo_agendamento' => 'Novo Agendamento',
            'status_alterado' => 'Status do Agendamento Alterado',
            'reagendamento' => 'Agendamento Reagendado',
            'cancelamento' => 'Agendamento Cancelado'
        ];

        return $titulos[$tipo] ?? 'Notificação de Agendamento';
    }

    private static function gerarMensagem($agenda, $tipo)
    {
        $clienteNome = $agenda->cliente ? $agenda->cliente->nome : 'Cliente';
        
        $timestamp = strtotime($agenda->data . ' ' . $agenda->hora);
        $dataHora = $timestamp ? date('d/m/Y H:i', $timestamp) : 'Data não disponível';

        $mensagens = [
            'novo_agendamento' => "Novo agendamento criado para {$clienteNome} em {$dataHora}",
            'status_alterado' => "Status do agendamento com {$clienteNome} foi alterado",
            'reagendamento' => "Agendamento com {$clienteNome} foi reagendado para {$dataHora}",
            'cancelamento' => "Agendamento com {$clienteNome} foi cancelado"
        ];

        return $mensagens[$tipo] ?? "Atualização no agendamento com {$clienteNome}";
    }
}

