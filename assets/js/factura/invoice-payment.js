"use strict";

function checkDependency() {
    var getVal = $("#method").val();
    if (getVal == 'Cash' || getVal == '') {
        return false;
    } else {
        return true;
    }
}

function checkDateDependency() {
    var getVal = $("#method").val();
    if (getVal != 'Cheque') {
        return false;
    } else {
        return true;
    }
}

var token = $('#token-value').val();
var date_format_datepiker = $('#date_format_datepiker').val();
var method_ = $('#method_').val();
var url = $('#url').val();
var FormControlsClient = {

    init: function () {
        var btn = $("form :submit");
        $("#form_payment").validate({
            rules: {
                amount: {
                    required: true,
                    number: true
                },
                receive_date: {
                    required: true,
                },
                method: {
                    required: true,
                }
            },
            messages: {
                amount: {
                    required: "Por favor digite o valor.",
                    number: "Por favor, digite um numero valido"
                },
                receive_date: {
                    required: "Precisa selecionar a data.",
                },

                method: {
                    required: "Selecione o metodo de pagamento.",
                }
            },

            errorPlacement: function (error, element) {
                error.appendTo(element.parent()).addClass('text-danger');
            }, submitHandler: function () {
                $('#btn_loader').removeClass('hide');
                $("button[name='judge_type_btn']").attr("disabled", "disabled");
                //Add data using ajax
                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    }
                });
                var formData = new FormData();
                formData.append('amount', $('#amount').val());
                formData.append('receive_date', $('#receive_date').val());
                formData.append('method', $('#method').val());
                formData.append('referance_number', $('#referance_number').val());
                formData.append('note', $('#note').val());
                formData.append('invoice_id', $('#invoice_id').val());
                
                // Adicionar arquivo se selecionado
                var comprovantivoFile = $('#comprovativo')[0].files[0];
                if (comprovantivoFile) {
                    formData.append('comprovativo', comprovantivoFile);
                }
                
                $.ajax({
                    url: url,
                    method: method_,
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function (result) {
                        if (result.error) {
                            location.reload();
                            message.fire({
                                type: 'error',
                                title: 'Erro',
                                text: 'Erro.',
                            });
                        } else {
                            $('.alert-danger').hide();
                            $('#clientPaymentreceivemodal').modal('hide');
                            location.reload();

                            message.fire({
                                type: 'success',
                                title: 'Success',
                                text: 'Pagamento criado com sucesso.',
                            });
                        }
                    }
                });

            }
        })

    }

};
jQuery(document).ready(function () {
    FormControlsClient.init();

    $('#method').on('change', function () {
        var getVal = this.value;
        if (getVal == 'Cash' || getVal == '') {
            $("#show_cheque_date").addClass('hide');
            $("#show_star").addClass('hide');
        } else if (getVal == 'Cheque') {
            $("#show_cheque_date").removeClass('hide');
            $("#show_star").removeClass('hide');
        } else {
            $("#show_cheque_date").addClass('hide');
            $("#show_star").removeClass('hide');
        }
    });

    $('.date1').datepicker({
        format: date_format_datepiker,
        autoclose: "close",
        todayHighlight: true,
    });
    $('#cheque_date').datepicker({
        format: date_format_datepiker,
        autoclose: "close",
        todayHighlight: true,
    });

});






