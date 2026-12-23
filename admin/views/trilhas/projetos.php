<?php
if (!defined('ABSPATH')) {
    exit;
}

// Verificar se é action=editar
$action = isset($_GET['action']) ? sanitize_text_field($_GET['action']) : '';
$editar_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Obter projetos do usuário
$user_id = get_current_user_id();
$is_admin = current_user_can('manage_options');

// Super admins veem todos os projetos, outros veem apenas onde são membros
if ($is_admin) {
    $projetos = GC_Projeto::get_all();
} else {
    $projetos = GC_Projeto::get_user_projects($user_id);
}

// Obter projeto selecionado (padrão se não especificado)
if ($action === 'editar' && $editar_id > 0) {
    $projeto_selecionado_id = $editar_id;
} else {
    $projeto_selecionado_id = isset($_GET['projeto_id']) ? intval($_GET['projeto_id']) : get_option('gc_projeto_padrao_id', 1);
}
$projeto_selecionado = GC_Projeto::se_puder_ver(GC_Projeto::get_by_id($projeto_selecionado_id));

// Verificar permissões para o projeto selecionado
$pode_admin_projeto = $is_admin || GC_Projeto::user_can('admin', $projeto_selecionado_id);
$pode_criar_projeto = $is_admin || current_user_can('publish_posts');
?>

