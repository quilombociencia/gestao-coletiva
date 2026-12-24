<?php
/**
 * Tabela de $tarefas, com $abertos_por_tarefa (cronômetros da pessoa)
 */
if (!defined('ABSPATH')) {
    exit;
}

if (!$tarefas): ?>
<p><?php _e('Nenhuma tarefa.', 'gestao-coletiva'); ?></p>
<?php return; endif; ?>
<div class="gc-rolagem">
<table class="wp-list-table widefat striped gc-lista-tarefas">
    <thead><tr>
        <th><?php _e('Tarefa', 'gestao-coletiva'); ?></th>
        <th><?php _e('Com quem está', 'gestao-coletiva'); ?></th>
        <th><?php _e('Estado', 'gestao-coletiva'); ?></th>
        <th><?php _e('Prazo', 'gestao-coletiva'); ?></th>
        <th><?php _e('Trabalho', 'gestao-coletiva'); ?></th>
        <th class="gc-num"><?php _e('Estimado', 'gestao-coletiva'); ?></th>
        <th class="gc-num"><?php _e('Efetivo', 'gestao-coletiva'); ?></th>
        <th><?php _e('Tempo', 'gestao-coletiva'); ?></th>
    </tr></thead>
    <tbody>
    <?php foreach ($tarefas as $tarefa):
        $concluida = in_array($tarefa->status, array('completed', 'closed'), true);
        $projeto_encerrado = in_array($projetos[$tarefa->project_id]->status ?? '', array('completed', 'archived'), true);
        $prazo = $tarefa->due_date ? substr($tarefa->due_date, 0, 10) : '';
        ?>
    <tr>
        <td class="<?php echo $tarefa->parent_task_id ? 'gc-subtarefa' : ''; ?>">
            <a href="<?php echo esc_url(GC_Colaboracao::url('gc-tarefas', array('tarefa' => $tarefa->id))); ?>"><strong><?php echo esc_html($tarefa->title); ?></strong></a><br>
            <small><?php echo esc_html($tarefa->parent_title ? sprintf(__('Parte de: %s', 'gestao-coletiva'), $tarefa->parent_title) : $tarefa->project_name);
            if ($tarefa->subtasks) {
                echo ' · ' . esc_html(sprintf(__('%1$d de %2$d subtarefas concluídas', 'gestao-coletiva'), $tarefa->subtasks_done, $tarefa->subtasks));
            } ?></small>
        </td>
        <td><?php echo esc_html($tarefa->assigned_user_name ?: ($tarefa->assigned_instance_name ?: '—')); ?></td>
        <td><?php echo esc_html(QL_Work::get_status_label($tarefa->status)); ?></td>
        <td class="<?php echo $prazo && !$concluida && $prazo < current_time('Y-m-d') ? 'gc-atrasada' : ''; ?>"><?php echo $prazo ? esc_html(mysql2date('d/m/Y', $prazo)) : '—'; ?></td>
        <td><?php echo esc_html(QL_Work::get_type_label($tarefa->work_type)); ?></td>
        <td class="gc-num"><?php echo $tarefa->total_estimated > 0 ? GC_Colaboracao::horas($tarefa->total_estimated) : '—'; ?></td>
        <td class="gc-num <?php echo $tarefa->total_estimated > 0 && $tarefa->total_actual > $tarefa->total_estimated ? 'gc-atrasada' : ''; ?>"><?php echo GC_Colaboracao::horas($tarefa->total_actual); ?></td>
        <td><?php echo GC_Colaboracao::botoes_cronometro($tarefa->id, $abertos_por_tarefa[$tarefa->id] ?? null, $concluida || $projeto_encerrado); ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
