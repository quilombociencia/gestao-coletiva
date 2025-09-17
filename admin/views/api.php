<?php
if (!defined('ABSPATH')) {
    exit;
}

$api_base_url = home_url('/wp-json/gestao-coletiva/v1/');
?>

<div class="wrap">
    <h1 class="wp-heading-inline">
        🔌 <?php _e('API REST - Gestão Coletiva', 'gestao-coletiva'); ?>
    </h1>
    
    <p class="description">
        <?php _e('Documentação e ferramentas para integração com sistemas externos via API REST.', 'gestao-coletiva'); ?>
    </p>
    
    <hr class="wp-header-end">
    
    <!-- Informações Básicas -->
    <div class="gc-api-info">
        <div class="postbox">
            <div class="postbox-header">
                <h2><?php _e('Informações da API', 'gestao-coletiva'); ?></h2>
            </div>
            <div class="inside">
                <table class="form-table">
                    <tr>
                        <th scope="row"><?php _e('Base URL:', 'gestao-coletiva'); ?></th>
                        <td>
                            <code><?php echo esc_html($api_base_url); ?></code>
                            <button class="button button-small gc-copy-url" data-url="<?php echo esc_attr($api_base_url); ?>">
                                <?php _e('Copiar', 'gestao-coletiva'); ?>
                            </button>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Versão:', 'gestao-coletiva'); ?></th>
                        <td>1.0</td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Formato:', 'gestao-coletiva'); ?></th>
                        <td>JSON</td>
                    </tr>
                    <tr>
                        <th scope="row"><?php _e('Autenticação:', 'gestao-coletiva'); ?></th>
                        <td>WordPress (Cookie/Nonce, Application Password)</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Endpoints Principais -->
    <div class="gc-api-endpoints">
        <div class="postbox">
            <div class="postbox-header">
                <h2><?php _e('Endpoints Principais', 'gestao-coletiva'); ?></h2>
            </div>
            <div class="inside">
                <div class="gc-endpoints-grid">
                    
                    <!-- Informações da API -->
                    <div class="gc-endpoint-card">
                        <div class="gc-endpoint-method get">GET</div>
                        <div class="gc-endpoint-info">
                            <h4>/info</h4>
                            <p><?php _e('Informações gerais da API e endpoints disponíveis', 'gestao-coletiva'); ?></p>
                            <button class="button button-small gc-test-endpoint" data-url="<?php echo esc_attr($api_base_url . 'info'); ?>">
                                <?php _e('Testar', 'gestao-coletiva'); ?>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Listar Projetos -->
                    <div class="gc-endpoint-card">
                        <div class="gc-endpoint-method get">GET</div>
                        <div class="gc-endpoint-info">
                            <h4>/projetos</h4>
                            <p><?php _e('Lista projetos públicos com filtros opcionais', 'gestao-coletiva'); ?></p>
                            <button class="button button-small gc-test-endpoint" data-url="<?php echo esc_attr($api_base_url . 'projetos'); ?>">
                                <?php _e('Testar', 'gestao-coletiva'); ?>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Estatísticas -->
                    <div class="gc-endpoint-card">
                        <div class="gc-endpoint-method get">GET</div>
                        <div class="gc-endpoint-info">
                            <h4>/estatisticas</h4>
                            <p><?php _e('Estatísticas consolidadas de todos os projetos públicos', 'gestao-coletiva'); ?></p>
                            <button class="button button-small gc-test-endpoint" data-url="<?php echo esc_attr($api_base_url . 'estatisticas'); ?>">
                                <?php _e('Testar', 'gestao-coletiva'); ?>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Projeto Individual -->
                    <div class="gc-endpoint-card">
                        <div class="gc-endpoint-method get">GET</div>
                        <div class="gc-endpoint-info">
                            <h4>/projetos/{id}</h4>
                            <p><?php _e('Dados detalhados de um projeto específico', 'gestao-coletiva'); ?></p>
                            <small><?php _e('Substitua {id} pelo ID do projeto', 'gestao-coletiva'); ?></small>
                        </div>
                    </div>
                    
                    <!-- Resumo Financeiro -->
                    <div class="gc-endpoint-card">
                        <div class="gc-endpoint-method get">GET</div>
                        <div class="gc-endpoint-info">
                            <h4>/projetos/{id}/financeiro</h4>
                            <p><?php _e('Resumo financeiro de um projeto específico', 'gestao-coletiva'); ?></p>
                            <small><?php _e('Substitua {id} pelo ID do projeto', 'gestao-coletiva'); ?></small>
                        </div>
                    </div>
                    
                </div>
            </div>
        </div>
    </div>
    
    <!-- Testador de API -->
    <div class="gc-api-tester">
        <div class="postbox">
            <div class="postbox-header">
                <h2><?php _e('Testador de API', 'gestao-coletiva'); ?></h2>
            </div>
            <div class="inside">
                <div class="gc-tester-form">
                    <label for="gc-test-url"><?php _e('URL do Endpoint:', 'gestao-coletiva'); ?></label>
                    <div class="gc-url-input">
                        <input type="text" id="gc-test-url" class="regular-text" value="<?php echo esc_attr($api_base_url . 'info'); ?>" />
                        <button type="button" id="gc-test-api" class="button button-primary">
                            <?php _e('Testar API', 'gestao-coletiva'); ?>
                        </button>
                    </div>
                </div>
                
                <div id="gc-api-response" class="gc-api-response" style="display: none;">
                    <h4><?php _e('Resposta da API:', 'gestao-coletiva'); ?></h4>
                    <div class="gc-response-headers">
                        <h5><?php _e('Headers:', 'gestao-coletiva'); ?></h5>
                        <div id="gc-response-headers-content"></div>
                    </div>
                    <div class="gc-response-body">
                        <h5><?php _e('Body:', 'gestao-coletiva'); ?></h5>
                        <pre id="gc-response-body-content"></pre>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Documentação -->
    <div class="gc-api-docs">
        <div class="postbox">
            <div class="postbox-header">
                <h2><?php _e('Documentação Completa', 'gestao-coletiva'); ?></h2>
            </div>
            <div class="inside">
                <p><?php _e('A documentação completa da API está disponível no arquivo:', 'gestao-coletiva'); ?> <code>API-README.md</code></p>
                
                <div class="gc-docs-links">
                    <a href="<?php echo plugin_dir_url(dirname(__FILE__)) . '../API-README.md'; ?>" class="button" target="_blank">
                        <?php _e('Ver Documentação Completa', 'gestao-coletiva'); ?>
                    </a>
                    
                    <a href="https://developer.wordpress.org/rest-api/" class="button" target="_blank">
                        <?php _e('Documentação WordPress REST API', 'gestao-coletiva'); ?>
                    </a>
                </div>
                
                <h4><?php _e('Casos de Uso Comuns:', 'gestao-coletiva'); ?></h4>
                <ul>
                    <li><?php _e('Integração com sites externos para mostrar estatísticas dos projetos', 'gestao-coletiva'); ?></li>
                    <li><?php _e('Aplicativos móveis para acompanhar o progresso das trilhas', 'gestao-coletiva'); ?></li>
                    <li><?php _e('Painéis personalizados para gestores de projeto', 'gestao-coletiva'); ?></li>
                    <li><?php _e('Integração com sistemas de doação e arrecadação voluntária', 'gestao-coletiva'); ?></li>
                    <li><?php _e('Relatórios automatizados e notificações', 'gestao-coletiva'); ?></li>
                </ul>
            </div>
        </div>
    </div>
