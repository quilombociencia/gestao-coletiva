<?php
if (!defined('ABSPATH')) {
    exit;
}

$action = isset($_GET['action']) ? sanitize_text_field($_GET['action']) : 'listar';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$lancamento_id = isset($_GET['lancamento_id']) ? intval($_GET['lancamento_id']) : 0;

// Se filtrar por lançamento específico
$filtros = array();
$fundo_id = GC_Permissao::fundo_do_pedido($_GET);
$lancamento = $lancamento_id ? GC_Lancamento::obter($lancamento_id) : null;
if ($lancamento && GC_Permissao::pode('ver', $lancamento->projeto_id)) {
    $filtros['lancamento_id'] = $lancamento_id;
    $fundo_id = (int) $lancamento->projeto_id;
} else {
    $lancamento_id = 0;
}
$filtros['projeto_id'] = $fundo_id;

$contestacoes = GC_Contestacao::listar($filtros);
$disputas_pendentes = GC_Contestacao::obter_disputas_pendentes($fundo_id);
$disputas_finalizadas = GC_Contestacao::obter_disputas_finalizadas($fundo_id);
?>

<div class="wrap">
    <h1>
        <?php _e('Contestações', 'gestao-coletiva'); ?>
        <?php if ($lancamento_id): ?>
            <?php 
            if ($lancamento): 
            ?>
                - Lançamento #<?php echo esc_html($lancamento->numero_unico); ?>
                <a href="<?php echo admin_url('admin.php?page=gc-contestacoes'); ?>" class="page-title-action">
                    <?php _e('Ver Todas', 'gestao-coletiva'); ?>
                </a>
            <?php endif; ?>
        <?php else: ?>
            <a href="#" class="page-title-action" id="btn-nova-contestacao">
                <?php _e('Nova Contestação', 'gestao-coletiva'); ?>
            </a>
        <?php endif; ?>
    </h1>
    <?php GC_Permissao::seletor('gc-contestacoes'); ?>
    
    <?php if (!empty($contestacoes)): ?>
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th scope="col"><?php _e('Lançamento', 'gestao-coletiva'); ?></th>
                <th scope="col"><?php _e('Tipo', 'gestao-coletiva'); ?></th>
                <th scope="col"><?php _e('Descrição', 'gestao-coletiva'); ?></th>
                <th scope="col"><?php _e('Estado', 'gestao-coletiva'); ?></th>
                <th scope="col"><?php _e('Autor', 'gestao-coletiva'); ?></th>
                <th scope="col"><?php _e('Data', 'gestao-coletiva'); ?></th>
                <th scope="col"><?php _e('Ações', 'gestao-coletiva'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($contestacoes as $contestacao):
                $autor = get_user_by('ID', $contestacao->autor_id);
            ?>
            <tr>
                <td>
                    <strong>#<?php echo esc_html($contestacao->numero_unico); ?></strong><br>
                    <small><?php echo esc_html($contestacao->lancamento_descricao); ?></small>
                </td>
                <td><?php echo gc_obter_nome_tipo_contestacao($contestacao->tipo); ?></td>
                <td><?php echo esc_html(wp_trim_words($contestacao->descricao, 10)); ?></td>
                <td>
                    <span class="gc-badge gc-contestacao-<?php echo $contestacao->estado; ?>">
                        <?php echo esc_html(gc_estado_para_texto($contestacao->estado)); ?>
                    </span>
                </td>
                <td><?php echo $autor ? esc_html($autor->display_name) : __('Usuário removido', 'gestao-coletiva'); ?></td>
                <td><?php echo date('d/m/Y H:i', strtotime($contestacao->data_criacao)); ?></td>
                <td>
                    <button type="button" class="button button-small gc-ver-contestacao" data-id="<?php echo $contestacao->id; ?>">
                        <?php _e('Ver', 'gestao-coletiva'); ?>
                    </button>
                    
                    <?php if (GC_Contestacao::pode_responder($contestacao->id) && $contestacao->estado == 'pendente'): ?>
                        <button type="button" class="button button-small gc-responder-contestacao" data-id="<?php echo $contestacao->id; ?>">
                            <?php _e('Responder', 'gestao-coletiva'); ?>
                        </button>
                    <?php endif; ?>
                    
                    <?php if (GC_Contestacao::pode_analisar($contestacao->id) && $contestacao->estado == 'respondida'): ?>
                        <button type="button" class="button button-small gc-analisar-contestacao" data-id="<?php echo $contestacao->id; ?>">
                            <?php _e('Analisar', 'gestao-coletiva'); ?>
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($contestacao->estado == 'em_disputa' && GC_Contestacao::pode_administrar($contestacao->id)): ?>
                        <button type="button" class="button button-small button-primary gc-finalizar-disputa" data-id="<?php echo $contestacao->id; ?>">
                            <?php _e('Finalizar Disputa', 'gestao-coletiva'); ?>
                        </button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="gc-empty-state">
        <h3><?php _e('Nenhuma contestação encontrada', 'gestao-coletiva'); ?></h3>
        <p><?php _e('Não há contestações registradas no sistema.', 'gestao-coletiva'); ?></p>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($disputas_pendentes)): ?>
    <hr>
    <h2><?php _e('Disputas Aguardando Finalização', 'gestao-coletiva'); ?></h2>
    <p class="description"><?php _e('Disputas que precisam ter links para postagem no blog e formulário de votação.', 'gestao-coletiva'); ?></p>
    
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th scope="col"><?php _e('Lançamento', 'gestao-coletiva'); ?></th>
                <th scope="col"><?php _e('Contestação', 'gestao-coletiva'); ?></th>
                <th scope="col"><?php _e('Data da Disputa', 'gestao-coletiva'); ?></th>
                <th scope="col"><?php _e('Ações', 'gestao-coletiva'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($disputas_pendentes as $disputa): ?>
            <tr>
                <td>
                    <strong>#<?php echo esc_html($disputa->numero_unico); ?></strong><br>
                    <small><?php echo esc_html($disputa->lancamento_descricao); ?> - R$ <?php echo number_format($disputa->lancamento_valor, 2, ',', '.'); ?></small>
                </td>
                <td><?php echo esc_html(wp_trim_words($disputa->descricao, 15)); ?></td>
                <td><?php echo date('d/m/Y H:i', strtotime($disputa->data_analise)); ?></td>
                <td>
                    <?php if (GC_Permissao::pode('administrar', $fundo_id)): ?>
                    <button type="button" class="button button-primary gc-finalizar-disputa" data-id="<?php echo $disputa->id; ?>">
                        <?php _e('Finalizar Disputa', 'gestao-coletiva'); ?>
                    </button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
    
    <?php if (!empty($disputas_finalizadas)): ?>
    <hr>
    <h2><?php _e('Disputas Aguardando Resultado da Votação', 'gestao-coletiva'); ?></h2>
    <p class="description"><?php _e('Disputas que foram publicadas e estão aguardando o resultado da votação comunitária.', 'gestao-coletiva'); ?></p>
    
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th scope="col"><?php _e('Lançamento', 'gestao-coletiva'); ?></th>
                <th scope="col"><?php _e('Contestação', 'gestao-coletiva'); ?></th>
                <th scope="col"><?php _e('Data Finalização', 'gestao-coletiva'); ?></th>
                <th scope="col"><?php _e('Links', 'gestao-coletiva'); ?></th>
                <th scope="col"><?php _e('Ações', 'gestao-coletiva'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($disputas_finalizadas as $disputa): ?>
            <tr>
                <td>
                    <strong>#<?php echo esc_html($disputa->numero_unico); ?></strong><br>
                    <small><?php echo esc_html($disputa->lancamento_descricao); ?> - R$ <?php echo number_format($disputa->lancamento_valor, 2, ',', '.'); ?></small>
                </td>
                <td><?php echo esc_html(wp_trim_words($disputa->descricao, 15)); ?></td>
                <td><?php echo date('d/m/Y H:i', strtotime($disputa->data_finalizacao_disputa)); ?></td>
                <td>
                    <?php if ($disputa->link_postagem_blog): ?>
                        <a href="<?php echo esc_url($disputa->link_postagem_blog); ?>" target="_blank" class="button button-small">📝 Blog</a>
                    <?php endif; ?>
                    <?php if ($disputa->link_formulario_votacao): ?>
                        <a href="<?php echo esc_url($disputa->link_formulario_votacao); ?>" target="_blank" class="button button-small">🗳️ Votação</a>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if (GC_Permissao::pode('administrar', $fundo_id)): ?>
                    <button type="button" class="button button-primary gc-registrar-resultado" data-id="<?php echo $disputa->id; ?>">
                        <?php _e('Registrar Resultado', 'gestao-coletiva'); ?>
                    </button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>