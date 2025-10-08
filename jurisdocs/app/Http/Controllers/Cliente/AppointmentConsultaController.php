<?php

namespace App\Http\Controllers\Cliente;

use App\Models\AgendamentoConsulta;

use Illuminate\Http\Request;
use App\Http\Requests\StoreAppointment;
use App\Http\Controllers\Controller;
use App\Models\{Cliente, Agenda, Pais, Provincia, TipoDocumento, TipoPessoa};
use App\Helpers\LogActivity;
use App\Models\AgendaLog;
use App\Http\Requests\StoreClient;
use App\Notifications\ActivityNotification;
use Illuminate\Support\Facades\Notification;
use App\Traits\DatatablTrait;
use App\Http\Controllers\Admin\{FacturaController, PagamentoController};
use App\Models\{Factura, NotaAgenda, PaymentReceived, Servico};
use Gate;
use DB;

use function PHPSTORM_META\type;

class AppointmentConsultaController extends Controller
{

    use DatatablTrait;
    private $cliente;
    private $clienteAgenda;
    private $factura;
    private $pagamento;

    public function __construct(Cliente $cliente, PagamentoController $pagamento, FacturaController $factura)
    {
        $this->cliente = $cliente;
        $this->factura = $factura;
        $this->pagamento = $pagamento;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $cliente = auth()->user()->cliente;

        if ($cliente->activo == 'S')
            return view('cliente.appointment.consulta.appointment');
        else
            return back();
    }




    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $cliente = auth()->user()->cliente;