</div>

<style>
.gc-endpoints-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 15px;
    margin-top: 15px;
}

.gc-endpoint-card {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    padding: 15px;
    background: #f9f9f9;
    border: 1px solid #ddd;
    border-radius: 6px;
}

.gc-endpoint-method {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: bold;
    min-width: 50px;
    text-align: center;
}

.gc-endpoint-method.get {
    background: #61affe;
    color: white;
}

.gc-endpoint-method.post {
    background: #49cc90;
    color: white;
}

.gc-endpoint-method.put {
    background: #fca130;
    color: white;
}

.gc-endpoint-method.delete {
    background: #f93e3e;
    color: white;
}

.gc-endpoint-info {
    flex: 1;
}

.gc-endpoint-info h4 {
    margin: 0 0 5px 0;
    font-family: monospace;
    color: #333;
}

.gc-endpoint-info p {
    margin: 0 0 10px 0;
    color: #666;
    font-size: 14px;
}

.gc-endpoint-info small {
    color: #999;
}

.gc-url-input {
    display: flex;
    gap: 10px;
    align-items: center;
    margin-bottom: 20px;
}

.gc-url-input input {
    flex: 1;
}

.gc-api-response {
    margin-top: 20px;
    padding: 15px;
    background: #f1f1f1;
    border: 1px solid #ccc;
    border-radius: 4px;
}

