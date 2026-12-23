<?php
if (!defined('ABSPATH')) {
    exit;
}

// Obter projetos com base nos atributos do shortcode ou variáveis da página
$filtros = [
    'visibilidade' => 'publico'
];

if (!empty($atts['status'])) {
    $filtros['status'] = $atts['status'];
}

$projetos = GC_Projeto::get_all($filtros);

// Se estamos numa página URL, não limitar
$limit = isset($atts['mostrar']) ? intval($atts['mostrar']) : 0;
if ($limit > 0) {
    $projetos = array_slice($projetos, 0, $limit);
}

$tipo_exibicao = isset($atts['tipo']) ? $atts['tipo'] : 'cards';

// Calcular estatísticas gerais
$total_projetos = count($projetos);
$projetos_ativos = count(array_filter($projetos, function($p) { return $p->status === 'ativo'; }));
$total_arrecadado = 0;
foreach ($projetos as $projeto) {
    $resumo = GC_Projeto::get_financial_summary($projeto->id);
    $total_arrecadado += $resumo->total_receitas;
}
?>

<div class="gc-projetos-lista gc-tipo-<?php echo esc_attr($tipo_exibicao); ?>">
    
    <?php if (empty($projetos)): ?>
        <div class="gc-projetos-vazio">
            <p><?php _e('Nenhum projeto encontrado.', 'gestao-coletiva'); ?></p>
        </div>
    <?php else: ?>
        
        <!-- Painel de Estatísticas -->
        <div class="gc-painel-stats">
            <div class="gc-stats-hero">
                <h1 class="gc-painel-title"><?php _e('Projetos de Gestão Coletiva', 'gestao-coletiva'); ?></h1>
                <p class="gc-painel-subtitle">
                    <?php _e('Transparência total na gestão de recursos. Acompanhe, contribua e fiscalize.', 'gestao-coletiva'); ?>
                </p>
            </div>
            
            <div class="gc-stats-grid">
                <div class="gc-stat-card">
                    <div class="gc-stat-number"><?php echo $total_projetos; ?></div>
                    <div class="gc-stat-label"><?php _e('Projetos Total', 'gestao-coletiva'); ?></div>
                </div>
                
                <div class="gc-stat-card">
                    <div class="gc-stat-number"><?php echo $projetos_ativos; ?></div>
                    <div class="gc-stat-label"><?php _e('Projetos Ativos', 'gestao-coletiva'); ?></div>
                </div>
                
                <div class="gc-stat-card">
                    <div class="gc-stat-number">R$ <?php echo number_format($total_arrecadado, 0, ',', '.'); ?></div>
                    <div class="gc-stat-label"><?php _e('Total Arrecadado', 'gestao-coletiva'); ?></div>
                </div>
            </div>
        </div>
        
        <!-- Filtros e Busca -->
        <div class="gc-projetos-filtros">
            <div class="gc-filtros-section">
                <div class="gc-search-box">
                    <input type="text" id="gc-search-projetos" placeholder="<?php _e('Buscar projetos...', 'gestao-coletiva'); ?>">
                    <button type="button" id="gc-search-btn">🔍</button>
                    <button type="button" id="gc-clear-search" style="display: none;" title="<?php _e('Limpar busca', 'gestao-coletiva'); ?>">✕</button>
                </div>
                
                <div class="gc-filter-buttons">
                    <button class="gc-filter-btn active" data-filter="todos"><?php _e('Todos', 'gestao-coletiva'); ?></button>
                    <button class="gc-filter-btn" data-filter="ativo"><?php _e('Ativos', 'gestao-coletiva'); ?></button>
                    <button class="gc-filter-btn" data-filter="finalizado"><?php _e('Finalizados', 'gestao-coletiva'); ?></button>
                </div>
                
                <div class="gc-sort-options">
                    <select id="gc-sort-projetos">
                        <option value="nome"><?php _e('Ordenar por Nome', 'gestao-coletiva'); ?></option>
                        <option value="data" selected><?php _e('Mais Recentes', 'gestao-coletiva'); ?></option>
                        <option value="arrecadacao"><?php _e('Maior Arrecadação', 'gestao-coletiva'); ?></option>
                        <option value="progresso"><?php _e('Maior Progresso', 'gestao-coletiva'); ?></option>
                    </select>
                </div>
            </div>
        </div>
        
        <div class="gc-projetos-header">
            <h2><?php _e('Explore os Projetos', 'gestao-coletiva'); ?></h2>
            <div class="gc-resultados-info">
                <span id="gc-total-resultados"><?php echo count($projetos); ?></span> 
                <?php _e('projetos encontrados', 'gestao-coletiva'); ?>
            </div>
        </div>
        
        <div class="gc-projetos-grid">
            <?php foreach ($projetos as $projeto): ?>
                <?php
                $resumo = GC_Projeto::get_financial_summary($projeto->id);
                $progresso = 0;
                if ($projeto->objetivo_financeiro && $projeto->objetivo_financeiro > 0) {
                    $progresso = ($resumo->total_receitas / $projeto->objetivo_financeiro) * 100;
                }
                ?>
                
                <div class="gc-projeto-card" data-projeto-id="<?php echo $projeto->id; ?>">
                    <div class="gc-card-header">
                        <h3 class="gc-projeto-nome">
                            <a href="#" class="gc-ver-projeto" data-projeto-slug="<?php echo esc_attr($projeto->slug); ?>">
                                <?php echo esc_html($projeto->nome); ?>
                            </a>
                        </h3>
                        <span class="gc-projeto-status gc-status-<?php echo $projeto->status; ?>">
                            <?php echo ucfirst($projeto->status); ?>
                        </span>
                    </div>
                    
                    <?php if ($projeto->descricao): ?>
                    <div class="gc-card-descricao">
                        <p><?php echo wp_trim_words(esc_html($projeto->descricao), 25, '...'); ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <div class="gc-card-financeiro">
                        <div class="gc-resumo-valores">
                            <div class="gc-valor-item">
                                <span class="gc-label"><?php _e('Arrecadado', 'gestao-coletiva'); ?></span>
                                <span class="gc-valor gc-receitas">
                                    R$ <?php echo number_format($resumo->total_receitas, 2, ',', '.'); ?>
                                </span>
                            </div>
                            
                            <?php if ($projeto->objetivo_financeiro): ?>
                            <div class="gc-valor-item">
                                <span class="gc-label"><?php _e('Meta', 'gestao-coletiva'); ?></span>
                                <span class="gc-valor gc-meta">
                                    R$ <?php echo number_format($projeto->objetivo_financeiro, 2, ',', '.'); ?>
                                </span>
                            </div>
                            
                            <div class="gc-progresso">
                                <div class="gc-progresso-barra">
                                    <div class="gc-progresso-fill" style="width: <?php echo min(100, $progresso); ?>%"></div>
                                </div>
                                <span class="gc-progresso-texto">
                                    <?php echo number_format($progresso, 1); ?>% <?php _e('atingido', 'gestao-coletiva'); ?>
                                </span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="gc-card-footer">
                        <div class="gc-projeto-info">
                            <span class="gc-data-criacao">
                                <?php printf(__('Criado em %s', 'gestao-coletiva'), date_i18n('M/Y', strtotime($projeto->data_criacao))); ?>
                            </span>
                        </div>
                        
                        <div class="gc-projeto-acoes">
                            <a href="#" class="gc-btn gc-btn-primary gc-ver-projeto" data-projeto-slug="<?php echo esc_attr($projeto->slug); ?>">
                                <?php _e('Ver Projeto', 'gestao-coletiva'); ?>
                            </a>
                            
                            <?php if (GC_Projeto::user_can('create', $projeto->id)): ?>
                            <a href="<?php echo esc_url(home_url('/projeto/' . $projeto->slug . '/doar/')); ?>" class="gc-btn gc-btn-secondary" data-projeto-id="<?php echo $projeto->id; ?>">
                                <?php _e('Contribuir', 'gestao-coletiva'); ?>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
            <?php endforeach; ?>
        </div>
        
    <?php endif; ?>
    
