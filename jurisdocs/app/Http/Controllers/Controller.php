<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\AgendaNotificacao;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Imposto;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    public function common_check_exist(Request $request)
    {

        if ($request->id == "") {
            if ($request->condition_db_field != "") {
                $count = DB::table($request->table)
                    ->where($request->db_field, '=', $request->form_field)
                    ->where($request->condition_db_field, '=', $request->condition_form_field)
                    // ->where('advocate_id',$advocate_id)
                    ->where('activo', 'S')
                    ->count();
            } else {
                $count = DB::table($request->table)
                    ->where($request->db_field, '=', $request->form_field)
                    // ->where('advocate_id',$advocate_id)
                    ->where('activo', 'S')
                    ->count();
            }
            if ($count == 0) {
                return 'true';
            } else {
                return 'false';
            }
        } else {
            if ($request->condition_db_field != "") {

                $count = DB::table($request->table)
                    ->where($request->db_field, '=', $request->form_field)
                    ->where('id', '<>', $request->id)
                    ->where($request->condition_db_field, '=', $request->condition_form_field)
                    // ->where('advocate_id',$advocate_id)
                    ->where('activo', 'S')
                    ->count();
            } else {
                $count = DB::table($request->table)
                    ->where($request->db_field, '=', $request->form_field)
                    ->where('id', '<>', $request->id)
                    // ->where('advocate_id',$advocate_id)
                    ->where('activo', 'S')
                    ->count();
            }

            if ($count == 0) {
                return 'true';
            } else {
                return 'false';
            }
        }
    }

    public function getStateByCountry(Request $request)
    {
        $records = DB::table('provincia')->where('pais_id', $request->id)->get();
        return view('admin.include.modal_get_option', ['records' => $records]);
    }

    public function getCitiesByState(Request $request)
    {
        $records = DB::table('municipio')->where('provincia_id', $request->id)->get();
        return view('admin.include.modal_get_option', ['records' => $records]);
    }

    public function getCaseSubType(Request $request)
    {
        $records = DB::table('case_types')
            ->where('parent_id', $request->id)
            ->where('is_active', 'Yes')
            ->orderBy('case_type_name', 'asc')
            ->get();
        foreach ($records as $record) {
            echo '<option value="' . $record->id . '">' . $record->case_type_name . '</option>';
        }
    }

    public function getCourt(Request $request)
    {

        $records = DB::table('courts')
            ->where('court_type_id', $request->id)
            ->where('is_active', 'Yes')
            ->orderBy('court_name', 'asc')
            ->get();
        foreach ($records as $record) {
            echo '<option value="' . $record->id . '">' . $record->court_name . '</option>';
        }
    }

    public function getData(Request $request)
    {
        dd($request);
    }

    public function advocateSetUpWizard()
    {
        $advocate_id = $this->getLoginUserId();
        $detail = Admin::findorfail($advocate_id);
        $country = DB::table('countries')->where('id', 101)->first();
        $states = DB::table('states')->where('country_id', 101)->get();

        return view('admin.client-user.client_setup_wizard', ['detail' => $detail, 'country' => $country, 'advocate_id' => $advocate_id, 'states' => $states]);
    }

    public function getTaxById(Request $request)
    {


        $tax = $request->id;

        $taxs = Imposto::where('activo', 'S')->where('nome', $tax)->get();


        $thml = '<option value="0" taxsepara="" taxrate="0.00">' . $tax . ' 0 %</option>';
        if (!empty($taxs) && count($taxs)) {
            foreach ($taxs as $key => $value) {
                $thml .= '<option value="' . $value->id . '" taxsepara="' . $value->name . '" taxrate="' . $value->per . '">' . $value->name . ' ' . $value->per . ' %</option>';
            }
        }

        return $thml;
    }

    //    public function getLoginUserId() {
    //
    //        if (Auth::guard('admin')->user()) {
    //            $type = auth()->user();
    //            if ($type->is_user_type == 'ADVOCATE') {
    //                return $type->id;
    //            } elseif ($type->is_user_type == 'STAFF') {
    //                return $type->advocate_id;
    //            }
    //        } elseif (Auth::guard('superadmin')->user()) {
    //            return 0;
    //        }
    //    }

    public function getLoginUserNameById($id)
    {

        if ($id != '') {
            $name = DB::table('admin')->where('id', $id)->first();
            if (!empty($name)) {
                $fullname = $name->first_name . ' ' . $name->last_name;
                return $fullname;
            } else {
                return 'N/A';
            }
        } else {
            return 'N/A';
        }
    }

    public function common_change_state(Request $request)
    {
        $id = $request->id;
        $status = $request->status;
        $table = $request->table;
        if ($table == 'agenda') {
            // Buscar status anterior
            $agenda = DB::table('agenda')->where('id', $id)->first();
            $statusAnterior = $agenda ? $agenda->activo : null;

            $change = DB::table($table)->where('id', $id)->update(['activo' => $status]);

            // Criar notificação e disparar job para envio de email
            if ($statusAnterior !== $status) {
                $statusTraduzido = $this->traduzirStatusAgenda($status);
                $mensagem = "Status do agendamento alterado de {$this->traduzirStatusAgenda($statusAnterior)} para {$statusTraduzido}";
                $titulo = "Status Alterado: {$statusTraduzido}";
                $emailPadrao = $this->criarCorpoEmailPadrao($id, $status, $statusAnterior);
                AgendaNotificacao::criarNotificacao($id, 'status_alterado', $mensagem, $titulo, $emailPadrao);
            }
        }
        if ($table == 'payment_receiveds') {
            $change = DB::table($table)->where('id', $id)->update(['status' => $status]);
            $agenda_id = DB::table('agenda')
                ->join('factura', 'agenda.id', 'factura.agenda_id')
                ->join('payment_receiveds', 'factura.id', 'payment_receiveds.factura_id')
                ->where('payment_receiveds.id', $id)
                ->select('agenda.id', 'agenda.activo')
                ->first();

            if ($agenda_id) {
                $statusTraduzido = $this->traduzirStatusAgenda($status);
                $mensagem = "Status do agendamento alterado de {$this->traduzirStatusAgenda($statusAnterior)} para {$statusTraduzido}";
                $titulo = "Status Alterado: {$statusTraduzido}";

                $statusAnterior =   $agenda_id->activo;
                if ($status == 'em analise' || $status == 'rejeitado' || $status == 'pendente') {
                    $change_agenda = DB::table('agenda')->where('id', $agenda_id->id)->update(['activo' => 'PENDING']);
                    $emailPadrao = $this->criarCorpoEmailPadrao($id, $status, $statusAnterior);
                    AgendaNotificacao::criarNotificacao($id, 'status_alterado', $mensagem, $titulo, $emailPadrao);
                } else {
                    $change_agenda = DB::table('agenda')->where('id', $agenda_id->id)->update(['activo' => 'OPEN']);
                    $emailPadrao = $this->criarCorpoEmailPadrao($id, $status, $statusAnterior);
                    AgendaNotificacao::criarNotificacao($id, 'status_alterado', $mensagem, $titulo, $emailPadrao);
                }
            }
        }
        if ($change) {
            echo json_encode(array("status" => TRUE));
        } else {
            echo json_encode(array("status" => FALSE));
        }
    }

    public function getClientCasesTotal($client_id)
    {
        $records = DB::table('processo')->where('cliente_id', $client_id)->count();
        return $records;
    }

    private function traduzirStatusAgenda($status)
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

    public function criarCorpoEmailPadrao($agendaId, $novoStatus = null, $statusAnterior = null)
    {
        $agenda = DB::table('agenda')
            ->leftJoin('cliente', 'agenda.cliente_id', '=', 'cliente.id')
            ->leftJoin('admin', 'agenda.advogado_id', '=', 'admin.id')
            ->leftJoin('pessoasingular as ps', 'admin.pessoasingular_id', '=', 'ps.id')
            ->select('agenda.*', 'cliente.nome as cliente_nome', 'ps.nome as advogado_nome', 'ps.sobrenome as advogado_sobrenome')
            ->where('agenda.id', $agendaId)
            ->first();

        if (!$agenda) {
            return [
                'titulo' => 'Notificação de Agendamento',
                'corpo' => 'Agendamento atualizado.'
            ];
        }

        $dados = [
            'titulo' => 'Alteração de Status',
            'cliente_nome' => $agenda->cliente_nome ?? 'Cliente',
            'advogado_nome' => ($agenda->advogado_nome) . ' ' . ($agenda->advogado_sobrenome),
            'data_agendamento' => $agenda->data ? date('d/m/Y H:i', strtotime($agenda->data . ' ' . $agenda->hora)) : 'Data não disponível',
            'status' => $this->traduzirStatusAgenda($agenda->activo),
            'novo_status' => $novoStatus ? $this->traduzirStatusAgenda($novoStatus) : null,
            'status_anterior' => $statusAnterior ? $this->traduzirStatusAgenda($statusAnterior) : null
        ];

        $corpo = view('emails.agendamento-alterado', $dados)->render();

        return [
            'titulo' => $dados['titulo'],
            'corpo' => $corpo
        ];
    }
}
