$(document).ready(function() {
    // Validação para formulário de novo cliente
    function validateNewClientStep1() {
        let isValid = true;
        
        // Validar advogado
        if (!$('#new_select_advogado').val()) {
            showError('#new_select_advogado', 'Seleccione um advogado');
            isValid = false;
        }
        
        // Validar motivo
        if (!$('#new_vc_motivo').val().trim()) {
            showError('#new_vc_motivo', 'Motivo da reunião é obrigatório');
            isValid = false;
        }
        
        // Validar data
        if (!$('#new_data').val()) {
            showError('#new_data', 'Data é obrigatória');
            isValid = false;
        }
        
        // Validar hora
        if (!$('#new_hora').val()) {
            showError('#new_hora', 'Horário é obrigatório');
            isValid = false;
        }
        
        // Validar plataforma
        if (!$('#new_vc_plataforma').val()) {
            showError('#new_vc_plataforma', 'Plataforma é obrigatória');
            isValid = false;
        }
        
        return isValid;
    }
    
    function validateNewClientStep2() {
        let isValid = true;
        
        // Validar nome completo
        if (!$('#new_full_name').val().trim()) {
            showError('#new_full_name', 'Nome completo é obrigatório');
            isValid = false;
        }
        
        // Validar email
        const email = $('#new_email').val().trim();
        if (!email) {
            showError('#new_email', 'Email é obrigatório');
            isValid = false;
        } else if (!isValidEmail(email)) {
            showError('#new_email', 'Email inválido');
            isValid = false;
        }
        
        return isValid;
    }
    
    function validateNewClientStep3() {
        let isValid = true;
        
        // Validar forma de pagamento
        if (!$('#new_forma_pagamento').val()) {
            showError('#new_forma_pagamento', 'Forma de pagamento é obrigatória');
            isValid = false;
        }
        
        // Validar custo (se SuperAdmin)
        if ($('#new_custo').length && !$('#new_custo').val().trim()) {
            showError('#new_custo', 'Custo é obrigatório');
            isValid = false;
        }
        
        // Validar comprovativo
        if (!$('#new_comprovativo')[0].files.length) {
            showError('#new_comprovativo', 'Comprovativo é obrigatório');
            isValid = false;
        }
        
        // Validar termos
        if (!$('#new_it_termo').is(':checked')) {
            showError('#new_it_termo', 'Deve aceitar os termos');
            isValid = false;
        }
        
        toggleSaveButton();
        
        return isValid;
    }
    
    // Navegação entre steps
    $(document).on('click', '.btn-next-new', function() {
        const currentStep = getCurrentStep();
        let canProceed = false;
        
        switch(currentStep) {
            case 1:
                canProceed = validateNewClientStep1();
                break;
            case 2:
                canProceed = validateNewClientStep2();
                break;
            case 3:
                canProceed = validateNewClientStep3();
                break;
        }
        
        if (canProceed) {
            nextStep();
        }
    });
    
    $(document).on('click', '.btn-prev-new', function() {
        prevStep();
    });
    
    // Funções auxiliares
    function showError(selector, message) {
        $(selector).addClass('is-invalid');
        $(selector).next('.invalid-feedback').remove();
        $(selector).after('<div class="invalid-feedback">' + message + '</div>');
    }
    
    function isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }
    
    function getCurrentStep() {
        return $('.tab-pane.active').index() + 1;
    }
    
    function nextStep() {
        const current = $('.tab-pane.active');
        const next = current.next('.tab-pane');
        
        if (next.length) {
            current.removeClass('active');
            next.addClass('active');
            
            // Atualizar navegação
            const currentIndex = current.index();
            $('.nav-tabs li').eq(currentIndex).removeClass('active');
            $('.nav-tabs li').eq(currentIndex + 1).addClass('active');
        }
    }
    
    function prevStep() {
        const current = $('.tab-pane.active');
        const prev = current.prev('.tab-pane');
        
        if (prev.length) {
            current.removeClass('active');
            prev.addClass('active');
            
            // Atualizar navegação
            const currentIndex = current.index();
            $('.nav-tabs li').eq(currentIndex).removeClass('active');
            $('.nav-tabs li').eq(currentIndex - 1).addClass('active');
        }
    }
    
    // Controlar botão de salvar baseado nos termos
    function toggleSaveButton() {
        const isTermsChecked = $('#new_it_termo').is(':checked');
        $('.btn-save-new').prop('disabled', !isTermsChecked);
    }
    
    // Monitorar checkbox dos termos
    $(document).on('change', '#new_it_termo', function() {
        toggleSaveButton();
    });
    
    // Inicializar estado do botão
    toggleSaveButton();
    
    // Limpar erros ao digitar
    $(document).on('input change', 'input, select, textarea', function() {
        $(this).removeClass('is-invalid');
        $(this).next('.invalid-feedback').remove();
    });
});