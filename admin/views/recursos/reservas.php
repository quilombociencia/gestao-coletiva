<?php
/**
 * Todas as reservas que a pessoa pode acompanhar
 */
if (!defined('ABSPATH')) {
    exit;
}

$estado = isset($_GET['estado']) && isset(GC_Reserva::estados()[$_GET['estado']]) ? $_GET['estado'] : '';
$dono = $_GET['dono'] ?? '';
$dono = is_numeric($dono) ? (int) $dono : '';
$so_minhas = !empty($_GET['minhas']);
$filtros = array('estados' => $estado ? array($estado) : array());
if ($dono !== '') {
    $filtros['donos'] = array($dono);
}
if ($so_minhas) {
    $filtros['solicitante'] = get_current_user_id();
}
$lista = GC_Reserva::listar($filtros);
?>
<h1><?php _e('Reservas', 'gestao-coletiva'); ?>
    <a class="page-title-action" href="<?php echo esc_url(GC_Recursos::url('gc-recursos-patrimonio')); ?>"><?php _e('Reservar um objeto', 'gestao-coletiva'); ?></a></h1>
<form method="get" class="gc-form-inline">
    <input type="hidden" name="page" value="gc-recursos-reservas">
    <label><?php _e('De quem é', 'gestao-coletiva'); ?> <select name="dono"><?php GC_Recursos::opcoes(GC_Recurso::donos(), $dono, __('Todos', 'gestao-coletiva')); ?></select></label>
    <label><?php _e('Estado', 'gestao-coletiva'); ?> <select name="estado"><?php GC_Recursos::opcoes(GC_Reserva::estados(), $estado, __('Todos', 'gestao-coletiva')); ?></select></label>
    <label><input type="checkbox" name="minhas" value="1" <?php checked($so_minhas); ?>> <?php _e('Só as minhas', 'gestao-coletiva'); ?></label>
    <button class="button button-primary"><?php _e('Filtrar', 'gestao-coletiva'); ?></button>
</form>
<?php include __DIR__ . '/tabela-reservas.php'; ?>
<?php if (count($lista) === 300): ?><p><?php _e('Mostrando as 300 mais recentes. As outras estão no relatório.', 'gestao-coletiva'); ?></p><?php endif; ?>
