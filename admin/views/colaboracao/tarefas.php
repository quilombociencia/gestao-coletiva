<?php
/**
 * Tarefas dos projetos da pessoa. Variáveis vêm de GC_Colaboracao::pagina()
 */
if (!defined('ABSPATH')) {
    exit;
}

$pedido = wp_unslash($_GET);
$filtros = array(
    'state' => in_array($pedido['estado'] ?? '', array('done', 'todas'), true) ? $pedido['estado'] : 'open',
    'assignee' => ($pedido['comigo'] ?? '') === '1' ? get_current_user_id() : 0,
    'type' => sanitize_key($pedido['trabalho'] ?? ''),
    'search' => sanitize_text_field($pedido['busca'] ?? '')
);
$tarefas = QL_Work::get_tasks($filtros + array('projects' => $ids, 'limit' => 300));
$abertos_por_tarefa = array_column(QL_Work::get_open_entries(get_current_user_id()), null, 'task_id');
$coluna = $projeto_id && current_user_can('edit_posts') && !in_array($projetos[$projeto_id]->status, array('completed', 'archived'), true)
    ? QL_Work::get_entry_column($projeto_id) : 0;
?>
<div class="wrap gc-colaboracao">
    <h1><?php _e('Tarefas', 'gestao-coletiva'); ?>
        <?php if ($coluna): ?><button type="button" class="page-title-action ql-add-task-btn" data-column-id="<?php echo (int) $coluna; ?>"><?php _e('Nova tarefa', 'gestao-coletiva'); ?></button><?php endif; ?></h1>
    
    <form method="get" class="gc-form-inline">
        <input type="hidden" name="page" value="gc-tarefas">
        <?php GC_Colaboracao::seletor_projeto($projetos, $projeto_id); ?>
        <label><?php _e('Estado', 'gestao-coletiva'); ?> <select name="estado">
            <?php foreach (array('open' => __('Em aberto', 'gestao-coletiva'), 'done' => __('Concluídas', 'gestao-coletiva'), 'todas' => __('Todas', 'gestao-coletiva')) as $valor => $nome): ?>
            <option value="<?php echo $valor; ?>" <?php selected($filtros['state'], $valor); ?>><?php echo esc_html($nome); ?></option>
            <?php endforeach; ?></select></label>
        <label><?php _e('Trabalho', 'gestao-coletiva'); ?> <select name="trabalho"><option value=""><?php _e('Todos', 'gestao-coletiva'); ?></option>
            <?php foreach (QL_Work::get_work_types() as $valor => $nome): ?>
            <option value="<?php echo $valor; ?>" <?php selected($filtros['type'], $valor); ?>><?php echo esc_html($nome); ?></option>
            <?php endforeach; ?></select></label>
        <label><?php _e('Título', 'gestao-coletiva'); ?> <input type="search" name="busca" value="<?php echo esc_attr($filtros['search']); ?>"></label>
        <label><input type="checkbox" name="comigo" value="1" <?php checked($filtros['assignee'] > 0); ?>> <?php _e('Só comigo', 'gestao-coletiva'); ?></label>
        <button class="button"><?php _e('Filtrar', 'gestao-coletiva'); ?></button>
    </form>
    <?php if (!$coluna && current_user_can('edit_posts')): ?>
    <p class="description"><?php echo $projeto_id
        ? esc_html__('Não é possível criar tarefas aqui: o projeto está encerrado ou ainda não tem um quadro.', 'gestao-coletiva')
        : esc_html__('Para criar uma tarefa, escolha o projeto.', 'gestao-coletiva'); ?></p>
    <?php endif; ?>
    
    <?php include GC_PLUGIN_PATH . 'admin/views/colaboracao/lista-tarefas.php'; ?>
    <?php if (count($tarefas) === 300): ?>
    <p class="description"><?php _e('Mostrando 300 tarefas. Use os filtros para encontrar as outras.', 'gestao-coletiva'); ?></p>
    <?php endif; ?>
</div>