        if ($cliente->activo == 'S') {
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
            $data['servico_consulta'] = Servico::where('nome', 'LIKE', '%consulta%')->where('activo', 'S')->first();

            return view('cliente.appointment.consulta.appointment_create', $data);
        } else
            return back();
    }


    public function getMobileno(Request $request)
    {
        $data = $this->cliente->with('utilizador')->findOrFail($request->id);
        return $data;
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \App\Http\Requests\StoreAppointment $request
     * @return \Illuminate\Http\Response
     */




    public function store(Agenda $a, Request $request)
    {
        try {
            $agendaConsulta = AgendamentoConsulta::create([
                'vc_tipo' => $request->vc_tipo,
                'vc_area' => $request->vc_area ? $request->vc_area : $request->vc_area_outro,
                'vc_nota' => addslashes($request->vc_nota),
                'agenda_id' => $a->id,
                'it_termo' => $request->it_termo,
                'it_envDocs' => $request->it_envDocs ? $request->it_envDocs : 0,
                'vc_caminho_documento' => $request->vc_doc,
            ]);

            // Criar tarefa para o advogado se especificado
            if ($a->advogado_id) {
                $this->criarTarefaConsulta($a, $agendaConsulta);
            }

            // Log da criação da consulta
            $a->logActivity('CONSULTA_CRIADA', null, [
                'tipo' => $request->vc_tipo,
                'area' => $request->vc_area ?: $request->vc_area_outro,
                'custo' => $request->custo
            ]);

            if ($agendaConsulta && $request->custo > 0) {
                return $this->processarPagamento($request, $agendaConsulta);
            }

            return redirect()->route('consulta.index')->with('success', "Agendamento de consulta criado com sucesso.");
        } catch (\Exception $e) {
            DB::rollback();
            return back()->withErrors(['error' => 'Erro ao criar agendamento: ' . $e->getMessage()]);
        }
    }

    public function show($id)
    {
        $user = auth()->user();
        $cliente = $user->cliente;

        $data['appointment'] = Agenda::join('agendamento_consultas AS ar', 'ar.agenda_id', '=', 'agenda.id')
            ->leftJoin('area_consultas', 'area_consultas.id', '=', 'ar.area_id')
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
                'area_consultas.vc_area',
                'cl.nome as cliente_nome',
                'cl.sobrenome as cliente_sobrenome',
                'cl.instituicao as cliente_instituicao',
                'ps.nome as advogado_nome',
                'ps.sobrenome as advogado_sobrenome'
            )
            ->first();


        if (!$data['appointment']) {
            return back()->with('error', 'Consulta não encontrada.');
        }

        return view('cliente.appointment.consulta.appointment_show', $data);
    }

    public function appointmentList(Request $request)
    {

        $user = auth()->user();
        $cliente = $user->cliente;

        /*
          |----------------
          | Listing colomns
          |----------------
         */
        $columns = array(
            0 => 'id',
            1 => 'name',
            2 => 'date',
            3 => 'time',
            4 => 'mobile',
            5 => 'is_active',
            6 => 'vc_area',
        );

        $totalData = DB::table('agenda AS a')
            ->leftJoin('cliente AS cl', 'cl.id', '=', 'a.cliente_id')
            ->Join('agendamento_consultas as ac', 'ac.agenda_id', '=', 'a.id')
            ->select('ac.vc_area as vc_area', 'a.id AS id', 'a.activo AS status', 'a.telefone AS mobile', 'a.data AS date', 'a.nome AS name', 'a.nome AS appointment_name', 'cl.nome AS nome_cliente', 'cl.sobrenome AS sobrenome_cliente', 'cl.instituicao', 'cl.tipo AS tipo_cliente', 'a.cliente_id AS client_id', 'a.type As type')
            ->where('a.cliente_id', $cliente->id)
            ->count();
        $totalRec = $totalData;

        $limit = $request->input('length');
        $start = $request->input('start');
        $order = $columns[$request->input('order.0.column')];
        $dir = $request->input('order.0.dir');

        $search = $request->input('search.value');

        $terms = DB::table('agenda AS a')
            ->leftJoin('cliente AS cl', 'cl.id', '=', 'a.cliente_id')
            ->Join('agendamento_consultas as ac', 'ac.agenda_id', '=', 'a.id')
            ->leftJoin('area_consultas', 'area_consultas.id', '=', 'ac.area_id')
            ->join('admin AS adm', 'adm.user_id', '=', 'a.advogado_id')
            ->join('pessoasingular AS ps', 'ps.id', '=', 'adm.pessoasingular_id')
            ->leftJoin('factura as f', 'a.id', 'f.agenda_id')
            ->leftJoin('payment_receiveds As p', 'p.factura_id', '=', 'f.id')
            ->select('area_consultas.vc_area', 'f.id as factura_id', 'cl.tipo as tipo', 'cl.nome as nome_cliente', 'cl.instituicao', 'cl.sobrenome as apelido_cliente', 'p.status as status_pagamento', 'a.*', 'ps.nome as nome_advogado', 'ps.sobrenome as apelido_advogado')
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
                    ->orWhere('a.nome', 'LIKE', "%{$search}%")
                    ->orWhere('cl.nome', 'LIKE', "%{$search}%")
                    ->orWhere('cl.sobrenome', 'LIKE', "%{$search}%")
                    ->orWhere('cl.instituicao', 'LIKE', "%{$search}%")

                    ->orWhere('a.activo', 'LIKE', "%{$search}%");
            })
            ->offset($start)
            ->limit($limit)
            ->orderBy($order, $dir)
            ->get();

        /*
          |--------------------------------------------
          | For table search filter from frontend site inside two table namely courses and courseterms.
          |--------------------------------------------
         */

        /*
          |----------------------------------------------------------------------------------------------------------------------------------
          | Creating json array with all records based on input from front end site like all,searcheded,pagination record (i.e 10,20,50,100).
          |----------------------------------------------------------------------------------------------------------------------------------
         */

        $totalFiltered = DB::table('agenda AS a')
            ->leftJoin('cliente AS cl', 'cl.id', '=', 'a.cliente_id')

            ->Join('agendamento_consultas as ac', 'ac.agenda_id', '=', 'a.id')
            ->leftJoin('area_consultas', 'area_consultas.id', '=', 'ac.area_id')
            ->select('area_consultas.vc_area as vc_area', 'a.id AS id', 'a.activo AS status', 'a.telefone AS mobile', 'a.data AS date', 'a.nome AS name', 'a.nome AS appointment_name', 'cl.nome AS nome_cliente', 'cl.sobrenome AS sobrenome_cliente', 'cl.instituicao', 'cl.tipo AS tipo_cliente', 'a.cliente_id AS client_id', 'a.type As type', 'a.hora AS time')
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
                    ->orWhere('a.nome', 'LIKE', "%{$search}%")
                    ->orWhere('cl.nome', 'LIKE', "%{$search}%")
                    ->orWhere('cl.sobrenome', 'LIKE', "%{$search}%")
                    ->orWhere('cl.instituicao', 'LIKE', "%{$search}%")

                    ->orWhere('a.activo', 'LIKE', "%{$search}%");
            })
            ->offset($start)
            ->limit($limit)
            ->orderBy($order, $dir)
            ->count();

        $data = array();
        if (!empty($terms)) {

            foreach ($terms as $term) {

                /**
                 * For HTMl action option like edit and delete
                 */
                $edit = route('agenda.edit', $term->id);
                $token = csrf_field();

                // $action_delete = '"'.route('sale-Admin.destroy', $cat->id).'"';
                $action_delete = route('agenda.destroy', $term->id);

                $delete = "<form action='{$action_delete}' method='post' onsubmit ='return  confirmDelete()'>
                {$token}
                            <input name='_method' type='hidden' value='DELETE'>
                            <button class='dropdown-item text-center' type='submit'  style='background: transparent;
    border: none;'>DELETE</button>
                          </form>";

                /**
                 * -/End
                 */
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
                $nestedData['name'] = htmlspecialchars($term->nome_advogado . ' ' . $term->apelido_advogado);
                $nestedData['date_time'] = date(LogActivity::commonDateFromatType(), strtotime($term->data)) . ' ' . date('H:i', strtotime($term->hora));
                $nestedData['advogado'] = htmlspecialchars($term->nome_advogado . ' ' . $term->apelido_advogado);
                $nestedData['vc_area'] = htmlspecialchars($term->vc_area);
                $nestedData['status_pagamento'] = $term->status_pagamento;

                $paymentApproved = $term->status_pagamento === 'Aprovado';


                $actions = [
                    'view' => route('cliente.consulta.show', encrypt($term->id)),

                ];

                if ($paymentApproved && $term->factura_id) {
                    $actions['view_factura'] = url('admin/create-Invoice-view-detail/' . encrypt($term->factura_id) . '/view');
                    $actions['download_factura'] = url('admin/create-Invoice-view-detail/' . encrypt($term->factura_id) . '/print');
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

    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $user = auth()->user();
        if (!$user->can('appointment_edit'))
            return back();

        $data['appointment'] = Agenda::join('agendamento_consultas AS ac', 'ac.agenda_id', '=', 'agenda.id')
            ->where('agenda.id', decrypt($id))
            ->select('agenda.*', 'ac.vc_area as vc_area', 'ac.vc_tipo', 'ac.vc_pataforma', 'ac.link_reuniao', 'ac.vc_nota', 'ac.it_termo', 'ac.it_envDocs', 'ac.vc_caminho_documento')
            ->first();
        $data['client_list'] = $this->cliente->where('id',  $data['appointment']->cliente_id)->get();

        return view('admin.agendamento.consulta.appointment_edit', $data);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \App\Http\Requests\StoreAppointment $request
     * @param int $id
     * @return \Illuminate\Http\Response
     */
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

        $dadosAnteriores = AgendamentoConsulta::where('agenda_id', $id)->first()->toArray();
        
        AgendamentoConsulta::where('agenda_id', $id)->update([
            'vc_tipo' => $request->vc_tipo,
            'vc_area' => addslashes($request->vc_area),
            'vc_pataforma' => $request->vc_plataforma,
            'link_reuniao' => $request->vc_link_acesso,
            'vc_nota' => addslashes($request->vc_nota),
            'it_termo' => $request->it_termo,
            'it_envDocs' => $request->it_envDocs,
            'vc_caminho_documento' => $request->vc_doc
        ]);

        // Log da atualização
        $agenda->logActivity('CONSULTA_ATUALIZADA', $dadosAnteriores, $request->only([
            'vc_tipo', 'vc_area', 'vc_plataforma', 'vc_link_acesso', 'vc_nota'
        ]));

        return redirect()->route('reuniao.index')->with('success', "Agendamento de reunião atualizado.");
    }

    public function processarPagamento(Request $request, AgendamentoConsulta $a_consulta)
    {
        $custo = preg_replace('/\x{00A0}|\s/u', '', $request->custo);
        $facturaData = [
            'client_id' => $a_consulta->agenda->cliente_id,
            'agenda_id' => $a_consulta->agenda_id,
            'inc_Date' => date('Y-m-d'),
            'due_Date' => date('Y-m-d', strtotime('+30 days')),
            'subTotal' => intval($custo),
            'total' => intval($custo),
            'taxVal' => 0,
            'tex_type' => 'none',
            'tax' => 0,
            'note' => 'Factura gerada automaticamente para consulta',
            'invoice_id' => $this->factura->generateInvoice(),
            'invoice_items' => [[
                'description' => 'Consulta - ' . $a_consulta->vc_tipo,
                'services' => 1,
                'rate' => intval($custo),
                'qty' => 1,
                'amount' => intval($custo)
            ]]
        ];
        $facturaRequest = new Request($facturaData);
        $factura = $this->factura->storeFactura($facturaRequest);

        if ($factura) {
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

        // Log da adição de nota
        $agenda = Agenda::find($id);
        if ($agenda) {
            $agenda->logActivity('NOTA_ADICIONADA', null, [
                'nota' => $request->nota,
                'usuario' => auth()->user()->name
            ]);
        }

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

    public function getTarefasConsulta($id)
    {
        $tarefas = DB::table('tarefa AS t')
            ->join('tarefa_membro AS tm', 't.id', '=', 'tm.tarefa_id')
            ->join('admin AS a', 'tm.membro_id', '=', 'a.id')
            ->join('pessoasingular as p', 'a.pessoasingular_id', 'p.id')
            ->where('t.rel_type', 'consulta')
            ->where('t.rel_id', $id)
            ->select('t.*', 'p.nome as membro_nome', 'p.sobrenome as membro_sobre')
            ->get();

        return response()->json($tarefas);
    }

    private function criarTarefaConsulta($agenda, $agendaConsulta)
    {
        $tarefa = new \App\Models\Tarefa();
        $tarefa->rel_type = 'consulta';
        $tarefa->rel_id = $agenda->id;
        $tarefa->task_subject = 'Consulta: ' . $agendaConsulta->vc_tipo;
        $tarefa->project_status = 'pendente';
        $tarefa->prioridade = 'Média';
        $tarefa->inicio = $agenda->data;
        $tarefa->hora_inicio = $agenda->hora;
        $tarefa->hora_termino = date('H:i:s', strtotime($agenda->hora . ' +1 hour'));
        $tarefa->descricao = 'Tarefa criada automaticamente para consulta: ' . $agendaConsulta->vc_area;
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
