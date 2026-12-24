<?php
/**
 * Colaboração: o que a pessoa está fazendo e as horas do mês. Variáveis vêm de GC_Colaboracao::pagina()
 */
if (!defined('ABSPATH')) {
    exit;
}

$eu = get_current_user_id();
$inicio = current_time('Y-m-01');
$fim = current_time('Y-m-t');
$abertos = QL_Work::get_open_entries($eu);
$abertos_por_tarefa = array_column($abertos, null, 'task_id');
$minhas = QL_Work::get_tasks(array('projects' => $ids, 'state' => 'open', 'assignee' => $eu, 'limit' => 50));
$minhas_horas = QL_Work::get_totals('user', array('projects' => $ids, 'from' => $inicio, 'to' => $fim, 'user' => $eu))[$eu] ?? null;
$por_projeto = QL_Work::get_totals('project', array('projects' => $ids, 'from' => $inicio, 'to' => $fim));
$tempo = array('QL_Work', 'format_time');
?>
<div class="wrap gc-colaboracao">
    <h1><?php _e('Colaboração', 'gestao-coletiva'); ?>
        <a class="page-title-action" href="<?php echo esc_url(GC_Colaboracao::url('gc-horas')); ?>"><?php _e('Lançar horas', 'gestao-coletiva'); ?></a></h1>
    
    <?php if (!$projetos): ?>
    <div class="notice notice-info inline"><p><?php _e('Você ainda não participa de nenhum projeto. As tarefas e as horas aparecem aqui quando você entrar em um.', 'gestao-coletiva'); ?></p></div>
    <?php else: ?>
    
    <?php if ($abertos): ?>
    <h2><?php _e('Em andamento', 'gestao-coletiva'); ?></h2>
    <?php foreach ($abertos as $aberto): ?>
    <div class="gc-caixa gc-em-andamento">
        <div><a href="<?php echo esc_url(GC_Colaboracao::url('gc-tarefas', array('tarefa' => $aberto->task_id))); ?>"><strong><?php echo esc_html($aberto->task_title); ?></strong></a><br>
            <small><?php echo esc_html($aberto->project_name); ?></small></div>
        <?php echo GC_Colaboracao::botoes_cronometro($aberto->task_id, $aberto, false); ?>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
    
    <h2><?php _e('Minhas horas neste mês', 'gestao-coletiva'); ?></h2>
    <div class="gc-numeros">
        <?php foreach (array('total' => __('Total', 'gestao-coletiva')) + QL_Work::get_work_types() as $tipo => $nome): ?>
        <div class="gc-caixa"><span><?php echo esc_html($nome); ?></span><strong><?php echo $tempo($minhas_horas[$tipo] ?? 0); ?></strong></div>
        <?php endforeach; ?>
    </div>
    
    <h2><?php _e('Comigo ou com instâncias de que participo', 'gestao-coletiva'); ?></h2>
    <?php $tarefas = $minhas; include GC_PLUGIN_PATH . 'admin/views/colaboracao/lista-tarefas.php'; ?>
    <p><a href="<?php echo esc_url(GC_Colaboracao::url('gc-tarefas')); ?>"><?php _e('Ver todas as tarefas', 'gestao-coletiva'); ?></a></p>
    
    <h2><?php _e('Meus projetos neste mês', 'gestao-coletiva'); ?></h2>
    <?php if (!$por_projeto): ?>
    <p><?php _e('Nenhuma hora registrada neste mês.', 'gestao-coletiva'); ?></p>
    <?php else: ?>
    <table class="wp-list-table widefat striped">
        <thead><tr><th><?php _e('Projeto', 'gestao-coletiva'); ?></th><?php foreach (QL_Work::get_work_types() as $nome): ?><th class="gc-num"><?php echo esc_html($nome); ?></th><?php endforeach; ?><th class="gc-num"><?php _e('Total', 'gestao-coletiva'); ?></th></tr></thead>
        <tbody>
        <?php foreach ($por_projeto as $id => $linha): ?>
        <tr><td><a href="<?php echo esc_url(GC_Colaboracao::url('gc-relatorio-horas', array('projeto' => $id))); ?>"><?php echo esc_html($linha['name']); ?></a></td>
            <?php foreach (array('voluntary', 'indirect', 'direct', 'total') as $tipo): ?><td class="gc-num"><?php echo $tempo($linha[$tipo]); ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
    <?php endif; ?>
</div>
