"use strict";

var token = $('#token-value').val();
var DatatableRemoteAjaxDemo = function () {

    var lsitDataInTable = function () {
        var t;

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });
        t = $('#clientDataTable').DataTable({
            "processing": true,
            "serverSide": true,
            "stateSave": true,
            "lengthMenu": [10, 25, 50],
            "responsive": true,
            "oLanguage": {sProcessing: "<div class='loader-container'><div id='loader'></div></div>"},
            "width": 200,
            // "iDisplayLength": 2,
            "ajax": {
                "url": $('#clientDataTable').attr('data-url'),
                "dataType": "json",
                "type": "POST",
                "data": function (d) {
                    return $.extend({}, d, {});
                }
            },
            "order": [
                [0, "desc"]
            ],
            "columns": [{
                "data": "id"
            },

                {
                    "data": "task_subject"

                },
                {
                    "data": "case",
                    "orderable": false
                },
                {
                    "data": "start_date"
                },
                {
                    "data": "hora_inicio"
                },
                
                {
                    "data": "hora_termino"
                },
                
                {
                    "data": "members",
                    "orderable": false,
                },
                {
                    "data": "status",
                    "orderable": false,
                },
                {
                    "data": "priority",
                    "orderable": false,
                },

                {
                    "data": "action",
                    "orderable": false,
                }
            ]
        })

    }

    //== Public Functions
    return {
        // public functions
        init: function () {
            lsitDataInTable();
        }
    };
}();
jQuery(document).ready(function () {
    DatatableRemoteAjaxDemo.init();
    
    // Handler para mudança de status
    $(document).on('change', '.task-status-select', function() {
        var taskId = $(this).data('task-id');
        var newStatus = $(this).val();
        var selectElement = $(this);
        
        $.ajax({
            url: '/bs/admin/tasks/update-status',
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                task_id: taskId,
                status: newStatus
            },
            success: function(response) {
                if(response.success) {
                    // Mostrar mensagem de sucesso
                    if(typeof message !== 'undefined') {
                        message.fire({
                            type: 'success',
                            title: 'Sucesso',
                            text: response.message
                        });
                    }
                } else {
                    // Reverter seleção em caso de erro
                    selectElement.val(selectElement.data('original-value'));
                }
            },
            error: function() {
                // Reverter seleção em caso de erro
                selectElement.val(selectElement.data('original-value'));
                if(typeof message !== 'undefined') {
                    message.fire({
                        type: 'error',
                        title: 'Erro',
                        text: 'Erro ao atualizar status da tarefa'
                    });
                }
            }
        });
    });
    
    // Armazenar valor original para reverter em caso de erro
    $(document).on('focus', '.task-status-select', function() {
        $(this).data('original-value', $(this).val());
    });
});
