/**
 * JavaScript para integrações do plugin Gestão Coletiva
 * Moodle integration removed - functionality moved to Quilombo Laboratorio plugin
 */

jQuery(document).ready(function($) {
    
    var GC_Integrations = {
        
        init: function() {
            this.bindEvents();
            this.showMoodleDeprecatedMessage();
        },
        
        bindEvents: function() {
            var self = this;
            
            // Placeholder for future integrations
            console.log('GC Integrations initialized - Moodle functionality removed');
        },
        
        showMoodleDeprecatedMessage: function() {
            // Show deprecation message if any Moodle elements are present
            if ($('#gc-moodle-status').length) {
                $('#gc-moodle-status').html(
                    '<div class="notice notice-warning inline">' +
                    '<p><strong>Aviso:</strong> A integração com Moodle foi movida para o plugin Quilombo Laboratório. ' +
                    'Esta página será removida em uma próxima versão.</p>' +
                    '</div>'
                );
            }
        },
        
        showSuccess: function(message) {
            this.showNotice(message, 'success');
        },
        
        showError: function(message) {
            this.showNotice(message, 'error');
        },
        
        showNotice: function(message, type) {
            var $notice = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
            $('.wrap h1').after($notice);
            
            setTimeout(function() {
                $notice.fadeOut();
            }, 5000);
        }
    };
    
    GC_Integrations.init();
    
});