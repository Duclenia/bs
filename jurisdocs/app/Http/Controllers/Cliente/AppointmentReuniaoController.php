<?php

namespace App\Http\Controllers\Cliente;


use App\Models\AgendamentoReuniao;
use Illuminate\Http\Request;
use App\Http\Requests\StoreAppointment;
use App\Http\Controllers\Controller;
use App\Models\{Cliente, Agenda, Pais, Provincia, TipoDocumento, TipoPessoa};
use App\Helpers\LogActivity;
use App\Http\Controllers\Admin\ClienteController;
use App\Traits\DatatablTrait;
use App\Http\Controllers\Admin\{FacturaController, PagamentoController};
use App\Models\{Factura, NotaAgenda, PaymentReceived};
use Illuminate\Support\Facades\DB;

class AppointmentReuniaoController extends Controller
{

    use DatatablTrait;
    private $cliente;
    private $clienteAgenda;
    private $factura;
    private $pagamento;

    public function __construct(Cliente $cliente, ClienteController $client, PagamentoController $pagamento, FacturaController $factura)
    {
        $this->cliente = $cliente;
        $this->clienteAgenda = $client;
        $this->factura = $factura;
        $this->pagamento = $pagamento;
    }


    public function index()
    {

        return view('cliente.appointment.reuniao.appointment');
    }

    public function create()
    {
        $cliente = auth()->user()->cliente;

        if ($cliente->activo == 'S') {
            // Buscar primeiro advogado que o cliente já tem vinculação
            $advogadoCliente = DB::table('agenda')
                ->where('cliente_id', $cliente->id)
                ->whereNotNull('advogado_id')
                ->orderBy('id', 'desc')
                ->value('advogado_id');

            $data['advogado_list'] = DB::table('admin AS a')
                ->leftJoin('users AS u', 'a.user_id', '=', 'u.id')
                ->leftJoin('pessoasingular AS p', 'p.id', '=', 'a.pessoasingular_id')
                ->where('user_type', 'ADV')
                ->select('u.*', 'p.nome as nome', 'p.sobrenome as sobrenome')
                ->get();

            $data['advogado_selecionado'] = $advogadoCliente;

            return view('cliente.appointment.reuniao.appointment_create', $data);
        } else
            return back();
    }


    public function getMobileno(Request $request)
    {

        $data = $this->cliente->findOrFail($request->id);

        return $data;
    }


    public function store(Agenda $a, Request $request)
    {

        try {

            $agendaReuniao = AgendamentoReuniao::create([
                'vc_entidade' => $request->instituicao,
                'vc_motivo' => addslashes($request->vc_motivo),
                'vc_nota' => addslashes($request->vc_nota),
                'agenda_id' => $a->id,
                'it_termo' => $request->it_termo,
            ]);

            // Criar tarefa para o advogado se especificado
            if ($a->advogado_id) {
                $this->criarTarefaReuniao($a, $agendaReuniao);
            }

            if ($agendaReuniao && $request->custo > 0) {
                return $this->processarPagamento($request, $agendaReuniao);
            }

            return redirect()->route('reuniao.index')->with('success', "Agendamento de reunião criado com sucesso.");
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withErrors(['error' => 'Erro ao criar agendamento: ' . $e->getMessage()]);
        }
    }


    public function show($id)
    {
        $user = auth()->user();
        $cliente = $user->cliente;

        $data['appointment'] = Agenda::join('agendamento_reuniaos AS ar', 'ar.agenda_id', '=', 'agenda.id')
            ->leftJoin('cliente AS cl', 'cl.id', '=', 'agenda.cliente_id')
            ->leftJoin('admin AS adm', 'adm.user_id', '=', 'agenda.advogado_id')
            ->leftJoin('pessoasingular AS ps', 'ps.id', '=', 'adm.pessoasingular_id')
            ->leftJoin('factura as f', 'f.agenda_id', 'agenda.id')
            ->leftJoin('payment_receiveds as pr', 'pr.factura_id', 'f.id')
            ->where('agenda.id', decrypt($id))
            ->where('agenda.cliente_id', $cliente->id)
            ->select(
                'f.*',
                'pr.*',
                'agenda.*',
                'ar.*',
                'agenda.id as id_agenda',
                'cl.nome as cliente_nome',
                'cl.sobrenome as cliente_sobrenome',
                'cl.instituicao as cliente_instituicao',
                'ps.nome as advogado_nome',
                'ps.sobrenome as advogado_sobrenome'
            )
            ->first();

        if (!$data['appointment']) {
            return back()->with('error', 'Reunião não encontrada.');
        }

        return view('cliente.appointment.reuniao.appointment_show', $data);
    }