</div>

<!-- Modal para visualizar projeto -->
<div id="gc-modal-ver-projeto" class="gc-modal" style="display: none;">
    <div class="gc-modal-content">
        <div class="gc-modal-header">
            <h2 id="gc-modal-projeto-titulo"></h2>
            <span class="gc-modal-close">&times;</span>
        </div>
        <div class="gc-modal-body" id="gc-modal-projeto-conteudo">
            <!-- Conteúdo carregado via AJAX -->
        </div>
    </div>
</div>

<style>
.gc-projetos-lista {
    margin: 20px 0;
}

/* Painel de Estatísticas */
.gc-painel-stats {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 60px 40px;
    border-radius: 16px;
    margin-bottom: 40px;
    text-align: center;
}

.gc-stats-hero {
    margin-bottom: 40px;
}

.gc-painel-title {
    font-size: 3em;
    font-weight: 300;
    margin: 0 0 20px 0;
    text-shadow: 0 2px 4px rgba(0,0,0,0.3);
}

.gc-painel-subtitle {
    font-size: 1.3em;
    opacity: 0.9;
    max-width: 600px;
    margin: 0 auto;
    line-height: 1.6;
}

.gc-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 30px;
    max-width: 800px;
    margin: 0 auto;
}

.gc-stat-card {
    background: rgba(255, 255, 255, 0.1);
    padding: 30px 20px;
    border-radius: 12px;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.gc-stat-number {
    font-size: 3em;
    font-weight: bold;
    margin-bottom: 10px;
    text-shadow: 0 2px 4px rgba(0,0,0,0.3);
}

.gc-stat-label {
    font-size: 1.1em;
    opacity: 0.9;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Filtros e Busca */
.gc-projetos-filtros {
    background: #f8f9fa;
    padding: 30px;
    border-radius: 12px;
    margin-bottom: 30px;
}

.gc-filtros-section {
    display: grid;
    grid-template-columns: 1fr auto auto;
    gap: 20px;
    align-items: center;
    max-width: 1000px;
    margin: 0 auto;
}

.gc-search-box {
    display: flex;
    background: white;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.gc-search-box input {
    flex: 1;
    padding: 15px 20px;
    border: none;
    font-size: 1em;
    outline: none;
}

.gc-search-box button {
    padding: 15px 20px;
    background: #0073aa;
    color: white;
    border: none;
    cursor: pointer;
    font-size: 1.2em;
    transition: background 0.2s;
}

.gc-search-box button:hover {
    background: #005a87;
}

.gc-search-box #gc-clear-search {
    background: #dc3232;
    padding: 15px 15px;
    font-size: 1em;
}

.gc-search-box #gc-clear-search:hover {
    background: #a00;
}

.gc-filter-buttons {
    display: flex;
    gap: 10px;
}

.gc-filter-btn {
    padding: 10px 20px;
    border: 2px solid #ddd;
    background: white;
    border-radius: 25px;
    cursor: pointer;
    transition: all 0.2s;
    font-weight: 500;
}

.gc-filter-btn.active,
.gc-filter-btn:hover {
    background: #0073aa;
    color: white;
    border-color: #0073aa;
}

.gc-sort-options select {
    padding: 10px 15px;
    border: 2px solid #ddd;
    border-radius: 8px;
    background: white;
    font-size: 1em;
    min-width: 200px;
}

.gc-projetos-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.gc-projetos-header h2 {
    margin: 0;
    color: #333;
    font-size: 2em;
}

.gc-resultados-info {
    color: #666;
    font-size: 1.1em;
}

#gc-total-resultados {
    font-weight: bold;
    color: #0073aa;
}

