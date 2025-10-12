<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\Agenda;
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
                $processar =  $this->processarMudancaStatus($agenda, $statusAnterior, $status);
                $user = auth()->user();
                ActivityLog::log('ALTERAR', "{$user->name} alterou status da agenda #{$agenda->id} de {$this->traduzirStatus($statusAnterior)} para {$this->traduzirStatus($status)}");
            }
        }
        if ($table == 'payment_receiveds') {
            $change = DB::table($table)->where('id', $id)->update(['status' => $status]);
            $agenda_id = DB::table('agenda')
                ->join('factura', 'agenda.id', 'factura.agenda_id')
                ->join('payment_receiveds', 'factura.id', 'payment_receiveds.factura_id')
                ->where('payment_receiveds.id', $id)
                ->select('agenda.*')
                ->first();

            if ($agenda_id) {
                $statusAnterior = $agenda_id->activo;
                if ($status == 'Em análise' || $status == 'Rejeitado' || $status == 'pendente') {
                    $change_agenda = DB::table('agenda')->where('id', $agenda_id->id)->update(['activo' => 'PENDING']);
                } elseif ($status == 'Aprovado') {
                    $change_agenda = DB::table('agenda')->where('id', $agenda_id->id)->update(['activo' => 'OPEN']);
                }
                $processar =  $this->processarMudancaStatus($agenda_id, $statusAnterior, $status);
                $user = auth()->user();
                ActivityLog::log('ALTERAR', "{$user->name} alterou status da agenda #{$agenda_id->id} de {$this->traduzirStatus($statusAnterior)} para {$this->traduzirStatus($status)}");
            }
        }
        if ($processar) {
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

    private function processarMudancaStatus($agenda_id, $statusAnterior, $novoStatus)
    {
        $agenda = Agenda::with(['cliente', 'advogado'])->find($agenda_id->id);
        $clienteNome = $agenda->cliente ? $agenda->cliente->nome : 'Cliente';
        $advogadoNome = $agenda->advogado && $agenda->advogado->admin && $agenda->advogado->admin->pessoasingular
            ? $agenda->advogado->admin->pessoasingular->nome . ' ' . $agenda->advogado->admin->pessoasingular->sobrenome
            : 'Advogado';

        $dataFormatada = date('d/m/Y H:i', strtotime($agenda->data . ' ' . $agenda->hora));

        $mensagem = "Status do agendamento com {$clienteNome} foi alterado de {$this->traduzirStatus($statusAnterior)} para {$this->traduzirStatus($novoStatus)} - Data: {$dataFormatada}";
        $titulo = "Status Alterado - Agendamento";

        $dadosEmail = [
            'status_anterior' => $statusAnterior,
            'novo_status' => $novoStatus,

        ];

        return AgendaNotificacao::criarNotificacao(
            $agenda->id,
            'status_alterado',
            $mensagem,
            $titulo,
            $dadosEmail
        );
    }

    private function traduzirStatus($status)
    {
        $traducoes = [
            'OPEN' => 'Aberto',
            'CANCEL BY CLIENT' => 'Cancelado pelo Cliente',
            'CANCEL BY ADVOCA' => 'Cancelado pelo Advogado',
            'COMPLETED' => 'Concluído',
            'TO FORWARD' => 'Encaminhado',
            'SERVED'=> 'Cliente Atendido',
            'PENDING' => 'Pendente',
            'CLOSED' => 'Fechado',
        ];

        return $traducoes[$status] ?? $status;
    }
}
