/**
 * Quando e como uma despesa é paga: agora ou em outro dia, de uma vez, em parcelas ou de forma
 * recorrente. Os mesmos campos nas páginas públicas e nas administrativas.
 */
(function($) {
    'use strict';
    
    var opcoes = '<option value="mensal">Mensal</option><option value="trimestral">Trimestral</option><option value="anual">Anual</option>';
    
    var html = '<div class="gc-pagamento">'
        + '<p><label>Forma de pagamento:<br><select name="pagamento">'
        + '<option value="unico">Pagamento único</option>'
        + '<option value="parcelado">Parcelado</option>'
        + '<option value="recorrente">Recorrente, sem data para terminar</option>'
        + '</select></label></p>'
        + '<p><label><span class="gc-rotulo-data">Data do pagamento:</span><br><input type="date" name="data_prevista" min="1990-01-01" max="2100-12-31"></label><br>'
        + '<small>Pode ser uma data passada ou futura. Sem data, vale hoje.</small></p>'
        + '<p class="gc-so-parcelado"><label>Número de parcelas:<br><input type="number" name="parcelas" min="2" max="60" step="1" value="2" required></label></p>'
        + '<p class="gc-so-parcelado gc-so-recorrente"><label>Intervalo:<br><select name="intervalo">' + opcoes + '</select></label></p>'
        + '<p class="gc-so-recorrente"><label>Estimativa mínima (R$), se o valor varia:<br><input type="number" name="valor_minimo" min="0.01" step="0.01"></label></p>'
        + '<p class="gc-so-recorrente"><label>Estimativa máxima (R$), se o valor varia:<br><input type="number" name="valor_maximo" min="0.01" step="0.01"></label></p>'
        + '<p class="gc-pagamento-resumo" aria-live="polite" style="padding: 8px 12px; background: #f0f6fc; border-left: 4px solid #0a5a8c;"></p>'
        + '</div>';
    
    function reais(centavos) {
        return 'R$ ' + (centavos / 100).toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }
    
    function centavos(campo) {
        return Math.round((parseFloat(campo.val()) || 0) * 100);
    }
    
    function hoje() {
        var d = new Date();
        return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2);
    }
    
    /**
     * Mostra os campos em $lugar e mantém coerentes o resumo e a exigência do comprovante
     *
     * @param {jQuery} $form Formulário, com os campos "valor" e "anexos[]"
     * @param {jQuery} $lugar Onde pôr os campos
     */
    window.gc_campos_pagamento = function($form, $lugar) {
        $lugar.html(html);
        
        var campo = function(nome) {
            return $form.find('[name="' + nome + '"]');
        };
        
        var atualizar = function() {
            // Escondido quando o lançamento é uma receita
            var ativo = !$lugar.prop('hidden');
            var forma = campo('pagamento').val();
            $lugar.find(':input').prop('disabled', !ativo);
            $lugar.find('.gc-so-parcelado, .gc-so-recorrente').each(function() {
                var mostrar = $(this).hasClass('gc-so-' + forma);
                $(this).toggle(mostrar).find(':input').prop('disabled', !ativo || !mostrar);
            });
            if (!ativo) {
                return;
            }
            
            var data = campo('data_prevista').val();
            var futuro = !!data && data > hoje();
            var passado = !!data && data < hoje();
            campo('anexos[]').prop('required', !futuro);
            $form.find('.gc-ajuda-comprovante').text(futuro
                ? 'Ainda não é preciso: anexe quando pagar. Sem ele, a despesa não pode ser efetivada.'
                : 'Obrigatório. Qualquer pessoa que possa ver o fundo poderá abrir.');
            $lugar.find('.gc-rotulo-data').text(forma === 'unico' ? 'Data do pagamento:' : 'Data do primeiro pagamento:');
            
            var valor = centavos(campo('valor'));
            var quando = futuro || passado ? 'em ' + data.split('-').reverse().join('/') : 'hoje';
            var texto = '';
            var erro = '';
            if (forma === 'parcelado') {
                var parcelas = Math.max(2, Math.min(60, parseInt(campo('parcelas').val(), 10) || 2));
                var sobra = valor % parcelas;
                texto = 'O valor é o total: ' + parcelas + ' parcelas de ' + reais(Math.floor(valor / parcelas))
                    + (sobra ? ' (R$ 0,01 a mais em ' + sobra + ')' : '') + ', a primeira ' + quando + '.'
                    + (passado ? ' As que já venceram também são registradas; cada uma precisa do seu comprovante para ser efetivada.' : '');
            } else if (forma === 'recorrente') {
                var minimo = centavos(campo('valor_minimo')) || valor;
                var maximo = centavos(campo('valor_maximo')) || valor;
                texto = 'O valor é o esperado em cada pagamento: ' + reais(valor)
                    + (minimo !== maximo ? ', entre ' + reais(minimo) + ' e ' + reais(maximo) : '')
                    + ', o primeiro ' + quando + '. Continua até alguém cancelar.'
                    + (passado ? ' Os pagamentos entre essa data e hoje não são criados.' : '');
                if (valor && (minimo > valor || maximo < valor)) {
                    erro = 'O valor esperado precisa ficar entre o mínimo e o máximo.';
                }
            } else if (futuro) {
                texto = 'Entra na previsão ' + quando + '.';
            } else if (passado) {
                texto = 'Entra nas contas ' + quando + ', depois de efetivada.';
            }
            campo('valor')[0].setCustomValidity(erro);
            $lugar.find('.gc-pagamento-resumo').text(erro || (valor || forma === 'unico' ? texto : '')).toggle(!!(erro || (texto && (valor || forma === 'unico'))));
        };
        
        $form.on('input change', '[name="valor"], .gc-pagamento :input', atualizar);
        atualizar();
        return atualizar;
    };
})(jQuery);