<div class="wrap">
    <h1 class="wp-heading-inline">
        <?php _e('Gestão de Projetos', 'gestao-coletiva'); ?>
        <span class="title-count">(<?php echo count($projetos); ?>)</span>
    </h1>
    
    <?php if ($pode_criar_projeto): ?>
    <a href="#" class="page-title-action" id="gc-novo-projeto">
        <?php _e('Adicionar Novo', 'gestao-coletiva'); ?>
    </a>
    <?php endif; ?>
    
    <hr class="wp-header-end">
    
    <!-- Seletor de Projeto -->
    <div class="gc-project-selector">
        <form method="get" style="margin: 20px 0;">
            <input type="hidden" name="page" value="gc-projetos">
            <label for="projeto_id"><strong><?php _e('Projeto Ativo:', 'gestao-coletiva'); ?></strong></label>
            <select name="projeto_id" id="projeto_id" onchange="this.form.submit()">
                <?php foreach ($projetos as $projeto): ?>
                    <option value="<?php echo $projeto->id; ?>" <?php selected($projeto_selecionado_id, $projeto->id); ?>>
                        <?php echo esc_html($projeto->nome); ?> 
                        (<?php echo ucfirst($projeto->status); ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
    
    <?php if ($projeto_selecionado): ?>
    <!-- Informações do Projeto Selecionado -->
    <div class="gc-project-info">
        <div class="card">
            <h2><?php echo esc_html($projeto_selecionado->nome); ?></h2>
            <p><strong><?php _e('Status:', 'gestao-coletiva'); ?></strong> 
                <span class="gc-status gc-status-<?php echo $projeto_selecionado->status; ?>">
                    <?php echo ucfirst($projeto_selecionado->status); ?>
                </span>
            </p>
            
            <?php if ($projeto_selecionado->descricao): ?>
            <p><strong><?php _e('Descrição:', 'gestao-coletiva'); ?></strong><br>
                <?php echo wp_kses_post(nl2br($projeto_selecionado->descricao)); ?>
            </p>
            <?php endif; ?>
            
            <?php if ($projeto_selecionado->objetivo_financeiro): ?>
            <p><strong><?php _e('Objetivo Financeiro:', 'gestao-coletiva'); ?></strong> 
                R$ <?php echo number_format($projeto_selecionado->objetivo_financeiro, 2, ',', '.'); ?>
            </p>
            <?php endif; ?>
            
            <p><strong><?php _e('Limite para doações anônimas:', 'gestao-coletiva'); ?></strong> 
                <?php echo esc_html(GC_Permissao::descricao_do_limite($projeto_selecionado->id)); ?>
            </p>
            
            <p><strong><?php _e('Criado em:', 'gestao-coletiva'); ?></strong> 
                <?php echo date_i18n(get_option('date_format'), strtotime($projeto_selecionado->data_criacao)); ?>
            </p>
            
            <?php if ($pode_admin_projeto): ?>
            <p>
                <a href="#" class="button gc-editar-projeto" data-projeto-id="<?php echo $projeto_selecionado->id; ?>">
                    <?php _e('Editar Projeto', 'gestao-coletiva'); ?>
                </a>
                <a href="#" class="button gc-config-projeto" data-projeto-id="<?php echo $projeto_selecionado->id; ?>">
                    <?php _e('Configurações', 'gestao-coletiva'); ?>
                </a>
                <a href="#" class="button gc-membros-projeto" data-projeto-id="<?php echo $projeto_selecionado->id; ?>">
                    <?php _e('Membros', 'gestao-coletiva'); ?>
                </a>
            </p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Resumo Financeiro do Projeto -->
    <div class="gc-project-summary">
        <h3><?php _e('Resumo Financeiro', 'gestao-coletiva'); ?></h3>
        
        <?php
        $resumo = GC_Projeto::get_financial_summary($projeto_selecionado_id);
        ?>
        
        <div class="gc-summary-cards">
            <div class="gc-card receitas">
                <h4><?php _e('Receitas', 'gestao-coletiva'); ?></h4>
                <span class="gc-value">R$ <?php echo number_format($resumo->total_receitas, 2, ',', '.'); ?></span>
            </div>
            
            <div class="gc-card despesas">
                <h4><?php _e('Despesas', 'gestao-coletiva'); ?></h4>
                <span class="gc-value">R$ <?php echo number_format($resumo->total_despesas, 2, ',', '.'); ?></span>
            </div>
            
            <div class="gc-card saldo">
                <h4><?php _e('Saldo Atual', 'gestao-coletiva'); ?></h4>
                <span class="gc-value <?php echo $resumo->saldo_atual >= 0 ? 'positive' : 'negative'; ?>">
                    <?php echo gc_valor_em_reais($resumo->saldo_atual); ?>
                </span>
            </div>
        </div>
        
        <?php if ($resumo->lancamentos_pendentes > 0 || $resumo->contestacoes_ativas > 0): ?>
        <div class="gc-alerts">
            <?php if ($resumo->lancamentos_pendentes > 0): ?>
            <div class="notice notice-warning inline">
                <p>
                    <strong><?php printf(_n('%d lançamento pendente', '%d lançamentos pendentes', $resumo->lancamentos_pendentes, 'gestao-coletiva'), $resumo->lancamentos_pendentes); ?></strong>
                </p>
            </div>
            <?php endif; ?>
            
            <?php if ($resumo->contestacoes_ativas > 0): ?>
            <div class="notice notice-error inline">
                <p>
                    <strong><?php printf(_n('%d contestação ativa', '%d contestações ativas', $resumo->contestacoes_ativas, 'gestao-coletiva'), $resumo->contestacoes_ativas); ?></strong>
                </p>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Links Rápidos -->
    <div class="gc-quick-links">
        <h3><?php _e('Ações Rápidas', 'gestao-coletiva'); ?></h3>
        <p>
            <a href="<?php echo admin_url('admin.php?page=gc-lancamentos&projeto_id=' . $projeto_selecionado_id); ?>" class="button">
                <?php _e('Ver Lançamentos', 'gestao-coletiva'); ?>
            </a>
            <a href="<?php echo admin_url('admin.php?page=gc-contestacoes&projeto_id=' . $projeto_selecionado_id); ?>" class="button">
                <?php _e('Ver Contestações', 'gestao-coletiva'); ?>
            </a>
            <a href="<?php echo admin_url('admin.php?page=gc-relatorios&projeto_id=' . $projeto_selecionado_id); ?>" class="button">
                <?php _e('Relatórios', 'gestao-coletiva'); ?>
            </a>
        </p>
    </div>
    
    <?php else: ?>
    <div class="notice notice-error">
        <p><?php _e('Projeto não encontrado ou você não tem permissão para visualizá-lo.', 'gestao-coletiva'); ?></p>
    </div>
    <?php endif; ?>
    
</div>

<!-- Modal para Novo/Editar Projeto -->
<div id="gc-modal-projeto" class="gc-modal" style="display: none;">
    <div class="gc-modal-content">
        <div class="gc-modal-header">
            <h2 id="gc-modal-titulo"><?php _e('Novo Projeto', 'gestao-coletiva'); ?></h2>
            <span class="gc-modal-close">&times;</span>
        </div>
        <div class="gc-modal-body">
            <form id="gc-form-projeto">
                <input type="hidden" id="projeto-id" name="projeto_id" value="">
                
                <p>
                    <label for="projeto-nome"><strong><?php _e('Nome do Projeto *', 'gestao-coletiva'); ?></strong></label>
                    <input type="text" id="projeto-nome" name="nome" class="regular-text" required>
                </p>
                
                <p>
                    <label for="projeto-slug"><strong><?php _e('Slug', 'gestao-coletiva'); ?></strong></label>
                    <input type="text" id="projeto-slug" name="slug" class="regular-text">
                    <span class="description"><?php _e('URL amigável (auto-gerada se vazia)', 'gestao-coletiva'); ?></span>
                </p>
                
                <p>
                    <label for="projeto-descricao"><strong><?php _e('Descrição', 'gestao-coletiva'); ?></strong></label>
                    <textarea id="projeto-descricao" name="descricao" class="large-text" rows="4"></textarea>
                </p>
                
                <p>
                    <label for="projeto-objetivo"><strong><?php _e('Objetivo Financeiro', 'gestao-coletiva'); ?></strong></label>
                    <input type="number" id="projeto-objetivo" name="objetivo_financeiro" step="0.01" min="0" class="regular-text">
                    <span class="description"><?php _e('Meta de arrecadação (opcional)', 'gestao-coletiva'); ?></span>
                </p>
                
                <p>
                    <label for="projeto-status"><strong><?php _e('Status', 'gestao-coletiva'); ?></strong></label>
                    <select id="projeto-status" name="status">
                        <option value="rascunho"><?php _e('Rascunho', 'gestao-coletiva'); ?></option>
                        <option value="ativo"><?php _e('Ativo', 'gestao-coletiva'); ?></option>
                        <option value="pausado"><?php _e('Pausado', 'gestao-coletiva'); ?></option>
                        <option value="finalizado"><?php _e('Finalizado', 'gestao-coletiva'); ?></option>
                        <option value="arquivado"><?php _e('Arquivado', 'gestao-coletiva'); ?></option>
                    </select>
                </p>
                
                <p>
                    <label for="projeto-visibilidade"><strong><?php _e('Visibilidade', 'gestao-coletiva'); ?></strong></label>
                    <select id="projeto-visibilidade" name="visibilidade">
                        <option value="publico"><?php _e('Público', 'gestao-coletiva'); ?></option>
                        <option value="listado"><?php _e('Listado', 'gestao-coletiva'); ?></option>
                        <option value="privado"><?php _e('Privado', 'gestao-coletiva'); ?></option>
                    </select>
                    <span class="description"><?php _e('Público = visível para todos, Listado = apenas em listas, Privado = apenas membros', 'gestao-coletiva'); ?></span>
                </p>
                
                <!-- Configurações Específicas do Projeto -->
                <div id="gc-projeto-configuracoes" style="border-top: 1px solid #ddd; margin-top: 20px; padding-top: 20px;">
                    <h3><?php _e('⚙️ Configurações Específicas', 'gestao-coletiva'); ?></h3>
                    
                    <p>
                        <label for="projeto-chave-pix"><strong><?php _e('PIX Específico do Projeto', 'gestao-coletiva'); ?></strong></label>
                        <input type="text" id="projeto-chave-pix" name="chave_pix_projeto" class="regular-text" placeholder="<?php _e('Deixe vazio para herdar do coletivo', 'gestao-coletiva'); ?>">
                        <span class="description"><?php _e('PIX específico para doações apenas a este projeto', 'gestao-coletiva'); ?></span>
                    </p>
                    
                    <p>
                        <label for="projeto-limite-sem-cadastro"><strong><?php _e('Limite para doações anônimas (R$)', 'gestao-coletiva'); ?></strong></label>
                        <?php $limite_unico = GC_Permissao::limite_unico(); ?>
                        <input type="number" id="projeto-limite-sem-cadastro" step="0.01" min="0" class="regular-text" <?php disabled($limite_unico); ?> placeholder="<?php echo esc_attr(number_format(GC_Permissao::limite_geral(), 2, ',', '.')); ?>">
                        <span class="description"><?php echo esc_html(GC_Permissao::ajuda_do_limite()); ?></span>
                    </p>
                    
                    <p>
                        <label for="projeto-limite-doacao"><strong><?php _e('Limite por Doação (R$)', 'gestao-coletiva'); ?></strong></label>
                        <input type="number" id="projeto-limite-doacao" name="limite_doacao_maxima_projeto" step="0.01" min="0" class="small-text" placeholder="<?php _e('Sem limite', 'gestao-coletiva'); ?>">
                        <span class="description"><?php _e('Valor máximo por doação a este projeto', 'gestao-coletiva'); ?></span>
                    </p>
                    
                    <p>
                        <label for="projeto-mensagem-agradecimento"><strong><?php _e('Mensagem de Agradecimento', 'gestao-coletiva'); ?></strong></label>
                        <textarea id="projeto-mensagem-agradecimento" name="mensagem_agradecimento_projeto" class="large-text" rows="3" placeholder="<?php _e('Mensagem personalizada para doadores', 'gestao-coletiva'); ?>"></textarea>
                        <span class="description"><?php _e('Mensagem específica exibida aos doadores deste projeto', 'gestao-coletiva'); ?></span>
                    </p>
                    
                    <p>
                        <label>
                            <input type="checkbox" id="projeto-relatorio-publico" name="exibir_relatorio_publico" value="1" checked>
                            <strong><?php _e('Exibir Relatório Público', 'gestao-coletiva'); ?></strong>
                        </label>
                        <span class="description"><?php _e('Mostrar resumo financeiro na página pública do projeto', 'gestao-coletiva'); ?></span>
                    </p>
                    
                    <p>
                        <label>
                            <input type="checkbox" id="projeto-doacoes-anonimas" name="permitir_doacao_anonima_projeto" value="1" checked>
                            <strong><?php _e('Permitir Doações Anônimas', 'gestao-coletiva'); ?></strong>
                        </label>
                        <span class="description"><?php _e('Permitir que doadores não sejam identificados publicamente', 'gestao-coletiva'); ?></span>
                    </p>
                </div>
                
                <p class="submit">
                    <button type="submit" class="button-primary">
                        <span id="btn-salvar-texto"><?php _e('Criar Projeto', 'gestao-coletiva'); ?></span>
                    </button>
                    <button type="button" class="button gc-modal-cancel">
                        <?php _e('Cancelar', 'gestao-coletiva'); ?>
                    </button>
                </p>
            </form>
        </div>
    </div>
</div>

<style>
.gc-project-selector {
    background: #f1f1f1;
    padding: 15px;
    border-radius: 4px;
    margin-bottom: 20px;
}

.gc-project-info .card {
    padding: 20px;
}

.gc-status {
    padding: 3px 8px;
    border-radius: 3px;
    font-size: 12px;
    font-weight: bold;
}

.gc-status-ativo { background: #46b450; color: white; }
.gc-status-rascunho { background: #ffb900; color: black; }
.gc-status-pausado { background: #f56e28; color: white; }
.gc-status-finalizado { background: #826eb4; color: white; }
.gc-status-arquivado { background: #82878c; color: white; }

.gc-summary-cards {
    display: flex;
    gap: 20px;
    margin-bottom: 20px;
}

.gc-card {
    flex: 1;
    background: white;
    padding: 20px;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    text-align: center;
}

.gc-card h4 {
    margin: 0 0 10px 0;
    color: #646970;
}

.gc-card .gc-value {
    display: block;
    font-size: 24px;
    font-weight: bold;
}

.gc-card.receitas .gc-value { color: #46b450; }
.gc-card.despesas .gc-value { color: #f56e28; }
.gc-card.saldo .gc-value.positive { color: #46b450; }
.gc-card.saldo .gc-value.negative { color: #dc3232; }

.gc-quick-links {
    margin-top: 30px;
}

/* Modal styles */
.gc-modal {
    overflow-y: auto;
    position: fixed;
    z-index: 100000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.gc-modal-content {
    background-color: #fefefe;
    margin: 5% auto;
    width: 80%;
    max-width: 600px;
    border-radius: 4px;
}

.gc-modal-header {
    padding: 20px;
    background: #f1f1f1;
    border-bottom: 1px solid #ddd;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.gc-modal-header h2 {
    margin: 0;
}

.gc-modal-close {
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
}

.gc-modal-close:hover {
    color: #dc3232;
}

.gc-modal-body {
    padding: 20px;
}
</style>

<script>
jQuery(document).ready(function($) {
    // Auto-abrir modal de edição se action=editar
    <?php if ($action === 'editar' && $editar_id > 0 && $pode_admin_projeto): ?>
    setTimeout(function() {
        $('.gc-editar-projeto[data-projeto-id="<?php echo $editar_id; ?>"]').click();
    }, 100);
    <?php endif; ?>
    
    // Abrir modal para novo projeto
    $('#gc-novo-projeto').on('click', function(e) {
        e.preventDefault();
        $('#gc-modal-titulo').text('<?php _e("Novo Projeto", "gestao-coletiva"); ?>');
        $('#btn-salvar-texto').text('<?php _e("Criar Projeto", "gestao-coletiva"); ?>');
        $('#gc-form-projeto')[0].reset();
        $('#projeto-id').val('');
        $('#gc-modal-projeto').show();
    });
    
    <?php if ($action === 'criar' && $pode_criar_projeto): ?>
    $('#gc-novo-projeto').trigger('click');
    <?php endif; ?>
    
    // Fechar modal
    $('.gc-modal-close, .gc-modal-cancel').on('click', function() {
        $('#gc-modal-projeto').hide();
    });
    
    // Fechar modal clicando fora
    $(window).on('click', function(e) {
        if (e.target.id === 'gc-modal-projeto') {
            $('#gc-modal-projeto').hide();
        }
    });
    
    // Auto-gerar slug
    $('#projeto-nome').on('input', function() {
        var nome = $(this).val();
        var slug = nome.toLowerCase()
                      .replace(/[àáâãäåª]/g, 'a')
                      .replace(/[èéêë]/g, 'e')
                      .replace(/[ìíîï]/g, 'i')
                      .replace(/[òóôõö]/g, 'o')
                      .replace(/[ùúûü]/g, 'u')
                      .replace(/[ç]/g, 'c')
                      .replace(/[^a-z0-9]/g, '-')
                      .replace(/-+/g, '-')
                      .replace(/^-|-$/g, '');
        $('#projeto-slug').val(slug);
    });
    
    // Submissão do formulário via AJAX
    $('#gc-form-projeto').on('submit', function(e) {
        e.preventDefault();
        
        var $form = $(this);
        var $submitBtn = $form.find('button[type="submit"]');
        var $submitText = $('#btn-salvar-texto');
        var originalText = $submitText.text();
        var projetoId = $('#projeto-id').val();
        
        // Desabilitar botão e mostrar loading
        $submitBtn.prop('disabled', true);
        $submitText.text('<?php _e("Salvando...", "gestao-coletiva"); ?>');
        
        var formData = {
            action: projetoId ? 'gc_editar_projeto' : 'gc_criar_projeto',
            nonce: '<?php echo wp_create_nonce('gc_nonce'); ?>',
            nome: $('#projeto-nome').val(),
            slug: $('#projeto-slug').val() || '',
            descricao: $('#projeto-descricao').val() || '',
            objetivo_financeiro: $('#projeto-objetivo').val() || '',
            status: $('#projeto-status').val(),
            visibilidade: $('#projeto-visibilidade').val()
        };
        
        if (projetoId) {
            formData.projeto_id = projetoId;
        }
        
        // Depois do projeto, as configurações específicas dele
        $.post(ajaxurl, formData).then(function(response) {
            var id = projetoId || (response.success && response.data ? response.data.projeto_id : '');
            if (!response.success || !id) {
                return response;
            }
            $('#projeto-id').val(id);
            var config = {
                action: 'gc_salvar_configuracoes_projeto',
                nonce: formData.nonce,
                projeto_id: id,
                chave_pix_projeto: $('#projeto-chave-pix').val(),
                limite_doacao_maxima_projeto: $('#projeto-limite-doacao').val(),
                mensagem_agradecimento_projeto: $('#projeto-mensagem-agradecimento').val(),
                exibir_relatorio_publico: $('#projeto-relatorio-publico').is(':checked') ? 1 : 0,
                permitir_doacao_anonima_projeto: $('#projeto-doacoes-anonimas').is(':checked') ? 1 : 0
            };
            // Com limite único o campo fica desabilitado e o valor do projeto não muda
            var $limite = $('#projeto-limite-sem-cadastro');
            if (!$limite.is(':disabled')) {
                config.limite_sem_cadastro_projeto = $limite.val();
            }
            return $.post(ajaxurl, config);
        }).then(function(response) {
                if (response.success) {
                    // Mostrar mensagem de sucesso
                    alert('<?php _e("Projeto salvo com sucesso!", "gestao-coletiva"); ?>');
                    
                    // Fechar modal
                    $('#gc-modal-projeto').hide();
                    
                    // Recarregar página para mostrar o novo projeto
                    window.location.reload();
                } else {
                    alert('<?php _e("Erro:", "gestao-coletiva"); ?> ' + (response.data || '<?php _e("Erro desconhecido", "gestao-coletiva"); ?>'));
                }
        }, function() {
                alert('<?php _e("Erro na comunicação com o servidor. Tente novamente.", "gestao-coletiva"); ?>');
        }).always(function() {
                // Reabilitar botão
                $submitBtn.prop('disabled', false);
                $submitText.text(originalText);
        });
    });
    
    // Carregar dados do projeto para edição
    $('.gc-editar-projeto, .gc-config-projeto').on('click', function(e) {
        e.preventDefault();
        var soConfiguracoes = $(this).hasClass('gc-config-projeto');
        var projetoId = $(this).data('projeto-id');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'gc_obter_projeto',
                nonce: '<?php echo wp_create_nonce('gc_nonce'); ?>',
                projeto_id: projetoId
            },
            success: function(response) {
                if (response.success && response.data && response.data.projeto) {
                    var projeto = response.data.projeto;
                    
                    $('#projeto-id').val(projeto.id);
                    $('#projeto-nome').val(projeto.nome);
                    $('#projeto-slug').val(projeto.slug);
                    $('#projeto-descricao').val(projeto.descricao || '');
                    $('#projeto-objetivo').val(projeto.objetivo_financeiro || '');
                    $('#projeto-status').val(projeto.status);
                    $('#projeto-visibilidade').val(projeto.visibilidade);
                    
                    $('#gc-modal-titulo').text('<?php _e("Editar Projeto", "gestao-coletiva"); ?>');
                    $('#btn-salvar-texto').text('<?php _e("Salvar Alterações", "gestao-coletiva"); ?>');
                    
                    var config = response.data.configuracoes || {};
                    $('#projeto-limite-sem-cadastro').val($('#projeto-limite-sem-cadastro').is(':disabled') ? '' : config.limite_sem_cadastro_projeto || '');
                    $('#projeto-chave-pix').val(config.chave_pix_projeto || '');
                    $('#projeto-limite-doacao').val(parseFloat(config.limite_doacao_maxima_projeto) || '');
                    $('#projeto-mensagem-agradecimento').val(config.mensagem_agradecimento_projeto || '');
                    $('#projeto-relatorio-publico').prop('checked', !!config.exibir_relatorio_publico);
                    $('#projeto-doacoes-anonimas').prop('checked', !!config.permitir_doacao_anonima_projeto);
                    
                    $('#gc-modal-projeto').show();
                    if (soConfiguracoes) {
                        document.getElementById('gc-projeto-configuracoes').scrollIntoView();
                        $('#projeto-limite-sem-cadastro').trigger('focus');
                    }
                } else {
                    alert('<?php _e("Erro ao carregar dados do projeto", "gestao-coletiva"); ?>: ' + (response.data || 'Dados não encontrados'));
                }
            },
            error: function() {
                alert('<?php _e("Erro na comunicação com o servidor", "gestao-coletiva"); ?>');
            }
        });
    });
});
</script>