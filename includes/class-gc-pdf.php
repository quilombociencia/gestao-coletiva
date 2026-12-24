<?php

if (!defined('ABSPATH')) {
    exit;
}

// As configurações do próprio TCPDF bastam: não ler um arquivo que o servidor tenha para outro programa
if (!class_exists('TCPDF')) {
    if (!defined('K_TCPDF_EXTERNAL_CONFIG')) {
        define('K_TCPDF_EXTERNAL_CONFIG', true);
    }
    require_once GC_PLUGIN_PATH . 'includes/lib/tcpdf/tcpdf.php';
}

/**
 * Relatórios e certificados em PDF, gerados aqui mesmo: nenhum serviço externo recebe os dados.
 * Só é carregada quando alguém pede um PDF.
 */
class GC_Pdf extends TCPDF {
    
    const FONTE = 'freesans';
    
    private $rodape_texto = '';
    
    public function __construct($titulo, $orientacao = 'P') {
        parent::__construct($orientacao, 'mm', 'A4', true, 'UTF-8', false);
        
        // Fonte com os acentos e sinais das línguas africanas e indígenas; vai no arquivo só o que for usado
        $pasta = GC_PLUGIN_PATH . 'includes/lib/tcpdf/fonts/';
        $this->AddFont(self::FONTE, '', $pasta . 'freesans.php', true);
        $this->AddFont(self::FONTE, 'B', $pasta . 'freesansb.php', true);
        
        $this->SetCreator('Gestão Coletiva ' . GC_VERSION);
        $this->SetAuthor(self::texto_limpo(get_bloginfo('name')));
        $this->SetTitle(self::texto_limpo($titulo));
        $this->SetFont(self::FONTE, '', 9);
        $this->setHeaderFont(array(self::FONTE, '', 8));
        $this->setFooterFont(array(self::FONTE, '', 8));
        $this->setPrintHeader(false);
        $this->SetMargins(14, 14, 14);
        $this->SetAutoPageBreak(true, 18);
    }
    
    public function Footer() {
        if ($this->rodape_texto === '') {
            return;
        }
        $this->SetY(-13);
        $this->SetFont(self::FONTE, '', 7.5);
        $this->SetTextColor(80, 87, 94);
        $largura = $this->getPageWidth() - 28;
        $this->Cell($largura * 0.8, 5, $this->rodape_texto, 0, 0, 'L');
        $this->Cell($largura * 0.2, 5, $this->getAliasNumPage() . ' / ' . $this->getAliasNbPages(), 0, 0, 'R');
    }
    