.gc-response-headers,
.gc-response-body {
    margin-bottom: 15px;
}

.gc-response-headers h5,
.gc-response-body h5 {
    margin: 0 0 10px 0;
}

#gc-response-body-content {
    background: #2d2d2d;
    color: #f8f8f2;
    padding: 15px;
    border-radius: 4px;
    overflow-x: auto;
    font-size: 13px;
    max-height: 400px;
    overflow-y: auto;
}

.gc-docs-links {
    margin: 20px 0;
}

.gc-docs-links .button {
    margin-right: 10px;
    margin-bottom: 10px;
}

@media (max-width: 768px) {
    .gc-endpoints-grid {
        grid-template-columns: 1fr;
    }
    
    .gc-url-input {
        flex-direction: column;
        align-items: stretch;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    // Copiar URL
    $('.gc-copy-url').on('click', function() {
        var url = $(this).data('url');
        navigator.clipboard.writeText(url).then(function() {
            alert('<?php _e("URL copiada para a área de transferência!", "gestao-coletiva"); ?>');
        });
    });
    
    // Testar endpoint específico
    $('.gc-test-endpoint').on('click', function() {
        var url = $(this).data('url');
        $('#gc-test-url').val(url);
        $('#gc-test-api').trigger('click');
    });
    
    // Testar API
    $('#gc-test-api').on('click', function() {
        var url = $('#gc-test-url').val();
        var $button = $(this);
        var originalText = $button.text();
        
        $button.text('<?php _e("Testando...", "gestao-coletiva"); ?>').prop('disabled', true);
        
        $.ajax({
            url: url,
            type: 'GET',
            success: function(data, textStatus, xhr) {
                showApiResponse(data, xhr, null);
            },
            error: function(xhr, textStatus, error) {
                showApiResponse(null, xhr, error);
            },
            complete: function() {
                $button.text(originalText).prop('disabled', false);
            }
        });
    });
    
    function showApiResponse(data, xhr, error) {
        var $response = $('#gc-api-response');
        var $headers = $('#gc-response-headers-content');
        var $body = $('#gc-response-body-content');
        
        // Headers
        var headersHtml = '<div>';
        headersHtml += '<div><strong>Status:</strong> ' + xhr.status + ' ' + xhr.statusText + '</div>';
        headersHtml += '<div><strong>Content-Type:</strong> ' + (xhr.getResponseHeader('Content-Type') || 'N/A') + '</div>';
        headersHtml += '</div>';
        $headers.html(headersHtml);
        
        // Body
        if (error) {
            $body.text('Erro: ' + error + '\n\n' + (xhr.responseText || 'Sem resposta'));
        } else {
            $body.text(JSON.stringify(data, null, 2));
        }
        
        $response.show();
    }
});
</script>