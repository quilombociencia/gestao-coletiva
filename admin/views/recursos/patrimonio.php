<?php
/**
 * Lista do patrimônio, com filtros e etiquetas
 */
if (!defined('ABSPATH')) {
    exit;
}

$filtros = array();
foreach (array('dono', 'natureza', 'estado', 'busca') as $chave) {
    $filtros[$chave] = isset($_GET[$chave]) && is_string($_GET[$chave]) ? sanitize_text_field(wp_unslash($_GET[$chave])) : '';
}
$donos = GC_Recurso::donos();
$recursos = GC_Recurso::listar($filtros);
$visiveis = GC_Recursos::donos_visiveis();
$pode_cadastrar = array_filter(array_keys($donos), array('GC_Recurso', 'pode_cuidar'));
?>
<h1><?php _e('Patrimônio', 'gestao-coletiva'); ?>
    <?php if ($pode_cadastrar): ?><a class="page-title-action" href="<?php echo esc_url(GC_Recursos::url('gc-recursos-patrimonio', array('novo' => 1))); ?>"><?php _e('Cadastrar objeto', 'gestao-coletiva'); ?></a><?php endif; ?></h1>

<form method="get" class="gc-form-inline">
    <input type="hidden" name="page" value="gc-recursos-patrimonio">
    <label><?php _e('De quem é', 'gestao-coletiva'); ?> <select name="dono"><?php GC_Recursos::opcoes($donos, $filtros['dono'], __('Todos', 'gestao-coletiva')); ?></select></label>
    <label><?php _e('Natureza', 'gestao-coletiva'); ?> <select name="natureza"><?php GC_Recursos::opcoes(GC_Recurso::naturezas(), $filtros['natureza'], __('Todas', 'gestao-coletiva')); ?></select></label>
    <label><?php _e('Estado', 'gestao-coletiva'); ?> <select name="estado"><?php GC_Recursos::opcoes(GC_Recurso::estados(), $filtros['estado'], __('Em uso no patrimônio', 'gestao-coletiva')); ?></select></label>
    <label><?php _e('Buscar', 'gestao-coletiva'); ?> <input type="search" name="busca" value="<?php echo esc_attr($filtros['busca']); ?>" placeholder="<?php esc_attr_e('Código, nome ou categoria', 'gestao-coletiva'); ?>"></label>
    <button class="button button-primary"><?php _e('Filtrar', 'gestao-coletiva'); ?></button>
</form>

<?php if (!$recursos): ?>
<p><?php _e('Nenhum objeto encontrado.', 'gestao-coletiva'); ?></p>
<?php else: ?>
<form method="get" action="<?php echo esc_url(admin_url('admin-ajax.php')); ?>">
    <input type="hidden" name="action" value="gc_recursos_etiquetas">
    <?php wp_nonce_field('gc_recursos_exportar', '_ajax_nonce', false); ?>
    <p><button class="button"><?php _e('Etiquetas com QR Code dos marcados (PDF)', 'gestao-coletiva'); ?></button></p>
    <div class="gc-rolagem">
    <table class="wp-list-table widefat striped gc-tabela-recursos">
        <thead><tr>
            <td class="check-column"><input type="checkbox" aria-label="<?php esc_attr_e('Marcar todos', 'gestao-coletiva'); ?>"></td>
            <th><?php _e('Código', 'gestao-coletiva'); ?></th><th><?php _e('Objeto', 'gestao-coletiva'); ?></th><th><?php _e('De quem é', 'gestao-coletiva'); ?></th><th><?php _e('Estado', 'gestao-coletiva'); ?></th><th class="gc-num"><?php _e('Quantidade', 'gestao-coletiva'); ?></th><th class="gc-num"><?php _e('Valor estimado', 'gestao-coletiva'); ?></th><th></th>
        </tr></thead>
        <tbody>
        <?php foreach ($recursos as $recurso): ?>
        <tr>
            <th class="check-column" scope="row"><input type="checkbox" name="ids[]" value="<?php echo (int) $recurso->id; ?>" aria-label="<?php echo esc_attr($recurso->nome); ?>"></th>
            <td><?php echo esc_html($recurso->codigo); ?></td>
            <td><a href="<?php echo esc_url(GC_Recursos::url('gc-recursos-patrimonio', array('recurso' => $recurso->id))); ?>"><strong><?php echo esc_html($recurso->nome); ?></strong></a>
                <br><small><?php echo esc_html(GC_Recurso::naturezas()[$recurso->natureza] . ($recurso->categoria !== '' ? ', ' . $recurso->categoria : '') . '. ' . $recurso->descricao_curta); ?></small></td>
            <td><?php echo esc_html($donos[$recurso->dono_id] ?? GC_Recurso::nome_do_dono($recurso->dono_id)); ?></td>
            <td><?php echo esc_html($recurso->estado === 'ativo' && !$recurso->emprestavel ? __('Uso interno', 'gestao-coletiva') : GC_Recurso::estados()[$recurso->estado]); ?></td>
            <td class="gc-num"><?php echo esc_html(GC_Recurso::quantidade($recurso->quantidade, $recurso->unidade)); ?></td>
            <td class="gc-num"><?php echo isset($visiveis[$recurso->dono_id]) ? esc_html(gc_valor_em_reais($recurso->quantidade * $recurso->valor_unitario)) : '—'; ?></td>
            <td><?php if ($recurso->estado === 'ativo' && $recurso->emprestavel): ?><a class="button button-small" href="<?php echo esc_url(GC_Recursos::url('gc-recursos-reservas', array('reservar' => $recurso->id))); ?>"><?php _e('Reservar', 'gestao-coletiva'); ?></a><?php endif; ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</form>
<?php if (count($recursos) === 500): ?><p><?php _e('Mostrando os 500 primeiros. Use os filtros para achar os outros.', 'gestao-coletiva'); ?></p><?php endif; ?>
<?php endif; ?>
