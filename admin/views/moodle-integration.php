<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1 class="wp-heading-inline">
        🎓 <?php _e('Integração com Moodle - Escola de Projetos', 'gestao-coletiva'); ?>
    </h1>
    
    <p class="description">
        <?php _e('Configure a integração entre o sistema de gestão coletiva e a Escola de Projetos (Moodle).', 'gestao-coletiva'); ?>
    </p>
    
    <hr class="wp-header-end">
    
    <!-- Status da integração -->
    <div id="gc-moodle-status" class="gc-integration-status">
        <div class="gc-status-loading">
            <span class="spinner is-active"></span>
            <?php _e('Verificando status da integração...', 'gestao-coletiva'); ?>
        </div>
    </div>

    <!-- Configurações -->
    <div class="postbox">
        <h2 class="hndle"><?php _e('Configurações de Integração', 'gestao-coletiva'); ?></h2>
        <div class="inside">
            <form id="gc-moodle-config" method="post">
                <?php wp_nonce_field('gc_moodle_config', 'gc_moodle_nonce'); ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="moodle_url"><?php _e('URL do Moodle', 'gestao-coletiva'); ?></label>
                        </th>
                        <td>
                            <input type="url" 
                                   id="moodle_url" 
                                   name="moodle_url" 
                                   value="<?php echo esc_url(get_option('gc_moodle_url', home_url('/escola/'))); ?>" 
                                   class="regular-text">
                            <p class="description">
                                <?php _e('URL base da instalação do Moodle (ex: https://site.com/escola/)', 'gestao-coletiva'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="moodle_api_token"><?php _e('Token da API', 'gestao-coletiva'); ?></label>
                        </th>
                        <td>
                            <input type="password" 
                                   id="moodle_api_token" 
                                   name="moodle_api_token" 
                                   value="<?php echo esc_attr(get_option('gc_moodle_api_token', '')); ?>" 
                                   class="regular-text">
                            <p class="description">
                                <?php _e('Token de acesso à API do Moodle. Configure em Site Administration > Server > Web Services.', 'gestao-coletiva'); ?>
                            </p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="moodle_default_fee"><?php _e('Valor Sugerido de Doação', 'gestao-coletiva'); ?></label>
                        </th>
                        <td>
                            <input type="number" 
                                   id="moodle_default_fee" 
                                   name="moodle_default_fee" 
                                   value="<?php echo esc_attr(get_option('gc_moodle_default_fee', '0')); ?>" 
                                   step="0.01" 
                                   min="0" 
                                   class="small-text">
                            <p class="description">
                                <?php _e('Valor sugerido de doação para cursos (R$). Todos os cursos são gratuitos, este valor é apenas uma sugestão de contribuição voluntária.', 'gestao-coletiva'); ?>
                            </p>
                        </td>
                    </tr>
                </table>
                
                <p class="submit">
                    <input type="submit" 
                           class="button-primary" 
                           value="<?php _e('Salvar Configurações', 'gestao-coletiva'); ?>">
                    <button type="button" 
                            id="test-moodle-connection" 
                            class="button-secondary">
                        <?php _e('Testar Conexão', 'gestao-coletiva'); ?>
                    </button>
                </p>
            </form>
        </div>
    </div>

    <!-- Sincronização -->
    <div class="postbox">
        <h2 class="hndle"><?php _e('Sincronização de Cursos', 'gestao-coletiva'); ?></h2>
        <div class="inside">
            <p><?php _e('Sincronize cursos do Moodle como projetos na Gestão Coletiva.', 'gestao-coletiva'); ?></p>
            
            <div class="gc-sync-actions">
                <button type="button" 
                        id="sync-all-courses" 
                        class="button-secondary">
                    <?php _e('Sincronizar Todos os Cursos', 'gestao-coletiva'); ?>
                </button>
                
                <button type="button" 
                        id="load-moodle-courses" 
                        class="button-secondary">
                    <?php _e('Ver Cursos do Moodle', 'gestao-coletiva'); ?>
                </button>
            </div>
            
            <div id="moodle-courses-list" class="gc-courses-list" style="display: none;">
                <h3><?php _e('Cursos Disponíveis', 'gestao-coletiva'); ?></h3>
                <div class="gc-courses-content"></div>
            </div>
        </div>
    </div>
    
    <!-- Funcionalidades já implementadas -->
    <div class="postbox">
        <h2 class="hndle"><?php _e('Funcionalidades Implementadas v2.0.0', 'gestao-coletiva'); ?></h2>
        <div class="inside">
            <div class="gc-features-grid">
                <div class="gc-feature-item gc-feature-completed">
                    <h4>✅ <?php _e('API de Sincronização', 'gestao-coletiva'); ?></h4>
                    <p><?php _e('Endpoints REST para sincronizar cursos, usuários e inscrições', 'gestao-coletiva'); ?></p>
                </div>
                
                <div class="gc-feature-item gc-feature-completed">
                    <h4>✅ <?php _e('Webhooks Bidirecionais', 'gestao-coletiva'); ?></h4>
                    <p><?php _e('Comunicação automática entre WordPress e Moodle', 'gestao-coletiva'); ?></p>
                </div>
                
                <div class="gc-feature-item gc-feature-completed">
                    <h4>✅ <?php _e('Criação de Projetos', 'gestao-coletiva'); ?></h4>
                    <p><?php _e('Cursos do Moodle são automaticamente convertidos em projetos', 'gestao-coletiva'); ?></p>
                </div>
                
                <div class="gc-feature-item gc-feature-completed">
                    <h4>✅ <?php _e('Gestão de Inscrições', 'gestao-coletiva'); ?></h4>
                    <p><?php _e('Inscrições pagas são registradas como receitas transparentes', 'gestao-coletiva'); ?></p>
                </div>
                
                <div class="gc-feature-item gc-feature-pending">
                    <h4>🔄 <?php _e('Sincronização de Usuários (SSO)', 'gestao-coletiva'); ?></h4>
                    <p><?php _e('Login único entre WordPress e Moodle (próxima versão)', 'gestao-coletiva'); ?></p>
                </div>
                
                <div class="gc-feature-item gc-feature-pending">
                    <h4>🔄 <?php _e('Apoio a Participantes', 'gestao-coletiva'); ?></h4>
                    <p><?php _e('Sistema de apoio voluntário para participantes com dificuldades (próxima versão)', 'gestao-coletiva'); ?></p>
                </div>
            </div>
        </div>
    </div>
</div>