    public function appointmentList(Request $request)
    {

        $user = auth()->user();
        $isEdit = $user->can('appointment_edit');

        $cliente = $user->cliente;

        /*
          |----------------
          | Listing colomns
          |----------------
         */
        $columns = array(
            0 => 'id',
            1 => 'vc_entidade',
            2 => 'advogado',
            3 => 'date_time',
            4 => 'is_active',
            5 => 'status_pagamento',
        );

        $totalData = DB::table('agenda AS a')
            ->leftJoin('cliente AS cl', 'cl.id', '=', 'a.cliente_id')
            ->Join('agendamento_reuniaos as ac', 'ac.agenda_id', '=', 'a.id')
            ->select('ac.vc_entidade as vc_entidade', 'a.id AS id', 'a.activo AS status', 'a.telefone AS mobile', 'a.data AS date', 'a.nome AS name', 'a.nome AS appointment_name', 'cl.nome AS nome_cliente', 'cl.sobrenome AS sobrenome_cliente', 'cl.instituicao', 'cl.tipo AS tipo_cliente', 'a.cliente_id AS client_id', 'a.type As type', 'a.custo AS custo')
            ->where('a.cliente_id', $cliente->id)
            ->count();

        $totalRec = $totalData;

        $limit = $request->input('length');
        $start = $request->input('start');
        $order = $columns[$request->input('order.0.column')];
        $dir = $request->input('order.0.dir');

        $search = $request->input('search.value');

        $terms = DB::table('agenda AS a')
            ->Join('agendamento_reuniaos as ac', 'ac.agenda_id', '=', 'a.id')
            ->join('admin AS adm', 'adm.user_id', '=', 'a.advogado_id')
            ->join('pessoasingular AS ps', 'ps.id', '=', 'adm.pessoasingular_id')
            ->leftJoin('factura as f', 'a.id', 'f.agenda_id')
            ->leftJoin('payment_receiveds As p', 'p.factura_id', '=', 'f.id')
            ->select('f.id as factura_id', 'p.status as status_pagamento', 'ac.vc_entidade as vc_entidade', 'a.*', 'ps.nome as nome_advogado', 'ps.sobrenome as apelido_advogado')
            ->orderBy('id', 'DESC')
            ->where('a.cliente_id', $cliente->id)
            ->when($request->input('appoint_date_from'), function ($query, $iterm) {
                $iterm = LogActivity::commonDateFromat($iterm);
                return $query->whereDate('a.data', '>=', date('Y-m-d', strtotime($iterm)));
            })
            ->when($request->input('appoint_date_to'), function ($query, $iterm) {
                $iterm = LogActivity::commonDateFromat($iterm);
                return $query->whereDate('a.data', '<=', date('Y-m-d', strtotime($iterm)));
            })
            ->where(function ($query) use ($search) {
                return $query->where('a.telefone', 'LIKE', "%{$search}%")
                    //  ->orWhere('cl.instituicao', 'LIKE', "%{$search}%")
                    ->orWhere('ac.vc_entidade', 'LIKE', "%{$search}%")
                    ->orWhere('a.activo', 'LIKE', "%{$search}%");
            })
            ->offset($start)
            ->limit($limit)
            ->orderBy($order, $dir)
            ->get();

        $totalFiltered = DB::table('agenda AS a')
            ->leftJoin('cliente AS cl', 'cl.id', '=', 'a.cliente_id')
            ->Join('agendamento_reuniaos as ac', 'ac.agenda_id', '=', 'a.id')
            ->where('a.cliente_id', $cliente->id)
            ->when($request->input('appoint_date_from'), function ($query, $iterm) {
                $iterm = LogActivity::commonDateFromat($iterm);
                return $query->whereDate('a.data', '>=', date('Y-m-d', strtotime($iterm)));
            })
            ->when($request->input('appoint_date_to'), function ($query, $iterm) {
                $iterm = LogActivity::commonDateFromat($iterm);
                return $query->whereDate('a.data', '<=', date('Y-m-d', strtotime($iterm)));
            })
            ->where(function ($query) use ($search) {
                return $query->where('a.telefone', 'LIKE', "%{$search}%")

                    // ->orWhere('cl.instituicao', 'LIKE', "%{$search}%")
                    ->orWhere('ac.vc_entidade', 'LIKE', "%{$search}%")
                    ->orWhere('a.activo', 'LIKE', "%{$search}%");
            })
            ->count();

        $data = array();
        if (!empty($terms)) {

            foreach ($terms as $term) {

                $edit = route('reuniao.edit', $term->id);
                $token = csrf_field();

                $action_delete = route('agenda.destroy', $term->id);

                $delete = "<form action='{$action_delete}' method='post' onsubmit ='return  confirmDelete()'>
                {$token}
                            <input name='_method' type='hidden' value='DELETE'>
                            <button class='dropdown-item text-center' type='submit'  style='background: transparent;
    border: none;'>DELETE</button>
                          </form>";


                // Cliente só pode ver o estado, não alterar
                if ($term->activo == 'OPEN') {
                    $statusText = 'Aberto';
                } elseif ($term->activo == 'CANCEL BY CLIENT') {
                    $statusText = 'Cancelado pelo cliente';
                } elseif ($term->activo == 'CANCEL BY ADVOCATE') {
                    $statusText = 'Cancelado pelo advogado';
                } elseif ($term->activo == 'TO FORWARD') {
                    $statusText = 'Encaminhado para advogado';
                } elseif ($term->activo == 'PENDING') {
                    $statusText = 'Pendente, por aprovar';
                } else {
                    $statusText = $term->activo;
                }

                $nestedData['is_active'] = $statusText;

                $nestedData['id'] = $term->id;
                $nestedData['date_time'] = date(LogActivity::commonDateFromatType(), strtotime($term->data)) . ' ' . date('H:i', strtotime($term->hora));
                $nestedData['advogado'] = htmlspecialchars($term->nome_advogado . ' ' . $term->apelido_advogado);
                $nestedData['vc_entidade'] = htmlspecialchars($term->vc_entidade);
                $nestedData['status_pagamento'] = $term->status_pagamento;

                $paymentApproved = $term->status_pagamento === 'aprovado';


                $actions = [
                    'view' => route('cliente.reuniao.show', encrypt($term->id)),

                ];

                if ($paymentApproved && $term->factura_id) {
                    // Se pagamento aprovado, mostrar factura
                    $actions['view_factura'] = url('admin/create-Invoice-view-detail/' . encrypt($term->factura_id) . '/view');
                    $actions['download_factura'] = url('admin/create-Invoice-view-detail/' . encrypt($term->factura_id) . '/print');
                } else if ($term->factura_id) {
                    // Se pagamento não aprovado, mostrar histórico de pagamento
                    $actions['payment_histroy_modal'] = collect([
                        'id' => $term->factura_id,
                        'action' => url('admin/show_payment_history/' . encrypt($term->factura_id)),
                        'target' => '#clientPaymenthistroymodal'
                    ]);
                }

                $nestedData['action'] = $this->action($actions);
                $data[] = $nestedData;
            }
        }

        $json_data = array(
            "draw" => intval($request->input('draw')),
            "recordsTotal" => intval($totalData),
            "recordsFiltered" => intval($totalFiltered),
            "data" => $data
        );

        echo json_encode($json_data);
    }

