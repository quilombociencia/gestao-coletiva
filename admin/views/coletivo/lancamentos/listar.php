<?php
$fundo_id = GC_Permissao::fundo_do_pedido($_GET);
$filtros = array('projeto_id' => $fundo_id);
if (isset($_GET['tipo']) && !empty($_GET['tipo'])) {
    $filtros['tipo'] = sanitize_text_field($_GET['tipo']);
}
if (isset($_GET['estado']) && !empty($_GET['estado'])) {
    $filtros['estado'] = sanitize_text_field($_GET['estado']);
}
if (isset($_GET['autor_id']) && intval($_GET['autor_id']) > 0) {
    $filtros['autor_id'] = intval($_GET['autor_id']);
    if ($filtros['autor_id'] !== get_current_user_id() && !GC_Permissao::pode('administrar', $fundo_id)) {
        $filtros['sem_anonimas'] = true;
    }
}

$serie = isset($_GET['serie']) ? GC_Lancamento::obter(intval($_GET['serie'])) : null;
if ($serie && GC_Permissao::pode('ver', $serie->projeto_id)) {
    $fundo_id = (int) $serie->projeto_id;
    $filtros['projeto_id'] = $fundo_id;
    $filtros['serie'] = (int) ($serie->lancamento_pai_id ?: $serie->id);
}

$lancamentos = GC_Lancamento::listar($filtros);
?>

