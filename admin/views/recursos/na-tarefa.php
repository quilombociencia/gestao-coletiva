<?php
/**
 * Recursos reservados para uma tarefa. Aparece no painel da tarefa, no quadro e em Colaboração
 */
if (!defined('ABSPATH')) {
    exit;
}

$disponiveis = $pode_trabalhar ? GC_Recurso::listar(array('emprestavel' => true, 'estado' => 'ativo')) : array();
if (!$reservas && !$disponiveis) {
    return;
}
?>
<section>
    <h3><?php _e('Recursos', 'gestao-coletiva'); ?></h3>
    <?php foreach ($reservas as $reserva): ?>
    <p><a href="<?php echo esc_url(GC_Recursos::url('gc-recursos-reservas', array('reserva' => $reserva->id))); ?>"><?php echo esc_html($reserva->nome); ?></a>
        <small><?php echo esc_html(mysql2date('d/m/Y H:i', $reserva->inicio) . ' a ' . mysql2date('d/m/Y H:i', $reserva->fim) . ', '
            . (GC_Reserva::atrasada($reserva) ? __('devolução em atraso', 'gestao-coletiva') : GC_Reserva::estados()[$reserva->estado])); ?></small></p>
    <?php endforeach; ?>
    <?php if ($disponiveis): ?>
    <form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
        <input type="hidden" name="page" value="gc-recursos-reservas"><input type="hidden" name="tarefa" value="<?php echo (int) $tarefa->id; ?>">
        <label><?php _e('Reservar para esta tarefa', 'gestao-coletiva'); ?>
            <select name="reservar" required><option value=""><?php _e('Escolha', 'gestao-coletiva'); ?></option>
                <?php foreach ($disponiveis as $recurso): ?><option value="<?php echo (int) $recurso->id; ?>"><?php echo esc_html("$recurso->nome ($recurso->codigo)"); ?></option><?php endforeach; ?></select></label>
        <button class="button"><?php _e('Continuar', 'gestao-coletiva'); ?></button>
    </form>
    <?php endif; ?>
</section>
