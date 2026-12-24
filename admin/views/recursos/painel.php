<?php
/**
 * Painel de Recursos: o que espera por mim, o que está comigo e quem cuida de quê
 */
if (!defined('ABSPATH')) {
    exit;
}

$eu = get_current_user_id();
$donos = GC_Recurso::donos();
$cuido = array_keys(array_filter($donos, function($id) use ($eu) {
    return isset(GC_Recurso::responsaveis($id)[$eu]);
}, ARRAY_FILTER_USE_KEY));
$pedidos = $cuido ? GC_Reserva::listar(array('donos' => $cuido, 'estados' => array('solicitada'))) : array();
$para_aprovar = array_filter($pedidos, function($reserva) {
    return GC_Reserva::pode_decidir($reserva) === true;
});
$andamento = $cuido ? GC_Reserva::listar(array('donos' => $cuido, 'estados' => array('aprovada', 'em_uso'))) : array();
$minhas = GC_Reserva::listar(array('solicitante' => $eu, 'estados' => array('solicitada', 'aprovada', 'em_uso')));

$recursos = GC_Recurso::listar(array('limite' => 20000));
$visiveis = GC_Recursos::donos_visiveis();
$valor = array_sum(array_map(function($recurso) use ($visiveis) {
    return isset($visiveis[$recurso->dono_id]) ? $recurso->quantidade * $recurso->valor_unitario : 0;
}, $recursos));
$por_natureza = array_count_values(array_column($recursos, 'natureza'));
$acabando = array_filter($recursos, function($recurso) {
    return isset($recurso->parametros['minimo']) && $recurso->quantidade < (float) $recurso->parametros['minimo'] && GC_Recurso::pode_cuidar($recurso->dono_id);
});
$pode_cadastrar = array_filter(array_keys($donos), array('GC_Recurso', 'pode_cuidar'));
?>
<h1><?php _e('Recursos', 'gestao-coletiva'); ?>
    <a class="page-title-action" href="<?php echo esc_url(GC_Recursos::url('gc-recursos-patrimonio')); ?>"><?php _e('Reservar um objeto', 'gestao-coletiva'); ?></a>
    <?php if ($pode_cadastrar): ?><a class="page-title-action" href="<?php echo esc_url(GC_Recursos::url('gc-recursos-patrimonio', array('novo' => 1))); ?>"><?php _e('Cadastrar objeto', 'gestao-coletiva'); ?></a><?php endif; ?></h1>

<div class="gc-numeros">
    <?php foreach (GC_Recurso::naturezas() as $natureza => $nome): ?>
    <div class="gc-caixa"><span><?php echo esc_html(array('espaco' => __('Espaços', 'gestao-coletiva'), 'equipamento' => __('Equipamentos', 'gestao-coletiva'), 'material' => __('Materiais', 'gestao-coletiva'))[$natureza]); ?></span>
        <strong><?php echo (int) ($por_natureza[$natureza] ?? 0); ?></strong></div>
    <?php endforeach; ?>
    <div class="gc-caixa"><span><?php _e('Valor estimado que você pode ver', 'gestao-coletiva'); ?></span> <strong><?php echo esc_html(gc_valor_em_reais($valor)); ?></strong></div>
</div>

<?php if ($para_aprovar): ?>
<h2><?php _e('Esperando a sua aprovação', 'gestao-coletiva'); ?></h2>
<?php $lista = $para_aprovar; include __DIR__ . '/tabela-reservas.php'; ?>
<?php endif; ?>

<h2><?php _e('Minhas reservas', 'gestao-coletiva'); ?></h2>
<?php $lista = $minhas; include __DIR__ . '/tabela-reservas.php'; ?>

<?php if ($andamento): ?>
<h2><?php _e('Para entregar e receber de volta', 'gestao-coletiva'); ?></h2>
<?php $lista = $andamento; include __DIR__ . '/tabela-reservas.php'; ?>
<?php endif; ?>

<?php if ($acabando): ?>
<h2><?php _e('Materiais acabando', 'gestao-coletiva'); ?></h2>
<ul class="ul-disc">
    <?php foreach ($acabando as $recurso): ?>
    <li><a href="<?php echo esc_url(GC_Recursos::url('gc-recursos-patrimonio', array('recurso' => $recurso->id))); ?>"><?php echo esc_html($recurso->nome); ?></a>:
        <?php echo esc_html(sprintf(__('restam %s', 'gestao-coletiva'), GC_Recurso::quantidade($recurso->quantidade, $recurso->unidade))); ?></li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>

<h2><?php _e('Quem cuida do patrimônio', 'gestao-coletiva'); ?></h2>
<p><?php _e('Estas pessoas cadastram, aprovam reservas, entregam e recebem. Cada reserva precisa de duas aprovações, e quem pede não conta.', 'gestao-coletiva'); ?></p>
<div class="gc-rolagem">
<table class="wp-list-table widefat striped">
    <thead><tr><th><?php _e('De quem é', 'gestao-coletiva'); ?></th><th><?php _e('Pessoas', 'gestao-coletiva'); ?></th></tr></thead>
    <tbody>
    <?php foreach ($donos as $id => $nome): $pessoas = GC_Recurso::responsaveis($id); ?>
    <tr><td><?php echo esc_html($nome); ?></td>
        <td><?php echo esc_html(implode(', ', array_column($pessoas, 'name')) ?: '—');
            if (count($pessoas) < GC_Reserva::APROVACOES): ?>
            <p class="gc-atrasada"><?php echo esc_html($id
                ? __('Faltam pessoas para aprovar reservas: são necessárias ao menos duas da instância com papel de Gestão, Documentação ou Operação.', 'gestao-coletiva')
                : __('Faltam pessoas para aprovar reservas: são necessárias ao menos duas que respondam por Gestão, Documentação ou Operação no coletivo.', 'gestao-coletiva')); ?>
                <?php if (class_exists('QL_Responsibility_System')): ?><a href="<?php echo esc_url(admin_url('admin.php?page=quilombo-lab-responsibilities')); ?>"><?php _e('Ver responsabilidades', 'gestao-coletiva'); ?></a><?php endif; ?></p>
            <?php endif; ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
