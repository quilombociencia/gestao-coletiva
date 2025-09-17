<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1 class="wp-heading-inline">
        📋 <?php _e('Integração com Kanboard - Laboratório de Projetos', 'gestao-coletiva'); ?>
    </h1>
    
    <p class="description">
        <?php _e('Configure a integração entre o sistema de gestão coletiva e o Laboratório de Projetos (Kanboard).', 'gestao-coletiva'); ?>
    </p>
    
    <hr class="wp-header-end">
    
    <div class="notice notice-info">
        <p>
            <strong><?php _e('Em Desenvolvimento:', 'gestao-coletiva'); ?></strong>
            <?php _e('Esta funcionalidade está em desenvolvimento e permitirá:', 'gestao-coletiva'); ?>
        </p>
        <ul>
            <li><?php _e('Sincronização de projetos entre Gestão Coletiva e Kanboard', 'gestao-coletiva'); ?></li>
            <li><?php _e('Controle de orçamento por projeto no Kanboard', 'gestao-coletiva'); ?></li>
            <li><?php _e('Relatórios de tempo e custos por tarefa', 'gestao-coletiva'); ?></li>
            <li><?php _e('Aprovação de despesas via workflow do Kanboard', 'gestao-coletiva'); ?></li>
        </ul>
    </div>
    
    <div class="postbox">
        <div class="postbox-header">
            <h2><?php _e('Configurações Futuras', 'gestao-coletiva'); ?></h2>
        </div>
        <div class="inside">
            <table class="form-table">
                <tr>
                    <th scope="row"><?php _e('URL do Kanboard:', 'gestao-coletiva'); ?></th>
                    <td>
                        <input type="text" class="regular-text" disabled placeholder="<?php esc_attr_e('https://lab.quilombociencia.org', 'gestao-coletiva'); ?>" />
                        <p class="description"><?php _e('URL base da instalação do Kanboard', 'gestao-coletiva'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php _e('API Key:', 'gestao-coletiva'); ?></th>
                    <td>
                        <input type="password" class="regular-text" disabled />
                        <p class="description"><?php _e('Chave de API do usuário administrador do Kanboard', 'gestao-coletiva'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php _e('Sincronização:', 'gestao-coletiva'); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" disabled /> <?php _e('Criar projetos Kanboard automaticamente', 'gestao-coletiva'); ?>
                        </label><br>
                        <label>
                            <input type="checkbox" disabled /> <?php _e('Sincronizar orçamentos de projeto', 'gestao-coletiva'); ?>
                        </label>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <button type="button" class="button-primary" disabled>
                    <?php _e('Salvar Configurações', 'gestao-coletiva'); ?>
                </button>
            </p>
        </div>
    </div>
</div>