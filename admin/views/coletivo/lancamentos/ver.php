<?php
if (!$id) {
    wp_die(__('ID do lançamento não informado', 'gestao-coletiva'));
}

$lancamento = GC_Lancamento::obter($id);
if (!$lancamento || !GC_Permissao::pode('ver', $lancamento->projeto_id)) {
    wp_die(__('Lançamento não encontrado', 'gestao-coletiva'));
}

$pode_editar = GC_Lancamento::pode_editar($id);
$contador_contestacoes = GC_Lancamento::contar_contestacoes($id);
?>

<div class="wrap">
    <h1>
        <?php _e('Lançamento', 'gestao-coletiva'); ?> #<?php echo esc_html($lancamento->numero_unico); ?>
        <?php if ($pode_editar): ?>
            <a href="<?php echo admin_url('admin.php?page=gc-lancamentos&action=editar&id=' . $id); ?>" class="page-title-action">
                <?php _e('Editar', 'gestao-coletiva'); ?>
            </a>
        <?php endif; ?>
    </h1>
    
    <div class="gc-lancamento-detalhes">
        <div class="gc-card">
            <div class="gc-row">
                <div class="gc-info-basica">
                    <h3><?php _e('Informações Básicas', 'gestao-coletiva'); ?></h3>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php _e('Número Único:', 'gestao-coletiva'); ?></th>
                            <td><strong>#<?php echo esc_html($lancamento->numero_unico); ?></strong></td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('Tipo:', 'gestao-coletiva'); ?></th>
                            <td>
                                <span class="gc-badge gc-tipo-<?php echo $lancamento->tipo; ?>">
                                    <?php echo ($lancamento->tipo == 'receita') ? __('Receita', 'gestao-coletiva') : __('Despesa', 'gestao-coletiva'); ?>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('Estado:', 'gestao-coletiva'); ?></th>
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
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('Valor:', 'gestao-coletiva'); ?></th>
                            <td class="gc-valor <?php echo ($lancamento->tipo == 'receita') ? 'gc-positivo' : 'gc-negativo'; ?>">
                                <strong>R$ <?php echo number_format($lancamento->valor, 2, ',', '.'); ?></strong>
                                <?php if ($faixa = GC_Lancamento::texto_faixa($lancamento)): ?><br><small><?php printf(esc_html__('Estimativa: %s', 'gestao-coletiva'), esc_html($faixa)); ?></small><?php endif; ?>
                                <?php if ($lancamento->tipo === 'despesa' && $lancamento->valor_previsto !== null && (float) $lancamento->valor_previsto !== (float) $lancamento->valor): ?><br><small><?php printf(esc_html__('Valor esperado: %s', 'gestao-coletiva'), esc_html(gc_valor_em_reais($lancamento->valor_previsto))); ?></small><?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('Autor:', 'gestao-coletiva'); ?></th>
                            <td><?php echo esc_html(GC_Lancamento::nome_do_autor($lancamento)); ?></td>
                        </tr>
                        <tr>
                            <th scope="row"><?php _e('Recorrência:', 'gestao-coletiva'); ?></th>
                            <td>
                                <?php echo esc_html(GC_Lancamento::texto_recorrencia($lancamento)); ?>
                                <?php if ($lancamento->recorrencia !== 'unica'): ?>
                                    <?php if ($lancamento->recorrencia_ativa): ?>
                                        <span class="gc-badge gc-badge-success"><?php _e('Ativa', 'gestao-coletiva'); ?></span>
                                    <?php else: ?>
                                        <span class="gc-badge gc-badge-error"><?php _e('Cancelada', 'gestao-coletiva'); ?></span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                        
                        <?php if ($lancamento->lancamento_pai_id): ?>
                        <tr>
                            <th scope="row"><?php _e('Lançamento Pai:', 'gestao-coletiva'); ?></th>
                            <td>
                                <a href="<?php echo admin_url('admin.php?page=gc-lancamentos&action=ver&id=' . $lancamento->lancamento_pai_id); ?>">
                                    #<?php echo esc_html(GC_Lancamento::obter($lancamento->lancamento_pai_id)->numero_unico ?? 'N/A'); ?>
                                </a>
                            </td>
                        </tr>
                        <?php endif; ?>
                        
                        <?php if ($lancamento->data_proxima_recorrencia && $lancamento->recorrencia_ativa): ?>
                        <tr>
                            <th scope="row"><?php _e('Próxima Recorrência:', 'gestao-coletiva'); ?></th>
                            <td><?php echo date('d/m/Y H:i', strtotime($lancamento->data_proxima_recorrencia)); ?></td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>
                
                <div class="gc-info-datas">
                    <h3><?php _e('Datas e Prazos', 'gestao-coletiva'); ?></h3>
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row"><?php _e('Data de Criação:', 'gestao-coletiva'); ?></th>
                            <td><?php echo date('d/m/Y H:i', strtotime($lancamento->data_criacao)); ?></td>
                        </tr>
                        
                        <?php if ($lancamento->data_efetivacao): ?>
                        <tr>
                            <th scope="row"><?php _e('Data de Efetivação:', 'gestao-coletiva'); ?></th>
                            <td><?php echo date('d/m/Y H:i', strtotime($lancamento->data_efetivacao)); ?></td>
                        </tr>
                        <?php endif; ?>
                        
                        <tr>
                            <th scope="row"><?php _e('Data de Expiração:', 'gestao-coletiva'); ?></th>
                            <td><?php echo date('d/m/Y H:i', strtotime($lancamento->data_expiracao)); ?></td>
                        </tr>
                        
                        <?php if (!in_array($lancamento->estado, ['efetivado', 'cancelado', 'aceito'])): ?>
                        <tr>
                            <th scope="row"><?php _e('Prazo Atual:', 'gestao-coletiva'); ?></th>
                            <td>
                                <strong><?php echo date('d/m/Y H:i', strtotime($lancamento->prazo_atual)); ?></strong>
                                <br>
                                <small><?php echo esc_html(ucfirst(str_replace('_', ' ', $lancamento->tipo_prazo))); ?></small>
                                <?php if ($lancamento->prazo_atual < current_time('mysql')): ?>
                                    <span class="gc-prazo-vencido">(Vencido)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>
            
            <div class="gc-row">
                <div class="gc-descricoes">
                    <h3><?php _e('Descrições', 'gestao-coletiva'); ?></h3>
                    
                    <div class="gc-descricao">
                        <h4><?php _e('Descrição Curta:', 'gestao-coletiva'); ?></h4>
                        <p><?php echo esc_html($lancamento->descricao_curta); ?></p>
                        <?php $origem_texto = GC_Lancamento::texto_origem($lancamento); if ($origem_texto): ?><p><em><?php echo esc_html($origem_texto); ?></em></p><?php endif; ?>
                    </div>
                    
                    <?php if (!empty($lancamento->descricao_detalhada)): ?>
                    <div class="gc-descricao">
                        <h4><?php _e('Descrição Detalhada:', 'gestao-coletiva'); ?></h4>
                        <p><?php echo nl2br(esc_html($lancamento->descricao_detalhada)); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
                
                <?php if ($anexos = GC_Lancamento::anexos_visiveis($lancamento)): ?>
                <div class="gc-anexos">
                    <h3><?php _e('Anexos', 'gestao-coletiva'); ?></h3>
                    <div class="gc-lista-anexos">
                        <?php foreach ($anexos as $anexo): ?>
                        <div class="gc-anexo-item">
                            <a href="<?php echo esc_url($anexo); ?>" target="_blank" class="button">
                                <?php _e('Ver Anexo', 'gestao-coletiva'); ?>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Ações -->
            <div class="gc-acoes-container">
                <h3><?php _e('Ações', 'gestao-coletiva'); ?></h3>
                
                <div class="gc-acoes">
                    <?php if ($pode_editar): ?>
                        <a href="<?php echo admin_url('admin.php?page=gc-lancamentos&action=editar&id=' . $id); ?>" class="button button-primary">
                            <?php _e('Editar Lançamento', 'gestao-coletiva'); ?>
                        </a>
                    <?php endif; ?>
                    
                    <?php if (GC_Lancamento::pode_efetivar($lancamento)): ?>
                        <button type="button" class="button gc-atualizar-estado" data-id="<?php echo $id; ?>" data-estado="efetivado">
                            <?php _e('Efetivar', 'gestao-coletiva'); ?>
                        </button>
                    <?php elseif ($lancamento->estado == 'previsto' && GC_Lancamento::falta_comprovante($lancamento)): ?>
                        <p class="description"><strong><?php _e('Falta o comprovante desta despesa: sem ele, não pode ser efetivada. Anexe em Editar Lançamento.', 'gestao-coletiva'); ?></strong></p>
                    <?php elseif ($lancamento->estado == 'previsto' && GC_Permissao::pode('efetivar', $lancamento->projeto_id)): ?>
                        <p class="description"><?php _e('Você lançou ou alterou este valor: outra pessoa precisa efetivá-lo.', 'gestao-coletiva'); ?></p>
                    <?php endif; ?>
                    
                    <?php if ($lancamento->estado == 'previsto' && GC_Permissao::pode('administrar', $lancamento->projeto_id)): ?>
                        
                        <button type="button" class="button gc-atualizar-estado" data-id="<?php echo $id; ?>" data-estado="cancelado">
                            <?php _e('Cancelar', 'gestao-coletiva'); ?>
                        </button>
                    <?php endif; ?>
                    
                    
                    <?php 
                    // Estados que permitem gerar certificado
                    $estados_certificado = array('efetivado', 'confirmado', 'aceito', 'retificado_comunidade');
                    $user_id = get_current_user_id();
                    $eh_autor = $user_id && $lancamento->autor_id == $user_id;
                    $eh_admin = GC_Permissao::pode('administrar', $lancamento->projeto_id);
                    $pode_gerar = in_array($lancamento->estado, $estados_certificado) && 
                                $lancamento->tipo === 'receita' && 
                                ($eh_autor || $eh_admin);
                    if ($pode_gerar): 
                    ?>
                        <button type="button" class="button gc-gerar-certificado" data-id="<?php echo $id; ?>">
                            <?php _e('Gerar Certificado', 'gestao-coletiva'); ?>
                        </button>
                    <?php endif; ?>
                    
                    <!-- Ações de Recorrência -->
                    <?php if ($lancamento->parcelas > 1 && GC_Lancamento::eh_autor_ou_administra($lancamento)
                        && array_filter(GC_Lancamento::listar_serie_recorrencia($id), function($parcela) { return $parcela->estado === 'previsto'; })): ?>
                        <button type="button" class="button button-secondary gc-cancelar-recorrencia" data-id="<?php echo $id; ?>" data-confirmar="<?php esc_attr_e('Cancelar todas as parcelas que ainda estão previstas?', 'gestao-coletiva'); ?>">
                            <?php _e('Cancelar Parcelas Previstas', 'gestao-coletiva'); ?>
                        </button>
                    <?php endif; ?>
                    <?php if ($lancamento->parcelas > 1): ?>
                        <button type="button" class="button gc-ver-serie-recorrencia" data-id="<?php echo $id; ?>">
                            <?php _e('Ver Todas as Parcelas', 'gestao-coletiva'); ?>
                        </button>
                    <?php endif; ?>
                    <?php if ($lancamento->recorrencia !== 'unica'): ?>
                        <?php if ($lancamento->recorrencia_ativa && GC_Lancamento::eh_autor_ou_administra($lancamento)): ?>
                            <button type="button" class="button button-secondary gc-cancelar-recorrencia" data-id="<?php echo $id; ?>">
                                <?php _e('Cancelar Recorrência', 'gestao-coletiva'); ?>
                            </button>
                        <?php endif; ?>
                        
                        <button type="button" class="button gc-ver-serie-recorrencia" data-id="<?php echo $id; ?>">
                            <?php _e('Ver Série Completa', 'gestao-coletiva'); ?>
                        </button>
                    <?php endif; ?>
                    
                    <?php if ($contador_contestacoes > 0): ?>
                        <button type="button" class="button gc-ver-contestacoes-lancamento" data-id="<?php echo $id; ?>">
                            <?php _e('Ver Contestações', 'gestao-coletiva'); ?> (<?php echo $contador_contestacoes; ?>)
                        </button>
                    <?php endif; ?>
                    
                    <?php 
                    // Estados que podem ser contestados (valores já efetivos mas questionáveis)
                    $estados_contestaveis = array('efetivado', 'confirmado', 'aceito', 'retificado_comunidade');
                    if (is_user_logged_in() && in_array($lancamento->estado, $estados_contestaveis)): 
                    ?>
                        <button type="button" class="button gc-abrir-contestacao" data-id="<?php echo $id; ?>">
                            <?php _e('Contestar', 'gestao-coletiva'); ?>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Contestações relacionadas -->
    <?php
    $contestacoes = GC_Contestacao::listar(array('lancamento_id' => $id));
    if (!empty($contestacoes)):
    ?>
    <div class="gc-contestacoes-relacionadas">
        <div class="gc-card">
            <h3><?php _e('Contestações', 'gestao-coletiva'); ?></h3>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('Tipo', 'gestao-coletiva'); ?></th>
                        <th><?php _e('Descrição', 'gestao-coletiva'); ?></th>
                        <th><?php _e('Estado', 'gestao-coletiva'); ?></th>
                        <th><?php _e('Data', 'gestao-coletiva'); ?></th>
                        <th><?php _e('Ações', 'gestao-coletiva'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($contestacoes as $contestacao): ?>
                    <tr>
                        <td><?php echo gc_obter_nome_tipo_contestacao($contestacao->tipo); ?></td>
                        <td><?php echo esc_html(wp_trim_words($contestacao->descricao, 15)); ?></td>
                        <td>
                            <span class="gc-badge gc-contestacao-<?php echo $contestacao->estado; ?>">
                                <?php echo esc_html(gc_estado_para_texto($contestacao->estado)); ?>
                            </span>
                        </td>
                        <td><?php echo date('d/m/Y H:i', strtotime($contestacao->data_criacao)); ?></td>
                        <td>
                            <button type="button" class="button button-small gc-ver-contestacao" data-id="<?php echo $contestacao->id; ?>">
                                <?php _e('Ver', 'gestao-coletiva'); ?>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>