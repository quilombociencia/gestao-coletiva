<?php
/**
 * Uma tarefa: ações, subtarefas e horas. O painel é do Quilombo Lab
 */
if (!defined('ABSPATH')) {
    exit;
}

$tarefa = QL_Task::get_instance()->get_by_id(intval($_GET['tarefa']));
$painel = $tarefa ? QL_Work::get_instance()->render_panel($tarefa['id']) : '';
if (!$painel) {
    echo '<div class="wrap"><h1>' . esc_html__('Tarefa', 'gestao-coletiva') . '</h1><div class="notice notice-error inline"><p>'
        . esc_html__('Tarefa não encontrada nos seus projetos.', 'gestao-coletiva') . '</p></div></div>';
    return;
}
$prazo = $tarefa['due_date'] ? mysql2date('d/m/Y', $tarefa['due_date']) : '';
$dados = array(
    __('Projeto', 'gestao-coletiva') => $tarefa['project_name'],
    __('Parte de', 'gestao-coletiva') => $tarefa['parent_title'],
    __('Estado', 'gestao-coletiva') => QL_Work::get_status_label($tarefa['status']),
    __('Com quem está', 'gestao-coletiva') => $tarefa['assigned_user_name'] ?: $tarefa['assigned_instance_name'],
    __('Prazo', 'gestao-coletiva') => $prazo,
    __('Trabalho', 'gestao-coletiva') => QL_Work::get_type_label($tarefa['work_type'])
        . ($tarefa['work_type'] === 'indirect' && $tarefa['work_payer'] ? ': ' . $tarefa['work_payer'] : '')
);
$despesas = QL_Work::get_expenses($tarefa['id']);
?>
<div class="wrap gc-colaboracao">
    <p><a href="<?php echo esc_url(GC_Colaboracao::url('gc-tarefas', array('projeto' => $tarefa['project_id']))); ?>">← <?php _e('Tarefas do projeto', 'gestao-coletiva'); ?></a></p>
    <h1><?php echo esc_html($tarefa['title']); ?>
        <?php if (current_user_can('edit_posts')): ?><button type="button" class="page-title-action ql-task-edit-btn" data-task-id="<?php echo (int) $tarefa['id']; ?>"><?php _e('Editar', 'gestao-coletiva'); ?></button><?php endif; ?></h1>
    
    <dl class="gc-caixa gc-dados">
        <?php foreach (array_filter($dados) as $nome => $valor): ?>
        <div><dt><?php echo esc_html($nome); ?></dt><dd><?php echo esc_html($valor); ?></dd></div>
        <?php endforeach; ?>
    </dl>
    <?php if ($tarefa['description']): ?><div class="gc-caixa"><?php echo wp_kses_post(wpautop($tarefa['description'])); ?></div><?php endif; ?>
    
    <?php echo $painel; // montado e escapado em QL_Work ?>
    
    <?php if ($despesas && GC_Permissao::pode('ver', $despesas[0]->projeto_id)): ?>
    <h2><?php _e('Em Finanças', 'gestao-coletiva'); ?></h2>
    <table class="wp-list-table widefat striped">
        <thead><tr><th><?php _e('Lançamento', 'gestao-coletiva'); ?></th><th><?php _e('Data', 'gestao-coletiva'); ?></th><th><?php _e('Estado', 'gestao-coletiva'); ?></th><th class="gc-num"><?php _e('Valor', 'gestao-coletiva'); ?></th></tr></thead>
        <tbody>
        <?php foreach ($despesas as $despesa): ?>
        <tr><td><a href="<?php echo esc_url(admin_url('admin.php?page=gc-lancamentos&action=ver&id=' . $despesa->id)); ?>"><?php echo esc_html($despesa->descricao_curta); ?></a> <small><?php echo esc_html($despesa->numero_unico); ?></small></td>
            <td><?php echo esc_html(mysql2date('d/m/Y', $despesa->data_criacao)); ?></td>
            <td><?php echo esc_html(gc_estado_para_texto($despesa->estado)); GC_Lancamento::mostrar_impedimentos($despesa); ?></td>
            <td class="gc-num"><?php echo esc_html(gc_valor_em_reais($despesa->valor)); ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
