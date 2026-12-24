<?php
/**
 * Lançamento direto e lista de horas. Variáveis vêm de GC_Colaboracao::pagina()
 */
if (!defined('ABSPATH')) {
    exit;
}

list($inicio, $fim) = gc_periodo_do_pedido('inicio', 'fim');
$eu = get_current_user_id();
$so_minhas = ($_GET['pessoas'] ?? '') !== 'todas';
$filtros = array('projects' => $ids, 'from' => $inicio, 'to' => $fim, 'user' => $so_minhas ? $eu : 0);
$registros = QL_Work::get_entries($filtros + array('limit' => 300));
$total = array_sum(array_column(QL_Work::get_totals('user', $filtros), 'total'));

// Também nas concluídas: o lançamento pode vir depois
$ativos = array_filter($projetos, function($projeto) {
    return !in_array($projeto->status, array('completed', 'archived'), true);
});
$por_projeto = array();
foreach (QL_Work::get_tasks(array('projects' => $projeto_id ? array_intersect(array($projeto_id), array_keys($ativos)) : array_keys($ativos), 'limit' => 1000)) as $tarefa) {
    $por_projeto[$tarefa->project_name][] = $tarefa;
}
?>
<div class="wrap gc-colaboracao">
    <h1><?php _e('Horas', 'gestao-coletiva'); ?></h1>
    
    <h2><?php _e('Lançar horas diretamente', 'gestao-coletiva'); ?></h2>
    <?php if (!$por_projeto): ?>
    <p><?php _e('Não há tarefas nos seus projetos em andamento.', 'gestao-coletiva'); ?></p>
    <?php else: ?>
    <div class="ql-work" data-work-reload>
        <div class="ql-work-message" role="alert" hidden></div>
        <form class="ql-work-form" data-work="add_entry">
            <label class="ql-work-wide"><?php _e('Tarefa ou subtarefa', 'gestao-coletiva'); ?>
                <select name="task_id" required>
                    <option value=""><?php _e('Escolha', 'gestao-coletiva'); ?></option>
                    <?php foreach ($por_projeto as $nome => $lista): ?>
                    <optgroup label="<?php echo esc_attr($nome); ?>">
                        <?php foreach ($lista as $tarefa): ?>
                        <option value="<?php echo (int) $tarefa->id; ?>" data-work-type="<?php echo esc_attr($tarefa->work_type); ?>"><?php echo esc_html(($tarefa->parent_title ? $tarefa->parent_title . ' › ' : '') . $tarefa->title); ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                    <?php endforeach; ?>
                </select></label>
            <label><?php _e('Dia', 'gestao-coletiva'); ?> <input type="date" name="work_date" value="<?php echo current_time('Y-m-d'); ?>" max="<?php echo current_time('Y-m-d'); ?>" required></label>
            <label><?php _e('Tempo trabalhado', 'gestao-coletiva'); ?> <input type="text" name="time" size="7" placeholder="1:30" required></label>
            <label><?php _e('Este trabalho foi', 'gestao-coletiva'); ?> <?php echo QL_Work::render_type_select(''); ?></label>
            <label class="ql-work-wide"><?php _e('Descrição das ações realizadas', 'gestao-coletiva'); ?> <textarea name="description" rows="2" required></textarea></label>
            <p class="ql-work-wide"><button class="button button-primary"><?php _e('Lançar horas', 'gestao-coletiva'); ?></button></p>
        </form>
    </div>
    <?php endif; ?>
    
    <h2><?php _e('Horas registradas', 'gestao-coletiva'); ?></h2>
    <form method="get" class="gc-form-inline">
        <input type="hidden" name="page" value="gc-horas">
        <?php GC_Colaboracao::seletor_projeto($projetos, $projeto_id); ?>
        <label><?php _e('De:', 'gestao-coletiva'); ?> <input type="date" name="inicio" value="<?php echo esc_attr($inicio); ?>" required></label>
        <label><?php _e('Até:', 'gestao-coletiva'); ?> <input type="date" name="fim" value="<?php echo esc_attr($fim); ?>" required></label>
        <label><?php _e('De quem', 'gestao-coletiva'); ?> <select name="pessoas"><option value="minhas"><?php _e('Só as minhas', 'gestao-coletiva'); ?></option>
            <option value="todas" <?php selected(!$so_minhas); ?>><?php _e('De todas as pessoas', 'gestao-coletiva'); ?></option></select></label>
        <button class="button"><?php _e('Filtrar', 'gestao-coletiva'); ?></button>
        <a class="button" href="<?php echo esc_url(GC_Colaboracao::url_exportar('csv', $inicio, $fim, $projeto_id, $so_minhas ? array('pessoa' => $eu) : array())); ?>"><?php _e('Exportar CSV', 'gestao-coletiva'); ?></a>
    </form>
    
    <p><strong><?php printf(__('Total: %s', 'gestao-coletiva'), QL_Work::format_time($total)); ?></strong>
        <?php if (count($registros) === 300) _e('(mostrando os 300 registros mais recentes; o CSV traz todos)', 'gestao-coletiva'); ?></p>
    <?php if (!$registros): ?>
    <p><?php _e('Nenhuma hora registrada no período.', 'gestao-coletiva'); ?></p>
    <?php else: ?>
    <div class="gc-rolagem">
    <table class="wp-list-table widefat striped">
        <thead><tr><th><?php _e('Dia', 'gestao-coletiva'); ?></th><th><?php _e('Pessoa', 'gestao-coletiva'); ?></th><th><?php _e('Tarefa', 'gestao-coletiva'); ?></th><th><?php _e('Ações realizadas', 'gestao-coletiva'); ?></th><th><?php _e('Trabalho', 'gestao-coletiva'); ?></th><th class="gc-num"><?php _e('Tempo', 'gestao-coletiva'); ?></th></tr></thead>
        <tbody>
        <?php foreach ($registros as $registro): ?>
        <tr>
            <td><?php echo esc_html(mysql2date('d/m/Y', $registro->work_date)); ?></td>
            <td><?php echo esc_html($registro->user_name ?: __('Conta removida', 'gestao-coletiva')); ?></td>
            <td><a href="<?php echo esc_url(GC_Colaboracao::url('gc-tarefas', array('tarefa' => $registro->task_id))); ?>"><?php echo esc_html($registro->task_title); ?></a><br><small><?php echo esc_html($registro->project_name); ?></small></td>
            <td><?php echo nl2br(esc_html($registro->description)); ?>
                <?php if (QL_Work::can_edit_entry($registro)): ?>
                <div class="ql-work" data-task-id="<?php echo (int) $registro->task_id; ?>" data-work-reload>
                    <div class="ql-work-message" role="alert" hidden></div>
                    <?php echo QL_Work::render_entry_form($registro); ?>
                </div>
                <?php endif; ?></td>
            <td><?php echo esc_html(QL_Work::get_type_label($registro->work_type)); ?></td>
            <td class="gc-num"><?php echo esc_html(QL_Work::format_time($registro->seconds)); ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>
