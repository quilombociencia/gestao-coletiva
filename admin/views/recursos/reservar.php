<?php
/**
 * Pedir uma reserva de $recurso, com a tarefa já escolhida se o pedido veio dela
 */
if (!defined('ABSPATH')) {
    exit;
}

$projetos = $tarefas = array();
$tarefa_id = (int) GC_Recursos::campo('tarefa_id', (int) ($_GET['tarefa'] ?? 0));
if (class_exists('QL_Work')) {
    $projetos = array_filter(QL_Work::get_projects(), function($projeto) {
        return !in_array($projeto->status, array('completed', 'archived'), true);
    });
    foreach (QL_Work::get_tasks(array('projects' => array_keys($projetos), 'state' => 'open', 'limit' => 1000)) as $tarefa) {
        $tarefas[$tarefa->project_name][$tarefa->id] = $tarefa->title;
    }
}
$aprovam = array_diff_key(GC_Recurso::responsaveis($recurso->dono_id), array(get_current_user_id() => 1));
$ocupado = GC_Reserva::listar(array('recurso' => $recurso->id, 'estados' => array('aprovada', 'em_uso')));
$campo_data = function($nome) {
    return '<input type="datetime-local" name="' . $nome . '" min="' . esc_attr(current_time('Y-m-d\T00:00')) . '" value="' . esc_attr(GC_Recursos::campo($nome)) . '" required>';
};
?>
<p><a href="<?php echo esc_url(GC_Recursos::url('gc-recursos-patrimonio', array('recurso' => $recurso->id))); ?>">← <?php echo esc_html($recurso->nome); ?></a></p>
<h1><?php echo esc_html(sprintf(__('Reservar: %s', 'gestao-coletiva'), $recurso->nome)); ?></h1>
<?php if ($recurso->estado !== 'ativo' || !$recurso->emprestavel): ?>
<div class="notice notice-warning inline"><p><?php _e('Este objeto não está disponível para reserva.', 'gestao-coletiva'); ?></p></div>
<?php return; endif; ?>
<p><?php echo esc_html(sprintf(__('De: %1$s. %2$s', 'gestao-coletiva'), GC_Recurso::nome_do_dono($recurso->dono_id), $recurso->descricao_curta)); ?></p>
<?php if (count($aprovam) < GC_Reserva::APROVACOES): ?>
<div class="notice notice-warning inline"><p><?php echo esc_html(sprintf(
    _n('Hoje só %d pessoa pode aprovar este pedido, e são necessárias duas. Você pode pedir, mas a reserva só vale quando mais alguém assumir esse papel.', 'Hoje %d pessoas podem aprovar este pedido, e são necessárias duas. Você pode pedir, mas a reserva só vale quando alguém assumir esse papel.', count($aprovam), 'gestao-coletiva'), count($aprovam))); ?></p></div>
<?php endif; ?>
<?php if ($ocupado): ?>
<p><?php _e('Já reservado:', 'gestao-coletiva'); ?> <?php echo esc_html(implode('; ', array_map(function($reserva) {
    return mysql2date('d/m/Y H:i', $reserva->inicio) . ' a ' . mysql2date('d/m/Y H:i', $reserva->fim) . ($reserva->natureza === 'material' ? ' (' . GC_Recurso::quantidade($reserva->quantidade, $reserva->unidade) . ')' : '')
        . (GC_Reserva::atrasada($reserva) ? ', ' . __('ainda não devolvido', 'gestao-coletiva') : '');
}, array_reverse($ocupado)))); ?></p>
<?php endif; ?>

<?php GC_Recursos::abrir_formulario('solicitar', array('recurso_id' => $recurso->id), 'gc-caixa gc-recursos-form'); ?>
    <label><?php _e('Retirada', 'gestao-coletiva'); ?> <?php echo $campo_data('inicio'); ?></label>
    <label><?php _e('Devolução', 'gestao-coletiva'); ?> <?php echo $campo_data('fim'); ?></label>
    <?php if ($recurso->natureza === 'material'): ?>
    <label><?php echo esc_html(sprintf(__('Quantidade (há %s)', 'gestao-coletiva'), GC_Recurso::quantidade($recurso->quantidade, $recurso->unidade))); ?>
        <input type="number" name="quantidade" min="0.001" step="0.001" max="<?php echo esc_attr((float) $recurso->quantidade); ?>" value="<?php echo esc_attr(GC_Recursos::campo('quantidade')); ?>" required></label>
    <?php endif; ?>
    <label class="gc-largo"><?php _e('Para que será usado', 'gestao-coletiva'); ?> <textarea name="finalidade" rows="3" required><?php echo esc_textarea(GC_Recursos::campo('finalidade')); ?></textarea></label>
    <?php if ($projetos): ?>
    <label><?php _e('Tarefa', 'gestao-coletiva'); ?> <select name="tarefa_id"><option value=""><?php _e('Nenhuma', 'gestao-coletiva'); ?></option>
        <?php foreach ($tarefas as $projeto => $lista): ?><optgroup label="<?php echo esc_attr($projeto); ?>"><?php GC_Recursos::opcoes($lista, $tarefa_id); ?></optgroup><?php endforeach; ?></select></label>
    <label><?php _e('Ou só o projeto', 'gestao-coletiva'); ?> <select name="projeto"><?php GC_Recursos::opcoes(array_map(function($projeto) { return $projeto->name; }, $projetos), GC_Recursos::campo('projeto'), __('Nenhum', 'gestao-coletiva')); ?></select></label>
    <?php endif; ?>
    <?php if ($recurso->custo_uso > 0): ?>
    <p class="gc-largo"><?php echo esc_html(sprintf(__('O uso custa %1$s %2$s. Com a aprovação, vira uma despesa prevista no fundo do projeto escolhido.', 'gestao-coletiva'), gc_valor_em_reais($recurso->custo_uso), GC_Recurso::bases()[$recurso->custo_base])); ?></p>
    <?php endif; ?>
    <p class="gc-largo"><button class="button button-primary"><?php _e('Pedir reserva', 'gestao-coletiva'); ?></button></p>
</form>