    public function edit($id)
    {

        $user = auth()->user();
        if (!$user->can('appointment_edit')) return back();


        $data['appointment'] = Agenda::join('agendamento_reuniaos AS a', 'a.agenda_id', '=', 'agenda.id')
            ->where('agenda.id', decrypt($id))
            ->select('agenda.*', 'a.vc_entidade', 'a.vc_motivo', 'a.vc_pataforma', 'a.link_reuniao', 'a.vc_nota', 'a.it_termo')
            ->first();
        $data['client_list'] = $this->cliente->where('id',  $data['appointment']->cliente_id)->get();

        return view('admin.agendamento.reuniao.appointment_edit', $data);
    }

    public function update(StoreAppointment $request, $id)
    {
        $agenda = Agenda::findOrFail($id);
        $agenda->update([
            'assunto' => addslashes($request->assunto),
            'telefone' => $request->mobile,
            'data' => date('Y-m-d H:i', strtotime(LogActivity::commonDateFromat($request->date))),
            'hora' => date('H:i:s', strtotime($request->time)),
            'observacao' => $request->note,
        ]);

        AgendamentoReuniao::where('agenda_id', $id)->update([
            'vc_entidade' => $request->vc_entidade,
            'vc_motivo' => addslashes($request->vc_motivo),
            'vc_pataforma' => $request->vc_plataforma,
            'link_reuniao' => $request->vc_link_acesso,
            'vc_nota' => addslashes($request->vc_nota),
            'it_termo' => $request->it_termo
        ]);
        return redirect()->route('reuniao.index')->with('success', "Agendamento de reunião atualizado.");
    }