.gc-projetos-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 20px;
    margin-bottom: 20px;
}

.gc-projeto-card {
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: transform 0.2s, box-shadow 0.2s;
}

.gc-projeto-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.gc-card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 15px;
}

.gc-projeto-nome {
    margin: 0;
    font-size: 1.2em;
    flex: 1;
}

.gc-projeto-nome a {
    text-decoration: none;
    color: #333;
}

.gc-projeto-nome a:hover {
    color: #0073aa;
}

.gc-projeto-status {
    padding: 4px 8px;
    border-radius: 4px;
    font-size: 0.8em;
    font-weight: bold;
    text-transform: uppercase;
    margin-left: 10px;
}

.gc-status-ativo { background: #46b450; color: white; }
.gc-status-rascunho { background: #ffb900; color: black; }
.gc-status-pausado { background: #f56e28; color: white; }
.gc-status-finalizado { background: #826eb4; color: white; }

.gc-card-descricao {
    margin-bottom: 20px;
    color: #666;
    line-height: 1.5;
}

.gc-card-financeiro {
    background: #f9f9f9;
    padding: 15px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.gc-resumo-valores {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.gc-valor-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.gc-label {
    font-size: 0.9em;
    color: #666;
}

.gc-valor {
    font-weight: bold;
    font-size: 1.1em;
}

.gc-valor.gc-receitas { color: #46b450; }
.gc-valor.gc-meta { color: #0073aa; }

.gc-progresso {
    margin-top: 10px;
}

.gc-progresso-barra {
    width: 100%;
    height: 8px;
    background: #ddd;
    border-radius: 4px;
    overflow: hidden;
    margin-bottom: 5px;
}

.gc-progresso-fill {
    height: 100%;
    background: linear-gradient(90deg, #46b450, #68b759);
    transition: width 0.3s ease;
}

.gc-progresso-texto {
    font-size: 0.9em;
    color: #666;
}

.gc-card-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.gc-data-criacao {
    font-size: 0.9em;
    color: #666;
}

.gc-projeto-acoes {
    display: flex;
    gap: 10px;
}

.gc-btn {
    padding: 8px 16px;
    border: none;
    border-radius: 4px;
    text-decoration: none;
    font-size: 0.9em;
    cursor: pointer;
    transition: all 0.2s;
    display: inline-block;
}

.gc-btn-primary {
    background: #0073aa;
    color: white;
}

.gc-btn-primary:hover {
    background: #005a87;
    color: white;
}

.gc-btn-secondary {
    background: #f1f1f1;
    color: #333;
    border: 1px solid #ccc;
}

.gc-btn-secondary:hover {
    background: #e6e6e6;
    color: #333;
}

/* Layout em lista */
.gc-tipo-lista .gc-projetos-grid {
    grid-template-columns: 1fr;
}

.gc-tipo-lista .gc-projeto-card {
    display: flex;
    align-items: center;
    gap: 20px;
}

.gc-tipo-lista .gc-card-header {
    flex: 1;
    margin-bottom: 0;
}

.gc-tipo-lista .gc-card-financeiro {
    background: transparent;
    padding: 0;
    margin-bottom: 0;
}

/* Modal styles */
.gc-modal {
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
    width: 90%;
    max-width: 800px;
    border-radius: 8px;
    max-height: 80vh;
    overflow-y: auto;
}

.gc-modal-header {
    padding: 20px;
    background: #f1f1f1;
    border-bottom: 1px solid #ddd;
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: sticky;
    top: 0;
}

.gc-modal-close {
    font-size: 28px;
    font-weight: bold;
    cursor: pointer;
    color: #666;
}

.gc-modal-close:hover {
    color: #dc3232;
}

.gc-modal-body {
    padding: 20px;
}

/* Mensagem de nenhum resultado */
.gc-projetos-vazio,
.gc-projetos-sem-resultado {
    text-align: center;
    padding: 40px 20px;
    color: #666;
    font-size: 1.1em;
    background: #f9f9f9;
    border-radius: 8px;
    margin: 20px 0;
}

.gc-projetos-sem-resultado {
    display: none;
}

/* Responsive */
@media (max-width: 768px) {
    .gc-painel-stats {
        padding: 40px 20px;
        margin-bottom: 30px;
    }
    
    .gc-painel-title {
        font-size: 2.2em;
    }
    
    .gc-painel-subtitle {
        font-size: 1.1em;
    }
    
    .gc-stats-grid {
        grid-template-columns: 1fr;
        gap: 20px;
    }
    
    .gc-filtros-section {
        grid-template-columns: 1fr;
        gap: 15px;
    }
    
    .gc-filter-buttons {
        justify-content: center;
        flex-wrap: wrap;
    }
    
    .gc-sort-options select {
        width: 100%;
        min-width: unset;
    }
    
    .gc-projetos-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
        text-align: left;
    }
    
    .gc-projetos-grid {
        grid-template-columns: 1fr;
    }
    
    .gc-card-footer {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .gc-projeto-acoes {
        width: 100%;
        justify-content: flex-start;
    }
    
    .gc-modal-content {
        margin: 10% 5%;
        width: 90%;
        max-height: 85vh;
    }
}

@media (max-width: 480px) {
    .gc-painel-title {
        font-size: 1.8em;
    }
    
    .gc-painel-subtitle {
        font-size: 1em;
    }
    
    .gc-projetos-filtros {
        padding: 20px 15px;
    }
    
    .gc-filter-btn {
        padding: 8px 16px;
        font-size: 0.9em;
    }
    
    .gc-projeto-card {
        padding: 15px;
    }
    
    .gc-stat-number {
        font-size: 2.2em;
    }
    
    .gc-stat-card {
        padding: 20px 15px;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    // Array com todos os projetos para filtros
    var todosProjetos = $('.gc-projeto-card').toArray();
    
    // Função debounce para otimizar busca
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    // Busca de projetos em tempo real
    $('#gc-search-projetos').on('input', debounce(function() {
        filterProjects();
    }, 300));
    
    // Busca por botão
    $('#gc-search-btn').on('click', function() {
        filterProjects();
    });
    
    // Busca por Enter
    $('#gc-search-projetos').on('keypress', function(e) {
        if (e.which === 13) {
            filterProjects();
        }
    });
    
    // Limpar busca
    $('#gc-clear-search').on('click', function() {
        $('#gc-search-projetos').val('');
        $('#gc-clear-search').hide();
        filterProjects();
    });
    
    // Mostrar/ocultar botão de limpar busca
    $('#gc-search-projetos').on('input', function() {
        if ($(this).val().length > 0) {
            $('#gc-clear-search').show();
        } else {
            $('#gc-clear-search').hide();
        }
    });
    
    // Filtros por status
    $('.gc-filter-btn').on('click', function() {
        $('.gc-filter-btn').removeClass('active');
        $(this).addClass('active');
        filterProjects();
    });
    
    // Ordenação
    $('#gc-sort-projetos').on('change', function() {
        sortProjects($(this).val());
    });
    
    // Função para filtrar projetos
    function filterProjects() {
        var searchTerm = $('#gc-search-projetos').val().toLowerCase();
        var activeFilter = $('.gc-filter-btn.active').data('filter');
        var visibleCount = 0;
        
        $(todosProjetos).each(function() {
            var $projeto = $(this);
            var projectName = $projeto.find('.gc-projeto-nome a').text().toLowerCase();
            var projectDescription = $projeto.find('.gc-card-descricao p').text().toLowerCase();
            var projectStatus = $projeto.find('.gc-projeto-status').text().toLowerCase();
            
            var matchesSearch = searchTerm === '' || 
                              projectName.includes(searchTerm) || 
                              projectDescription.includes(searchTerm);
            
            var matchesFilter = activeFilter === 'todos' || 
                              projectStatus.includes(activeFilter);
            
            if (matchesSearch && matchesFilter) {
                $projeto.show();
                visibleCount++;
            } else {
                $projeto.hide();
            }
        });
        
        $('#gc-total-resultados').text(visibleCount);
        
        // Mostrar/ocultar mensagem de nenhum resultado
        if (visibleCount === 0) {
            if ($('.gc-projetos-sem-resultado').length === 0) {
                $('.gc-projetos-grid').after('<div class="gc-projetos-sem-resultado"><p><?php _e("Nenhum projeto encontrado com os filtros aplicados.", "gestao-coletiva"); ?></p></div>');
            }
            $('.gc-projetos-sem-resultado').show();
        } else {
            $('.gc-projetos-sem-resultado').hide();
        }
    }
    
    // Função para ordenar projetos
    function sortProjects(sortBy) {
        var $grid = $('.gc-projetos-grid');
        var $projetos = $('.gc-projeto-card').detach();
        
        $projetos.sort(function(a, b) {
            var aVal, bVal;
            
            switch(sortBy) {
                case 'nome':
                    aVal = $(a).find('.gc-projeto-nome a').text();
                    bVal = $(b).find('.gc-projeto-nome a').text();
                    return aVal.localeCompare(bVal);
                    
                case 'data':
                    // Extrair ano da data de criação e ordenar
                    aVal = $(a).find('.gc-data-criacao').text().match(/\d{4}/);
                    bVal = $(b).find('.gc-data-criacao').text().match(/\d{4}/);
                    aVal = aVal ? parseInt(aVal[0]) : 0;
                    bVal = bVal ? parseInt(bVal[0]) : 0;
                    return bVal - aVal; // Mais recentes primeiro
                    
                case 'arrecadacao':
                    aVal = parseFloat($(a).find('.gc-receitas').text().replace(/[^0-9,]/g, '').replace(',', '.')) || 0;
                    bVal = parseFloat($(b).find('.gc-receitas').text().replace(/[^0-9,]/g, '').replace(',', '.')) || 0;
                    return bVal - aVal; // Decrescente
                    
                case 'progresso':
                    aVal = parseFloat($(a).find('.gc-progresso-texto').text()) || 0;
                    bVal = parseFloat($(b).find('.gc-progresso-texto').text()) || 0;
                    return bVal - aVal; // Decrescente
                    
                default:
                    return 0;
            }
        });
        
        $grid.append($projetos);
        filterProjects(); // Reaplicar filtros após ordenação
    }
    
    // Ver projeto em modal ou página
    $('.gc-ver-projeto').on('click', function(e) {
        e.preventDefault();
        var projetoSlug = $(this).data('projeto-slug');
        
        // Se estamos numa URL de projetos, navegar para página do projeto
        if (window.location.pathname.includes('/projetos') || window.location.pathname.includes('/projeto')) {
            window.location.href = '/projeto/' + projetoSlug + '/';
            return;
        }
        
        // Senão, mostrar modal
        $('#gc-modal-projeto-titulo').text('Carregando...');
        $('#gc-modal-projeto-conteudo').html('<p><?php _e("Carregando dados do projeto...", "gestao-coletiva"); ?></p>');
        $('#gc-modal-ver-projeto').show();
        
        // TODO: Carregar dados via AJAX
        setTimeout(function() {
            $('#gc-modal-projeto-titulo').text('Projeto: ' + projetoSlug);
            $('#gc-modal-projeto-conteudo').html('<p>Dados do projeto serão carregados aqui via AJAX.</p><p><a href="/projeto/' + projetoSlug + '/" target="_blank">Ver página completa</a></p>');
        }, 500);
    });
    
    // Contribuir para projeto
    $('.gc-contribuir-projeto').on('click', function(e) {
        e.preventDefault();
        var projetoId = $(this).data('projeto-id');
        
        // TODO: Implementar modal de contribuição ou redirecionar
        alert('<?php _e("Funcionalidade em desenvolvimento", "gestao-coletiva"); ?>');
    });
    
    // Fechar modal
    $('.gc-modal-close').on('click', function() {
        $('#gc-modal-ver-projeto').hide();
    });
    
    // Fechar modal clicando fora
    $(window).on('click', function(e) {
        if (e.target.id === 'gc-modal-ver-projeto') {
            $('#gc-modal-ver-projeto').hide();
        }
    });
});
</script>