    /** Nomes guardados pelo WordPress têm entidades, e a fonte não tem emojis */
    private static function texto_limpo($texto) {
        $texto = html_entity_decode(wp_strip_all_tags((string) $texto), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}]+/u', '', $texto));
    }
    
    /** Envia o arquivo para baixar e encerra */
    public function baixar($nome) {
        $conteudo = $this->Output('', 'S');
        while (ob_get_level()) {
            ob_end_clean();
        }
        nocache_headers();
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . sanitize_file_name($nome) . '"');
        header('Content-Length: ' . strlen($conteudo));
        header('X-Content-Type-Options: nosniff');
        echo $conteudo;
        exit;
    }
    
    // ==================== RELATÓRIOS ====================
    
    public static function relatorio($relatorio) {
        $pdf = new self($relatorio['titulo'] . ' - ' . $relatorio['fundo'], $relatorio['tipo'] === 'consolidado' ? 'L' : 'P');
        $pdf->rodape_texto = self::texto_limpo(sprintf(
            __('%1$s · gerado em %2$s · %3$s', 'gestao-coletiva'),
            get_bloginfo('name'), current_time('d/m/Y H:i'), home_url()
        ));
        $pdf->AddPage();
        
        $logo = self::logo();
        $largura = $pdf->getPageWidth() - 28;
        if ($logo) {
            $pdf->Image($logo, $pdf->getPageWidth() - 14 - 34, 12, 34, 16, '', '', '', true, 200, '', false, false, 0, 'RM');
            $largura -= 38;
        }
        $pdf->SetFont(self::FONTE, 'B', 16);
        $pdf->MultiCell($largura, 8, self::texto_limpo($relatorio['titulo']), 0, 'L');
        $pdf->SetFont(self::FONTE, '', 11);
        $pdf->MultiCell($largura, 6, self::texto_limpo($relatorio['fundo']), 0, 'L');
        $pdf->SetTextColor(80, 87, 94);
        $pdf->SetFont(self::FONTE, '', 9);
        $pdf->MultiCell($largura, 5, GC_Relatorio_Elaborado::texto_periodo($relatorio), 0, 'L');
        $pdf->SetTextColor(29, 35, 39);
        $pdf->SetY(max($pdf->GetY(), 28) + 4);
        
        foreach ($relatorio['blocos'] as $bloco) {
            $pdf->bloco($bloco);
        }
        return $pdf;
    }
    
    private function bloco($bloco) {
        $largura = $this->getPageWidth() - 28;
        
        if (!empty($bloco['titulo'])) {
            // O título não fica sozinho no fim da página
            $this->garantir_espaco($bloco['tipo'] === 'grafico' ? 12 + $this->altura_grafico($largura) : 28);
            $this->Ln(3);
            $this->SetFont(self::FONTE, 'B', 11);
            $this->MultiCell($largura, 7, self::texto_limpo($bloco['titulo']), 0, 'L');
        }
        $this->SetFont(self::FONTE, '', 8.5);
        
        switch ($bloco['tipo']) {
            case 'resumo':
                $this->resumo($bloco['itens'], $largura);
                break;
                
            case 'aviso':
                $this->Ln(2);
                $this->SetFillColor(252, 249, 232);
                $this->MultiCell($largura, 8, self::texto_limpo($bloco['texto']), 0, 'L', true, 1, '', '', true, 0, false, true, 0, 'M');
                break;
                
            case 'grafico':
                $altura = $this->altura_grafico($largura);
                $this->ImageSVG('@' . $bloco['svg'], 14, $this->GetY(), $largura, $altura);
                $this->SetY($this->GetY() + $altura + 1);
                break;
                
            default:
                $bloco['linhas']
                    ? $this->tabela($bloco, $largura)
                    : $this->nota(__('Nada no período.', 'gestao-coletiva'), $largura);
        }
        
        if (!empty($bloco['nota'])) {
            $this->Ln(1);
            $this->nota($bloco['nota'], $largura);
        }
    }
    
    private function nota($texto, $largura) {
        $this->SetFont(self::FONTE, '', 8);
        $this->SetTextColor(80, 87, 94);
        $this->MultiCell($largura, 4, self::texto_limpo($texto), 0, 'L');
        $this->SetTextColor(29, 35, 39);
    }
    
    private function altura_grafico($largura) {
        return $largura * GC_Relatorio_Elaborado::ALTURA / GC_Relatorio_Elaborado::LARGURA;
    }
    
    private function garantir_espaco($altura) {
        if ($this->GetY() + $altura > $this->getPageHeight() - $this->getBreakMargin()) {
            $this->AddPage();
        }
    }
    
    private function resumo($itens, $largura) {
        $caixa = ($largura - 3 * (count($itens) - 1)) / count($itens);
        $y = $this->GetY();
        $this->SetFillColor(246, 247, 247);
        foreach ($itens as $i => $item) {
            $x = 14 + $i * ($caixa + 3);
            $this->Rect($x, $y, $caixa, 20, 'F');
            $this->SetTextColor(80, 87, 94);
            $this->SetFont(self::FONTE, '', 8);
            $this->SetXY($x + 2, $y + 2);
            $this->Cell($caixa - 4, 4, $item[0], 0, 0, 'L', false, '', 1);
            $this->SetTextColor(29, 35, 39);
            $this->SetFont(self::FONTE, 'B', 12);
            $this->SetXY($x + 2, $y + 7);
            $this->Cell($caixa - 4, 6, GC_Relatorio_Elaborado::valor_do_resumo($item[1]), 0, 0, 'L', false, '', 1);
            if (!empty($item[2])) {
                $this->SetTextColor(80, 87, 94);
                $this->SetFont(self::FONTE, '', 7);
                $this->SetXY($x + 2, $y + 14);
                $this->Cell($caixa - 4, 4, $item[2], 0, 0, 'L', false, '', 1);
            }
        }
        $this->SetTextColor(29, 35, 39);
        $this->SetXY(14, $y + 21);
    }
    
    private function tabela($bloco, $largura) {
        $larguras = array_map(function($coluna) use ($largura) {
            return $largura * $coluna[1] / 100;
        }, $bloco['colunas']);
        
        $cabecalho = function() use ($bloco, $larguras) {
            $this->SetFont(self::FONTE, 'B', 8);
            $this->SetFillColor(238, 240, 241);
            $this->linha(array_column($bloco['colunas'], 0), $bloco['colunas'], $larguras, true);
            $this->SetFont(self::FONTE, '', 8);
        };
        
        $cabecalho();
        foreach ($bloco['linhas'] as $linha) {
            $this->linha($linha, $bloco['colunas'], $larguras, false, $cabecalho);
        }
        if ($bloco['rodape']) {
            $this->SetFont(self::FONTE, 'B', 8);
            $this->linha($bloco['rodape'], $bloco['colunas'], $larguras, false, $cabecalho);
        }
    }
    
    private function linha($celulas, $colunas, $larguras, $fundo, $nova_pagina = null) {
        $altura = 0;
        $celulas = array_map(array(__CLASS__, 'texto_limpo'), $celulas);
        foreach ($celulas as $i => $celula) {
            // Um valor encolhe para caber em uma linha; só texto quebra
            if ($colunas[$i][2] === 'L' || $fundo) {
                $altura = max($altura, $this->getStringHeight($larguras[$i], $celula));
            }
        }
        $altura = max(5.2, $altura + 0.8);
        
        if ($nova_pagina && $this->GetY() + $altura > $this->getPageHeight() - $this->getBreakMargin()) {
            $negrito = $this->getFontStyle();
            $this->AddPage();
            $nova_pagina();
            $this->SetFont(self::FONTE, $negrito, 8);
        }
        
        $x = 14;
        $y = $this->GetY();
        $this->SetDrawColor(226, 228, 231);
        foreach ($celulas as $i => $celula) {
            $this->SetXY($x, $y);
            if ($colunas[$i][2] === 'R' && !$fundo) {
                $this->Cell($larguras[$i], $altura, $celula, 'B', 0, 'R', false, '', 1);
            } else {
                $this->MultiCell($larguras[$i], $altura, $celula, 'B', $colunas[$i][2], $fundo, 0, $x, $y, true, 0, false, true, $altura, 'M');
            }
            $x += $larguras[$i];
        }
        $this->SetXY(14, $y + $altura);
    }
    
    // ==================== CERTIFICADO ====================
    
    /** @param array $certificado Resultado de GC_Lancamento::gerar_certificado */
    public static function certificado($certificado) {
        $pdf = new self(__('Certificado de Doação', 'gestao-coletiva') . ' ' . $certificado['numero_unico'], 'L');
        $pdf->setPrintFooter(false);
        $pdf->SetAutoPageBreak(false);
        $pdf->AddPage();
        
        $largura = $pdf->getPageWidth();
        $altura = $pdf->getPageHeight();
        $pdf->SetDrawColor(10, 90, 140);
        $pdf->SetLineWidth(1.2);
        $pdf->Rect(9, 9, $largura - 18, $altura - 18);
        $pdf->SetLineWidth(0.3);
        $pdf->Rect(11.5, 11.5, $largura - 23, $altura - 23);
        
        $centro = $largura - 50;
        $linha = function($y, $texto, $estilo, $tamanho, $alto, $cor = array(29, 35, 39)) use ($pdf, $centro) {
            $pdf->SetTextColorArray($cor);
            $pdf->SetFont(self::FONTE, $estilo, $tamanho);
            // O texto encolhe para não passar da altura reservada
            $pdf->MultiCell($centro, $alto, self::texto_limpo($texto), 0, 'C', false, 1, 25, $y, true, 0, false, true, $alto, 'M', true);
        };
        
        $logo = self::logo();
        if ($logo) {
            $pdf->Image($logo, $largura / 2 - 30, 17, 60, 20, '', '', '', true, 300, '', false, false, 0, 'CM');
        }
        $cinza = array(80, 87, 94);
        $linha(40, $certificado['organizacao'], '', 13, 8, $cinza);
        $linha(49, __('Certificado de Doação', 'gestao-coletiva'), 'B', 28, 14, array(10, 90, 140));
        $linha(66, __('Certificamos a contribuição de', 'gestao-coletiva'), '', 11, 6, $cinza);
        $linha(73, $certificado['autor'], 'B', 20, 12);
        $linha(87, sprintf(__('no valor de %s', 'gestao-coletiva'), gc_valor_em_reais($certificado['valor'])), 'B', 15, 9);
        $linha(97, sprintf(__('recebida em %s', 'gestao-coletiva'), mysql2date('d/m/Y', $certificado['data_efetivacao'] ?: $certificado['data_criacao'])), '', 11, 6, $cinza);
        $linha(106, $certificado['descricao_curta'], '', 11, 12);
        if (!empty($certificado['texto_agradecimento'])) {
            $linha(121, $certificado['texto_agradecimento'], '', 11, 28, $cinza);
        }
        
        $pdf->qr_code($certificado['verificacao_url'], 26, $altura - 52, 32);
        $pdf->SetTextColorArray($cinza);
        $pdf->SetFont(self::FONTE, '', 9);
        $texto = sprintf(__('Número: %s', 'gestao-coletiva'), $certificado['numero_unico']) . "\n"
            . __('Confira a autenticidade pelo QR Code ou em:', 'gestao-coletiva') . "\n"
            . $certificado['verificacao_url'] . "\n"
            . sprintf(__('Emitido em %s', 'gestao-coletiva'), current_time('d/m/Y H:i'));
        $pdf->MultiCell($largura - 90, 24, $texto, 0, 'L', false, 1, 64, $altura - 47, true, 0, false, true, 24, 'M', true);
        
        return $pdf;
    }
    
    // ==================== ETIQUETAS ====================
    
    /** Folha A4 com 24 etiquetas (3 x 8), cada uma com o QR Code, o código e o nome do objeto */
    public static function etiquetas($recursos) {
        $pdf = new self(__('Etiquetas de patrimônio', 'gestao-coletiva'));
        $pdf->setPrintFooter(false);
        $pdf->SetAutoPageBreak(false);
        $largura = 63.5;
        $altura = 33.9;
        $margem_x = ($pdf->getPageWidth() - 3 * $largura) / 2;
        $margem_y = ($pdf->getPageHeight() - 8 * $altura) / 2;
        $site = get_bloginfo('name');
        
        foreach (array_values($recursos) as $i => $recurso) {
            if ($i % 24 === 0) {
                $pdf->AddPage();
            }
            $x = $margem_x + $largura * ($i % 3);
            $y = $margem_y + $altura * intdiv($i % 24, 3);
            $pdf->SetDrawColor(200, 200, 200);
            $pdf->SetLineWidth(0.1);
            $pdf->Rect($x, $y, $largura, $altura);
            $pdf->qr_code(GC_Recursos::url_codigo($recurso), $x + 3, $y + 4, 26);
            
            $linhas = array(array($site, '', 6.5, 5), array($recurso->codigo, 'B', 11, 6), array($recurso->nome, '', 8, 10), array(GC_Recurso::nome_do_dono($recurso->dono_id), '', 6.5, 6));
            $topo = $y + 3.5;
            foreach ($linhas as $linha) {
                $pdf->SetFont(self::FONTE, $linha[1], $linha[2]);
                // O texto encolhe para não passar da altura reservada
                $pdf->MultiCell($largura - 34, $linha[3], self::texto_limpo($linha[0]), 0, 'L', false, 1, $x + 31.5, $topo, true, 0, false, true, $linha[3], 'M', true);
                $topo += $linha[3];
            }
        }
        return $pdf;
    }
    
    private function qr_code($texto, $x, $y, $lado) {
        require_once GC_PLUGIN_PATH . 'includes/lib/class-gc-qrcode.php';
        
        $qr = (new GC_QRcode($texto, 'M'))->getBarcodeArray();
        if (empty($qr['bcode'])) {
            return;
        }
        $ponto = $lado / $qr['num_cols'];
        $this->SetFillColor(0, 0, 0);
        foreach ($qr['bcode'] as $j => $linha) {
            foreach ($linha as $i => $escuro) {
                if ($escuro) {
                    $this->Rect($x + $i * $ponto, $y + $j * $ponto, $ponto, $ponto, 'F');
                }
            }
        }
    }
    
    /** Caminho da logo, se for um PNG ou JPEG deste site: nada é buscado na rede */
    private static function logo() {
        $url = (string) GC_Database::get_setting('logo_url');
        $pasta = wp_upload_dir();
        $semprotocolo = function($endereco) {
            return preg_replace('#^https?:#', '', $endereco);
        };
        $base = $semprotocolo($pasta['baseurl']) . '/';
        if ($url === '' || strpos($semprotocolo($url), $base) !== 0) {
            return '';
        }
        
        $raiz = realpath($pasta['basedir']);
        $arquivo = realpath($pasta['basedir'] . '/' . rawurldecode(substr(strtok($semprotocolo($url), '?'), strlen($base))));
        if (!$raiz || !$arquivo || strpos($arquivo, $raiz . DIRECTORY_SEPARATOR) !== 0) {
            return '';
        }
        
        $tipo = @getimagesize($arquivo);
        return $tipo && in_array($tipo[2], array(IMAGETYPE_PNG, IMAGETYPE_JPEG), true) ? $arquivo : '';
    }
}