    public function processarPagamento(Request $request, AgendamentoReuniao $a_reuniao)
    {
        $custo = preg_replace('/\x{00A0}|\s/u', '', $request->custo);
        $facturaData = [
            'client_id' => $a_reuniao->agenda->cliente_id,
            'agenda_id' => $a_reuniao->agenda_id,
            'inc_Date' => date('Y-m-d'),
            'due_Date' => date('Y-m-d', strtotime('+30 days')),
            'subTotal' => intval($custo),
            'total' => intval($custo),
            'taxVal' => 0,
            'tex_type' => 'none',
            'tax' => 0,
            'note' => 'Factura gerada automaticamente para reunião',
            'invoice_id' => $this->factura->generateInvoice(),
            'invoice_items' => [[
                'description' => 'Reunião - ' . $a_reuniao->vc_motivo,
                'services' => 2,
                'rate' => intval($custo),
                'qty' => 1,
                'amount' => intval($custo)
            ]]
        ];
        $facturaRequest = new Request($facturaData);
        $factura = $this->factura->storeFactura($facturaRequest);

        if ($factura && $request->comprovativo) {
            return $this->pagamento->registarPagamento($request, $factura->cliente_id, $factura->id);
        }
    }

    public function addNota(Request $request, $id)
    {
        DB::table('nota_agendas')->insert([
            'agenda_id' => $id,
            'nota' => $request->nota,
            'user_id' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now()
        ]);

        return response()->json(['success' => true]);
    }

    public function getNotas($id)
    {
        $notas = DB::table('nota_agendas')
            ->join('users', 'nota_agendas.user_id', '=', 'users.id')
            ->where('agenda_id', $id)
            ->select('nota_agendas.*', 'users.name as user_name')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($notas);
    }

    public function getTarefasReuniao($id)
    {
        $tarefas = DB::table('tarefa AS t')
            ->join('tarefa_membro AS tm', 't.id', '=', 'tm.tarefa_id')
            ->join('admin AS a', 'tm.membro_id', '=', 'a.id')
            ->join('pessoasingular as p', 'a.pessoasingular_id', 'p.id')
            ->where('t.rel_type', 'reuniao')
            ->where('t.rel_id', $id)
            ->select('t.*', 'p.nome as membro_nome', 'p.sobrenome as membro_sobre')
            ->get();

        return response()->json($tarefas);
    }

    private function criarTarefaReuniao($agenda, $agendaReuniao)
    {
        $tarefa = new \App\Models\Tarefa();
        $tarefa->rel_type = 'reuniao';
        $tarefa->rel_id = $agenda->id;
        $tarefa->task_subject = 'Reunião: ' . $agendaReuniao->vc_entidade;
        $tarefa->project_status = 'pendente';
        $tarefa->prioridade = 'Média';
        $tarefa->inicio = $agenda->data;
        $tarefa->hora_inicio = $agenda->hora;
        $tarefa->hora_termino = date('H:i:s', strtotime($agenda->hora . ' +1 hour'));
        $tarefa->descricao = 'Tarefa criada automaticamente para reunião: ' . $agendaReuniao->vc_motivo;
        $tarefa->save();

        // Atribuir tarefa ao advogado
        $admin = DB::table('admin')->where('user_id', $agenda->advogado_id)->first();

        if ($admin && $admin->user_id) {
            $tarefaMembro = new \App\Models\TarefaMembro();
            $tarefaMembro->tarefa_id = $tarefa->id;
            $tarefaMembro->membro_id = $admin->id;
            $tarefaMembro->save();
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id) {}
}