<div class="wrap">
    <h1>
        <?php _e('Lançamentos', 'gestao-coletiva'); ?>
        <a href="<?php echo admin_url('admin.php?page=gc-lancamentos&action=criar&projeto_id=' . $fundo_id); ?>" class="page-title-action">
            <?php _e('Adicionar Novo', 'gestao-coletiva'); ?>
        </a>
    </h1>
    
    <?php GC_Permissao::seletor('gc-lancamentos'); ?>
    
    <?php if (isset($filtros['serie'])): ?>
    <p><strong><?php printf(esc_html__('Série de recorrência do lançamento #%s', 'gestao-coletiva'), esc_html($serie->numero_unico)); ?></strong></p>
    <?php endif; ?>
    
    <!-- Filtros -->
    <div class="gc-filtros">
        <form method="get" class="gc-filtros-form">
            <input type="hidden" name="page" value="gc-lancamentos">
            <input type="hidden" name="projeto_id" value="<?php echo $fundo_id; ?>">
            
            <select name="tipo">
                <option value=""><?php _e('Todos os tipos', 'gestao-coletiva'); ?></option>
                <option value="receita" <?php selected(isset($_GET['tipo']) && $_GET['tipo'] == 'receita'); ?>>
                    <?php _e('Receitas', 'gestao-coletiva'); ?>
                </option>
                <option value="despesa" <?php selected(isset($_GET['tipo']) && $_GET['tipo'] == 'despesa'); ?>>
                    <?php _e('Despesas', 'gestao-coletiva'); ?>
                </option>
            </select>
            
            <select name="estado">
                <option value=""><?php _e('Todos os estados', 'gestao-coletiva'); ?></option>
                <option value="previsto" <?php selected(isset($_GET['estado']) && $_GET['estado'] == 'previsto'); ?>>
                    <?php _e('Previsto', 'gestao-coletiva'); ?>
                </option>
                <option value="efetivado" <?php selected(isset($_GET['estado']) && $_GET['estado'] == 'efetivado'); ?>>
                    <?php _e('Efetivado', 'gestao-coletiva'); ?>
                </option>
                <option value="cancelado" <?php selected(isset($_GET['estado']) && $_GET['estado'] == 'cancelado'); ?>>
                    <?php _e('Cancelado', 'gestao-coletiva'); ?>
                </option>
                <option value="expirado" <?php selected(isset($_GET['estado']) && $_GET['estado'] == 'expirado'); ?>>
                    <?php _e('Expirado', 'gestao-coletiva'); ?>
                </option>
                <option value="em_contestacao" <?php selected(isset($_GET['estado']) && $_GET['estado'] == 'em_contestacao'); ?>>
                    <?php _e('Em Contestação', 'gestao-coletiva'); ?>
                </option>
            </select>
            
            <?php submit_button(__('Filtrar', 'gestao-coletiva'), 'secondary', 'submit', false); ?>
            <a href="<?php echo admin_url('admin.php?page=gc-lancamentos&projeto_id=' . $fundo_id); ?>" class="button">
                <?php _e('Limpar', 'gestao-coletiva'); ?>
            </a>
        </form>
    </div>
    
    <!-- Lista de Lançamentos -->
    <?php if (!empty($lancamentos)): ?>
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th scope="col"><?php _e('Número', 'gestao-coletiva'); ?></th>
                <th scope="col"><?php _e('Tipo', 'gestao-coletiva'); ?></th>
                <th scope="col"><?php _e('Descrição', 'gestao-coletiva'); ?></th>
                <th scope="col"><?php _e('Valor', 'gestao-coletiva'); ?></th>
                <th scope="col"><?php _e('Estado', 'gestao-coletiva'); ?></th>
                <th scope="col"><?php _e('Autor', 'gestao-coletiva'); ?></th>
                <th scope="col"><?php _e('Data', 'gestao-coletiva'); ?></th>
                <th scope="col"><?php _e('Prazo', 'gestao-coletiva'); ?></th>
                <th scope="col"><?php _e('Ações', 'gestao-coletiva'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($lancamentos as $lancamento): 
                $prazo_vencido = $lancamento->prazo_atual < current_time('mysql');
                $contador_contestacoes = GC_Lancamento::contar_contestacoes($lancamento->id);
            ?>
            <tr>
                <td>
                    <strong>
                        <a href="<?php echo admin_url('admin.php?page=gc-lancamentos&action=ver&id=' . $lancamento->id); ?>">
                            #<?php echo esc_html($lancamento->numero_unico); ?>
                        </a>
                    </strong>
                </td>
                <td>
                    <span class="gc-badge gc-tipo-<?php echo $lancamento->tipo; ?>">
                        <?php echo ($lancamento->tipo == 'receita') ? __('Receita', 'gestao-coletiva') : __('Despesa', 'gestao-coletiva'); ?>
                    </span>
                </td>
                <td><?php echo esc_html($lancamento->descricao_curta); ?></td>
                <td class="gc-valor <?php echo ($lancamento->tipo == 'receita') ? 'gc-positivo' : 'gc-negativo'; ?>">
                    R$ <?php echo number_format($lancamento->valor, 2, ',', '.'); ?>
                    <?php if ($lancamento->parcelas > 1 || $lancamento->recorrencia !== 'unica'): ?><br><small><?php echo esc_html(GC_Lancamento::texto_recorrencia($lancamento)); ?></small><?php endif; ?>
                    <?php if ($faixa = GC_Lancamento::texto_faixa($lancamento)): ?><br><small><?php echo esc_html($faixa); ?></small><?php endif; ?>
                </td>
                <td>
                    <span class="gc-badge gc-estado-<?php echo $lancamento->estado; ?>">
                        <?php echo esc_html(gc_estado_para_texto($lancamento->estado)); ?>
                    </span>
                    <?php if ($contador_contestacoes > 0): ?>
                        <br><small style="color: #d63638;">
                            <?php printf(_n('%d contestação', '%d contestações', $contador_contestacoes, 'gestao-coletiva'), $contador_contestacoes); ?>
                        </small>
                    <?php endif; ?>
                </td>
                <td><?php echo esc_html(GC_Lancamento::nome_do_autor($lancamento)); ?></td>
                <td><?php echo date('d/m/Y H:i', strtotime($lancamento->data_criacao)); ?></td>
                <td>
                    <?php if ($lancamento->estado != 'efetivado' && $lancamento->estado != 'cancelado' && $lancamento->estado != 'aceito'): ?>
                        <span class="gc-prazo <?php echo $prazo_vencido ? 'gc-prazo-vencido' : ''; ?>">
                            <?php echo date('d/m/Y H:i', strtotime($lancamento->prazo_atual)); ?>
                        </span>
                        <br>
                        <small><?php echo esc_html(ucfirst(str_replace('_', ' ', $lancamento->tipo_prazo))); ?></small>
                    <?php else: ?>
                        <span class="gc-prazo-finalizado">-</span>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="<?php echo admin_url('admin.php?page=gc-lancamentos&action=ver&id=' . $lancamento->id); ?>" class="button button-small">
                        <?php _e('Ver', 'gestao-coletiva'); ?>
                    </a>
                    
                    <?php if ($anexos = GC_Lancamento::anexos_visiveis($lancamento)): ?>
                        <a href="<?php echo esc_url($anexos[0]); ?>" target="_blank" class="button button-small" title="<?php echo count($anexos) > 1 ? sprintf(__('%d anexos', 'gestao-coletiva'), count($anexos)) : __('1 anexo', 'gestao-coletiva'); ?>">
                            <?php _e('Anexos', 'gestao-coletiva'); ?> (<?php echo count($anexos); ?>)
                        </a>
                    <?php endif; ?>
                    
                    <?php if (GC_Lancamento::pode_editar($lancamento->id)): ?>
                        <a href="<?php echo admin_url('admin.php?page=gc-lancamentos&action=editar&id=' . $lancamento->id); ?>" class="button button-small">
                            <?php _e('Editar', 'gestao-coletiva'); ?>
                        </a>
                    <?php endif; ?>
                    
                    <?php if ($contador_contestacoes > 0): ?>
                        <button type="button" class="button button-small gc-ver-contestacoes-lancamento" data-id="<?php echo $lancamento->id; ?>">
                            <?php _e('Ver Contestações', 'gestao-coletiva'); ?> (<?php echo $contador_contestacoes; ?>)
                        </button>
                    <?php endif; ?>
                    
                    <?php if (GC_Lancamento::pode_efetivar($lancamento)): ?>
                        <button type="button" class="button button-small gc-atualizar-estado" 
                                data-id="<?php echo $lancamento->id; ?>" 
                                data-estado="efetivado">
                            <?php _e('Efetivar', 'gestao-coletiva'); ?>
                        </button>
                    <?php else: GC_Lancamento::mostrar_impedimentos($lancamento); endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="gc-empty-state">
        <h3><?php _e('Nenhum lançamento encontrado', 'gestao-coletiva'); ?></h3>
        <p><?php _e('Não há lançamentos que correspondam aos critérios selecionados.', 'gestao-coletiva'); ?></p>
        <a href="<?php echo admin_url('admin.php?page=gc-lancamentos&action=criar&projeto_id=' . $fundo_id); ?>" class="button button-primary">
            <?php _e('Criar Primeiro Lançamento', 'gestao-coletiva'); ?>
        </a>
    </div>
    <?php endif; ?>
</div>

