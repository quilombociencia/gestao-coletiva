# Changelog

Todas as mudanças notáveis neste projeto serão documentadas neste arquivo.

O formato é baseado em [Keep a Changelog](https://keepachangelog.com/pt-BR/1.0.0/),
e este projeto adere ao [Semantic Versioning](https://semver.org/lang/pt-BR/).

> **Nota sobre Desenvolvimento**: Este plugin foi desenvolvido com auxílio do modelo de IA Claude (Anthropic) para otimização de código, debugging e implementação de funcionalidades. O Claude foi utilizado como ferramenta de desenvolvimento, mas não possui co-autoria ou responsabilidade sobre o projeto.

## [2.0.2-beta] - 2025-10-27

### 📚 Documentação
- **README.md Atualizado**: Documentação completamente revisada e atualizada
- **Nota sobre IA**: Adicionada transparência sobre uso de Claude como ferramenta de desenvolvimento
- **Versioning Atualizado**: Alinhamento entre versões do README e CHANGELOG
- **Preparação para Pull Request**: Documentação preparada para submissão aos autores originais

### 🎯 Melhorias na Documentação
- **Funcionalidades Detalhadas**: Especificações completas de todas as funcionalidades
- **Sistema Multi-Projetos**: Documentação detalhada do sistema de múltiplos projetos
- **APIs e Hooks**: Documentação técnica expandida para desenvolvedores
- **Exemplos de Uso**: Casos de uso práticos e exemplos de implementação

### 🔧 Transparência e Conformidade
- **Disclosure IA**: Informação clara sobre uso de IA como ferramenta de desenvolvimento
- **Créditos Mantidos**: Preservação total da autoria original do Quilombo Ciência
- **Histórico Completo**: Changelog detalhado de todas as implementações

## [2.0.1-beta] - 2025-09-19

### 🔄 Removido - Integração com Moodle
- **❌ Classe GC_Moodle_Integration**: Funcionalidade movida para plugin Quilombo Laboratório
- **❌ Views de integração Moodle**: Páginas administrativas removidas
- **❌ Campos moodle_course_id**: Estrutura de BD simplificada
- **❌ Webhooks Moodle**: Redirecionamento para Quilombo Laboratório
- **❌ JavaScript de integração**: Versão simplificada sem funcionalidades Moodle
- **📦 Métodos deprecated**: Mantidos como deprecated para compatibilidade

### ✨ Melhorado
- **🏗️ Arquitetura simplificada**: Foco exclusivo na gestão financeira
- **🔗 Integração com Quilombo Laboratório**: Sistema preparado para nova arquitetura
- **📊 Estrutura de BD otimizada**: Tabelas gc_coletivo simplificada
- **⚡ Performance**: Remoção de código não utilizado

## [2.0.0-beta] - 2025-01-09

### ✨ Adicionado - Sistema Multi-Projetos
- **🏢 Gestão de múltiplos projetos independentes**: Cada projeto tem gestão financeira separada
- **📊 Tabela de projetos**: Nova estrutura de banco para gerenciar projetos
- **🔧 Configurações por projeto**: PIX, prazos e regras específicas para cada projeto
- **👥 Sistema de membros**: Controle de acesso e permissões por projeto
- **🌐 URLs amigáveis**: Sistema completo de navegação com URLs estruturadas
- **📱 Novos shortcodes multi-projetos**: 4 novos shortcodes para interface pública
- **💰 Página dedicada de doações**: Interface otimizada para cada projeto
- **📋 Templates públicos completos**: Todas as views necessárias para multi-projetos

### 🎨 Melhorado
- **🎯 Navegação contextual**: Breadcrumbs e menus específicos por projeto
- **📊 Relatórios isolados**: Livro-caixa e lançamentos filtrados por projeto
- **🔍 Sistema de busca**: Consulta de lançamentos específicos por projeto
- **⚡ Performance otimizada**: Consultas de banco organizadas por projeto
- **🎨 Interface aprimorada**: Design responsivo e moderno para todas as páginas

### 🔧 Estrutura Técnica
- **Classe GC_Projeto**: Nova classe para gerenciamento completo de projetos
- **Sistema de permissões**: Verificação de acesso por projeto
- **Configurações avançadas**: Suporte a configurações específicas por projeto
- **URLs dinâmicas**: Sistema de rewrite rules para navegação amigável
- **Templates modulares**: Arquitetura flexível para customização

---

## [1.1.1] - 2025-01-09

### ✨ Adicionado
- Sistema completo de verificação de autenticidade de certificados
- Novo shortcode `[gc_verificar_certificado]` para páginas de verificação
- Informações de recorrência incluídas nos certificados de doação
- Interface de verificação automática via URL com parâmetros
- Estilos CSS aprimorados para impressão de certificados

### 🔧 Corrigido
- **CRÍTICO**: Resolvido erro 404 nas views públicas ao consultar lançamentos
- Substituídos redirecionamentos problemáticos por modais AJAX nas views:
  - Painel público (`gc_painel`)
  - Lançamentos (`gc_lancamentos`) 
  - Livro-caixa (`gc_livro_caixa`)
- Funcionalidade de impressão de certificados agora funciona corretamente
- Botões "Ver" nas tabelas de lançamentos usam modais em vez de redirecionamentos

### 🔒 Segurança
- Restrição de emissão de certificados apenas para:
  - Autor da doação original
  - Administradores do sistema
- Verificação de permissões no backend para geração de certificados

### 🎨 Melhorado
- Interface mais fluida com uso de modais AJAX
- Melhor experiência do usuário sem redirecionamentos desnecessários
- Certificados com informações mais completas sobre recorrência
- Funções JavaScript organizadas como globais para melhor compatibilidade

---

## [1.1.0] - 2025-01-08

### ✨ Adicionado
- **Integração PIX**: Sistema completo de pagamentos PIX
- Configuração de chave PIX e beneficiário nas configurações
- Interface aprimorada para doações com instruções PIX em tempo real
- Dashboard administrativo com logo personalizável
- Sistema de upload de logo da organização

### 🔧 Corrigido
- Interface administrativa reorganizada com melhor usabilidade
- Formulários de criação de lançamentos aprimorados
- Validações de campos melhoradas

### 🎨 Melhorado
- Design responsivo para dispositivos móveis
- Cores e estilos padronizados
- Experiência do usuário nas doações via PIX

---

## [1.0.2] - 2025-01-07

### ✨ Adicionado
- **Sistema de Contestações**: Funcionalidade completa para contestar lançamentos
- Interface para criação, análise e resolução de contestações
- Estados de lançamentos específicos para disputas
- Dashboard de contestações para administradores

### 🔧 Corrigido
- Lógica de estados nas contestações
- Botões funcionais no sistema de contestações
- Correções gerais no fluxo de contestações

---

## [1.0.1] - 2025-01-06

### 🔒 Segurança
- Restrição de permissões para criação de despesas
- Apenas administradores podem registrar despesas
- Validações de permissões aprimoradas

### 🔧 Corrigido
- Controle de acesso para diferentes tipos de usuários
- Validações de segurança nos formulários

---

## [1.0.0] - 2025-01-05

### ✨ Lançamento Inicial
- Sistema básico de gestão coletiva de recursos
- Criação e gestão de lançamentos (receitas e despesas)
- Sistema de aprovação e estados de lançamentos
- Relatórios financeiros básicos
- Painel público com transparência
- Livro-caixa público para prestação de contas
- Sistema de recorrência para doações regulares
- Interface administrativa completa

### 🎯 Recursos Principais
- **Gestão de Lançamentos**: Criação, edição e acompanhamento
- **Sistema de Estados**: Fluxo completo desde previsão até efetivação
- **Transparência**: Livro-caixa público e relatórios
- **Recorrência**: Doações automáticas mensais/anuais
- **Relatórios**: Geração de relatórios por período
- **Multi-usuário**: Sistema de permissões e roles

---

## Tipos de Mudanças

- `✨ Adicionado` para novas funcionalidades
- `🔧 Corrigido` para correção de bugs
- `🎨 Melhorado` para mudanças em funcionalidades existentes
- `🔒 Segurança` para correções relacionadas à segurança
- `📦 Dependências` para atualizações de dependências
- `🗑️ Removido` para funcionalidades removidas
- `⚠️ Depreciado` para funcionalidades que serão removidas em versões futuras

## Links

- [Repositório do Projeto](https://github.com/quilombociencia/gestao-coletiva)
- [Issues e Bugs](https://github.com/quilombociencia/gestao-coletiva/issues)
- [Documentação](https://github.com/quilombociencia/gestao-coletiva/blob/main/README.md)