<?php

namespace App\Models;

use App\Mail\AgendamentoAdvogadoEmail;
use App\Mail\AgendamentoEmail;
use App\Mail\DadosAcesso;
use App\Mail\MeetingCreatedMail;
use App\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

use function Psy\debug;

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

        if ($tipo === 'novo_agendamento') {
            Mail::to($dadosEmail['cliente_email'])->queue(new MeetingCreatedMail($dadosEmail));
        } else {
            $dados = self::prepararDados($agenda, $dadosEmail);

            if (!empty($dados['cliente_email']) && filter_var($dados['cliente_email'], FILTER_VALIDATE_EMAIL)) {
                Mail::to($dados['cliente_email'])->queue(new AgendamentoEmail($dados));
            }

            if (!empty($dados['advogado_email']) && filter_var($dados['advogado_email'], FILTER_VALIDATE_EMAIL)) {
                Mail::to($dados['advogado_email'])->queue(new AgendamentoAdvogadoEmail($dados));
            }
        }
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
    private static function prepararDados($agenda, $dadosAdicionais = [])
    {
        return [
            'cliente_email' => $agenda->cliente ? $agenda->cliente->user->email : null,
            'advogado_email' => $agenda->advogado ? $agenda->advogado->email : null,
            'assunto' => 'Notificação de Agendamento',
            'cliente_nome' => $agenda->cliente ? $agenda->cliente->nome : 'Cliente',
            'advogado_nome' => $agenda->advogado && $agenda->advogado->admin && $agenda->advogado->admin->pessoasingular
                ? trim($agenda->advogado->admin->pessoasingular->nome . ' ' . $agenda->advogado->admin->pessoasingular->sobrenome)
                : 'Advogado',
            'data_agendamento' => $agenda->data ? date('d/m/Y H:i', strtotime($agenda->data . ' ' . $agenda->hora)) : 'Data não disponível',
            'status_atual' => self::traduzirStatus($agenda->activo),
            'status_anterior' => isset($dadosAdicionais['status_anterior']) ? self::traduzirStatus($dadosAdicionais['status_anterior']) : null,
            'novo_status' => isset($dadosAdicionais['novo_status']) ? self::traduzirStatus($dadosAdicionais['novo_status']) : null
        ];
    }

    private static function traduzirStatus($status)
    {
        $traducoes = [
            'OPEN' => 'Aberto',
            'PENDING' => 'Pendente',
            'CANCEL BY CLIENT' => 'Cancelado pelo Cliente',
            'CANCEL BY ADVOCA' => 'Cancelado pelo Advogado',
            'COMPLETED' => 'Concluído',
            'TO FORWARD' => 'Encaminhado'
        ];

        return $traducoes[$status] ?? $status;
    }
}
