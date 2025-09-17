/**
 * JavaScript para gerenciar integrações do ecossistema
 * Moodle e Kanboard integrations
 * 
 * @package GestaoColetiva
 * @since 2.0.0
 */

(function($) {
    'use strict';

    // Variáveis globais
    window.GCIntegrations = {
        init: function() {
            this.initMoodleIntegration();
            this.initKanboardIntegration();
            this.bindEvents();
        },
        
        initMoodleIntegration: function() {
            // Carregar status da integração Moodle
            if ($('#gc-moodle-status').length) {
                this.loadMoodleStatus();
            }
        },
        
        initKanboardIntegration: function() {
            // Carregar status da integração Kanboard
            if ($('#gc-kanboard-status').length) {
                this.loadKanboardStatus();
            }
        },
        
        bindEvents: function() {
            var self = this;
            
            // Moodle events
            $('#gc-moodle-config').on('submit', function(e) {
                e.preventDefault();
                self.saveMoodleConfig();
            });
            
            $('#test-moodle-connection').on('click', function() {
                self.testMoodleConnection();
            });
            
            $('#sync-all-courses').on('click', function() {
                self.syncAllCourses();
            });
            
            $('#load-moodle-courses').on('click', function() {
                self.loadMoodleCourses();
            });
            
            // Kanboard events
            $('#gc-kanboard-config').on('submit', function(e) {
                e.preventDefault();
                self.saveKanboardConfig();
            });
            
            $('#test-kanboard-connection').on('click', function() {
                self.testKanboardConnection();
            });
            
            $('#sync-all-projects').on('click', function() {
                self.syncAllProjects();
            });
            
            $('#load-kanboard-projects').on('click', function() {
                self.loadKanboardProjects();
            });
        },
        
        // ========== MOODLE METHODS ==========
        
        loadMoodleStatus: function() {
            var self = this;
            
            $.get(gc_ajax.ajax_url, {
                action: 'gc_moodle_status',
                nonce: gc_ajax.nonce
            })
            .done(function(response) {
                if (response.success) {
                    self.displayMoodleStatus(response.data);
                } else {
                    self.showError('Erro ao carregar status do Moodle: ' + response.data);
                }
            })
            .fail(function() {
                self.showError('Erro de conexão ao verificar status do Moodle');
            });
        },
        
        displayMoodleStatus: function(status) {
            var statusHtml = '<div class="gc-status-grid">';
            
            // Status de configuração
            statusHtml += '<div class="gc-status-item ' + (status.configured ? 'gc-status-ok' : 'gc-status-error') + '">';
            statusHtml += '<strong>Configuração:</strong> ';
            statusHtml += status.configured ? '✅ Configurada' : '❌ Não configurada';
            statusHtml += '</div>';
            
            // Status de conexão
            if (status.configured) {
                statusHtml += '<div class="gc-status-item ' + (status.connection ? 'gc-status-ok' : 'gc-status-error') + '">';
                statusHtml += '<strong>Conexão:</strong> ';
                statusHtml += status.connection ? '✅ Conectado' : '❌ Erro de conexão';
                statusHtml += '</div>';
                
                // Informações do site
                if (status.connection && status.site_info) {
                    statusHtml += '<div class="gc-status-item gc-status-info">';
                    statusHtml += '<strong>Site Moodle:</strong> ' + (status.site_info.sitename || 'N/A');
                    statusHtml += '</div>';
                }
            }
            
            // Última sincronização
            if (status.last_sync) {
                statusHtml += '<div class="gc-status-item gc-status-info">';
                statusHtml += '<strong>Última Sincronização:</strong> ' + new Date(status.last_sync).toLocaleString('pt-BR');
                statusHtml += '</div>';
            }
            
            // Projetos sincronizados
            statusHtml += '<div class="gc-status-item gc-status-info">';
            statusHtml += '<strong>Projetos Sincronizados:</strong> ' + (status.synced_projects || 0);
            statusHtml += '</div>';
            
            statusHtml += '</div>';
            
            $('#gc-moodle-status').html(statusHtml);
        },
        
        saveMoodleConfig: function() {
            var self = this;
            var $form = $('#gc-moodle-config');
            var $button = $form.find('input[type="submit"]');
            
            $button.prop('disabled', true).val('Salvando...');
            
            $.post(gc_ajax.ajax_url, {
                action: 'gc_save_moodle_config',
                nonce: $form.find('input[name="gc_moodle_nonce"]').val(),
                moodle_url: $('#moodle_url').val(),
                moodle_api_token: $('#moodle_api_token').val(),
                moodle_default_fee: $('#moodle_default_fee').val()
            })
            .done(function(response) {
                if (response.success) {
                    self.showSuccess('Configurações salvas com sucesso!');
                    self.loadMoodleStatus();
                } else {
                    self.showError('Erro ao salvar: ' + response.data);
                }
            })
            .fail(function() {
                self.showError('Erro de conexão ao salvar configurações');
            })
            .always(function() {
                $button.prop('disabled', false).val('Salvar Configurações');
            });
        },
        
        testMoodleConnection: function() {
            var self = this;
            var $button = $('#test-moodle-connection');
            
            $button.prop('disabled', true).text('Testando...');
            
            $.post(gc_ajax.ajax_url, {
                action: 'gc_test_moodle_connection',
                nonce: gc_ajax.nonce
            })
            .done(function(response) {
                if (response.success) {
                    self.showSuccess('Conexão com Moodle bem-sucedida! Site: ' + (response.data.sitename || 'N/A'));
                } else {
                    self.showError('Erro na conexão: ' + response.data);
                }
            })
            .fail(function() {
                self.showError('Erro de conexão com o servidor');
            })
            .always(function() {
                $button.prop('disabled', false).text('Testar Conexão');
            });
        },
        
        syncAllCourses: function() {
            var self = this;
            var $button = $('#sync-all-courses');
            
            if (!confirm('Sincronizar todos os cursos? Esta operação pode demorar alguns minutos.')) {
                return;
            }
            
            $button.prop('disabled', true).text('Sincronizando...');
            
            $.post(gc_ajax.ajax_url, {
                action: 'gc_sync_all_courses',
                nonce: gc_ajax.nonce
            })
            .done(function(response) {
                if (response.success) {
                    self.showSuccess('Sincronização concluída! ' + response.data.synced + ' cursos processados.');
                    self.loadMoodleStatus();
                } else {
                    self.showError('Erro na sincronização: ' + response.data);
                }
            })
            .fail(function() {
                self.showError('Erro de conexão durante a sincronização');
            })
            .always(function() {
                $button.prop('disabled', false).text('Sincronizar Todos os Cursos');
            });
        },
        
        loadMoodleCourses: function() {
            var self = this;
            var $button = $('#load-moodle-courses');
            var $list = $('#moodle-courses-list');
            
            $button.prop('disabled', true).text('Carregando...');
            
            $.get(gc_ajax.ajax_url, {
                action: 'gc_get_moodle_courses',
                nonce: gc_ajax.nonce
            })
            .done(function(response) {
                if (response.success) {
                    self.displayMoodleCourses(response.data.courses);
                    $list.show();
                } else {
                    self.showError('Erro ao carregar cursos: ' + response.data);
                }
            })
            .fail(function() {
                self.showError('Erro de conexão ao carregar cursos');
            })
            .always(function() {
                $button.prop('disabled', false).text('Ver Cursos do Moodle');
            });
        },
        
        displayMoodleCourses: function(courses) {
            var self = this;
            var html = '<table class="widefat">';
            html += '<thead><tr>';
            html += '<th>ID</th><th>Nome</th><th>Categoria</th><th>Estudantes</th><th>Ações</th>';
            html += '</tr></thead><tbody>';
            
            courses.forEach(function(course) {
                if (course.id == 1) return; // Pular site principal
                
                html += '<tr>';
                html += '<td>' + course.id + '</td>';
                html += '<td><strong>' + course.fullname + '</strong><br><small>' + (course.shortname || '') + '</small></td>';
                html += '<td>' + (course.categoryname || 'N/A') + '</td>';
                html += '<td>' + (course.enrolledusercount || 0) + '</td>';
                html += '<td>';
                html += '<button class="button-secondary sync-course" data-course-id="' + course.id + '">Sincronizar</button> ';
                html += '<a href="' + (course.courseurl || '#') + '" target="_blank" class="button-secondary">Ver no Moodle</a>';
                html += '</td>';
                html += '</tr>';
            });
            
            html += '</tbody></table>';
            
            $('#moodle-courses-list .gc-courses-content').html(html);
            
            // Bind eventos para sincronização individual
            $('.sync-course').on('click', function() {
                self.syncSingleCourse($(this).data('course-id'));
            });
        },
        
        syncSingleCourse: function(courseId) {
            var self = this;
            var $button = $('.sync-course[data-course-id="' + courseId + '"]');
            
            $button.prop('disabled', true).text('Sincronizando...');
            
            $.post(gc_ajax.ajax_url, {
                action: 'gc_sync_single_course',
                nonce: gc_ajax.nonce,
                course_id: courseId
            })
            .done(function(response) {
                if (response.success) {
                    self.showSuccess('Curso sincronizado com sucesso! Projeto ID: ' + response.data.projeto_id);
                } else {
                    self.showError('Erro ao sincronizar curso: ' + response.data);
                }
            })
            .fail(function() {
                self.showError('Erro de conexão ao sincronizar curso');
            })
            .always(function() {
                $button.prop('disabled', false).text('Sincronizar');
            });
        },
        
        // ========== KANBOARD METHODS ==========
        
        loadKanboardStatus: function() {
            var self = this;
            
            $.get(gc_ajax.ajax_url, {
                action: 'gc_kanboard_status',
                nonce: gc_ajax.nonce
            })
            .done(function(response) {
                if (response.success) {
                    self.displayKanboardStatus(response.data);
                } else {
                    self.showError('Erro ao carregar status do Kanboard: ' + response.data);
                }
            })
            .fail(function() {
                self.showError('Erro de conexão ao verificar status do Kanboard');
            });
        },
        
        displayKanboardStatus: function(status) {
            var statusHtml = '<div class="gc-status-grid">';
            
            // Status de configuração
            statusHtml += '<div class="gc-status-item ' + (status.configured ? 'gc-status-ok' : 'gc-status-error') + '">';
            statusHtml += '<strong>Configuração:</strong> ';
            statusHtml += status.configured ? '✅ Configurada' : '❌ Não configurada';
            statusHtml += '</div>';
            
            // Status de conexão
            if (status.configured) {
                statusHtml += '<div class="gc-status-item ' + (status.connection ? 'gc-status-ok' : 'gc-status-error') + '">';
                statusHtml += '<strong>Conexão:</strong> ';
                statusHtml += status.connection ? '✅ Conectado' : '❌ Erro de conexão';
                statusHtml += '</div>';
                
                // Versão do Kanboard
                if (status.connection && status.version) {
                    statusHtml += '<div class="gc-status-item gc-status-info">';
                    statusHtml += '<strong>Versão Kanboard:</strong> ' + status.version;
                    statusHtml += '</div>';
                }
            }
            
            // Configurações de custos
            statusHtml += '<div class="gc-status-item gc-status-info">';
            statusHtml += '<strong>Taxa por Hora:</strong> R$ ' + parseFloat(status.hourly_rate || 0).toFixed(2);
            statusHtml += '</div>';
            
            statusHtml += '<div class="gc-status-item gc-status-info">';
            statusHtml += '<strong>Taxa por Score:</strong> R$ ' + parseFloat(status.score_rate || 0).toFixed(2);
            statusHtml += '</div>';
            
            // Projetos sincronizados
            statusHtml += '<div class="gc-status-item gc-status-info">';
            statusHtml += '<strong>Projetos Sincronizados:</strong> ' + (status.synced_projects || 0);
            statusHtml += '</div>';
            
            statusHtml += '</div>';
            
            $('#gc-kanboard-status').html(statusHtml);
        },
        
        // ========== UTILITY METHODS ==========
        
        showSuccess: function(message) {
            this.showNotice(message, 'success');
        },
        
        showError: function(message) {
            this.showNotice(message, 'error');
        },
        
        showNotice: function(message, type) {
            var $notice = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
            $('.wrap h1').after($notice);
            
            // Auto-dismiss após 5 segundos
            setTimeout(function() {
                $notice.fadeOut(function() {
                    $notice.remove();
                });
            }, 5000);
        }
    };

    // Inicializar quando documento estiver pronto
    $(document).ready(function() {
        GCIntegrations.init();
    });

})(jQuery);