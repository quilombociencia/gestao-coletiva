# Changelog

Todas as mudanças notáveis neste projeto serão documentadas neste arquivo.

O formato é baseado em [Keep a Changelog](https://keepachangelog.com/pt-BR/1.0.0/),
e este projeto adere ao [Semantic Versioning](https://semver.org/lang/pt-BR/).

> **Nota sobre Desenvolvimento**: Este plugin foi desenvolvido com auxílio do modelo de IA Claude (Anthropic) para otimização de código, debugging e implementação de funcionalidades. O Claude foi utilizado como ferramenta de desenvolvimento, mas não possui co-autoria ou responsabilidade sobre o projeto.

## [2.9.0] - 2026-12-26

### Adicionado
- Relatório de previsão e livro-caixa com previsões: seção "Previstos e não confirmados", com as receitas e despesas que expiraram no período. Cópias da mesma ocorrência contam uma vez. Os saldos não mudam, e os cancelados ficam de fora
- Comparação por mês, até o mês atual, entre o que se esperava, o que se realizou e o que não se confirmou

## [2.8.0] - 2026-12-24

### Adicionado
- Despesa com data passada, na administração, nas páginas públicas, na edição e nos custos dos objetos em Recursos. Os relatórios e o livro-caixa usam essa data, e o prazo para efetivar conta a partir de hoje. O comprovante continua obrigatório
- Parcelas a partir de uma data passada: as que já venceram também são registradas. Despesa recorrente continua no próximo período, sem criar os que já passaram
- Mudar a data de uma despesa prevista fica no histórico

## [2.7.0] - 2026-12-24

### Adicionado
- Data da receita ao incluir receitas, na administração e nas páginas públicas: hoje, uma data passada ou futura. Os relatórios, o livro-caixa e a previsão usam essa data. Doações continuam com a data de hoje
- Quem cuida do fundo pode corrigir a data de uma receita prevista, e a mudança fica no histórico
- Receita recorrente que começou no passado continua no próximo período, sem criar os que já passaram

### Alterado
- Receita com data diferente de hoje é sempre identificada, porque o limite mensal de doação anônima conta pela data

## [2.6.0] - 2026-12-24

### Adicionado
- Recursos: patrimônio do coletivo e de cada círculo ou núcleo, com espaços, equipamentos e materiais. Cada objeto tem código único, QR Code, valor estimado, descrição resumida e detalhada e características conforme a natureza
- Etiquetas com QR Code em PDF, 24 por folha A4. Quem lê o código entra na página do objeto; sem conta, vê só o nome, o código e a que coletivo ele pertence
- Reservas e empréstimos com data de devolução, aprovados por duas pessoas. No patrimônio da instância, as que têm nela papel de Gestão, Documentação ou Operação; no do coletivo, as que exercem essas responsabilidades pelas instâncias que as assumiram. Até lá, conta quem responde inicialmente: quem criou o projeto, se participa da instância, ou a administração, no coletivo. Quem pede não aprova
- Retirada, devolução com a condição do objeto e o consumo dos materiais, manutenção, reavaliação, transferência e baixa, com histórico
- Reserva ligada a projeto ou tarefa. O custo de uso vira despesa prevista no fundo do projeto; compras e manutenções também podem ser lançadas ou ligadas a despesas existentes
- Avisos por e-mail de pedido, decisão, devolução próxima e atraso
- Relatório de patrimônio na tela, em PDF e em CSV, também em Finanças. A prestação de contas e o consolidado mostram a evolução do patrimônio, sem somá-la ao saldo

## [2.5.0] - 2026-12-23

### Adicionado
- Três seções: Finanças (as páginas que já existiam, nos mesmos endereços), Recursos (em construção) e Colaboração
- Colaboração, com as tarefas e as horas do Quilombo Laboratório 1.9.0: painel, tarefas e subtarefas com estimado e efetivo, cronômetro, lançamento direto de horas e, na página de cada tarefa, os lançamentos ligados a ela
- Relatório de horas, na tela, em PDF e em CSV: trabalho voluntário, remunerado por fora e remunerado pelo projeto, por pessoa, projeto e tarefa, e as ações realizadas
- Quando o botão Efetivar não aparece em um lançamento previsto, a lista, o lançamento e a tarefa dizem o que falta, com o caminho para anexar o comprovante

## [2.4.0] - 2026-12-23

### Adicionado
- Forma de pagamento ao registrar despesa, na administração e nas páginas públicas: única, parcelada (o total é dividido em 2 a 60 parcelas) ou recorrente sem data para terminar, mensal, trimestral ou anual
- Estimativa mínima e máxima para despesas recorrentes de valor variável. Mudá-la depois do início vale para os próximos pagamentos; cada ocorrência guarda a estimativa da época
- Relatórios na tela e em PDF: prestação de contas, previsão no pior, no esperado e no melhor caso, e todos os fundos. Os dois primeiros também nas páginas públicas, conforme a visibilidade do fundo
- Certificado de doação em PDF, com QR Code para conferir a autenticidade
- "Cancelar Parcelas Previstas", para quem registrou a despesa ou cuida do fundo
- CSV com forma de pagamento, valor esperado e estimativas

### Alterado
- Despesa com data futura pode ser registrada sem comprovante, que continua obrigatório para efetivar
- Saldos e saídas previstos mostram a faixa estimada

### Corrigido
- Recorrências no fim do mês não escorregam mais: 31 de janeiro é seguido de 28 de fevereiro e 31 de março
- A recorrência de uma despesa prevista para outra data conta a partir dessa data

### Técnico
- TCPDF 6.7.5 (LGPL 3) e fontes FreeSans incluídas no plugin, só com o necessário; carregadas apenas ao gerar PDF

## [2.3.0] - 2026-12-23

### Adicionado
- Comprovante opcional ao registrar receitas, para quem entrou na conta
- Envio de comprovantes no formulário das páginas públicas, e links para eles na página de lançamentos do projeto
- Despesas podem ser previstas para outro dia: entram na previsão naquela data, e o prazo para efetivar conta a partir dela. Se forem efetivadas antes, passam para o dia da efetivação
- O Laboratório pode manter prevista a despesa de uma tarefa, sem que ela expire

### Alterado
- Comprovante obrigatório para despesas: sem ele, não são registradas, não podem ser editadas nem efetivadas. As que o Laboratório prevê ao concluir uma tarefa ficam previstas até alguém anexar
- Comprovantes de receitas só aparecem para quem registrou e para quem cuida do fundo
- Cada ocorrência de um lançamento recorrente pede o próprio comprovante; antes, o da primeira era copiado para as seguintes
- "Registrar Doação" passa a ser "Registrar Receita" na página de lançamentos do projeto

### Corrigido
- Arquivo recusado era ignorado, e o lançamento era salvo sem ele. Agora nada é salvo e a pessoa é avisada

## [2.2.1] - 2026-12-23

### Adicionado
- Marca `{quando}`, com os dias dos lembretes por extenso, nos textos da concordância e do lembrete
- A tela de configurações mostra a concordância como a pessoa vai ler

### Corrigido
- `{Quando enviar os lembretes}`, o nome do campo, aparecia sem ser preenchido no texto da concordância. Agora mostra o valor do campo, e a frase concorda com ele

## [2.2.0] - 2026-12-23

### Adicionado
- Aviso a quem doa para um projeto sem PIX próprio: a contribuição sustenta o coletivo e todos os projetos do site. O texto pode ser mudado em Configurações Plugin
- O lançamento guarda por qual projeto a contribuição ao coletivo chegou, e pode ser consultado também na página desse projeto

### Alterado
- Contribuições a projetos sem PIX próprio são registradas no fundo do coletivo, com o limite sem cadastro do coletivo. As já registradas ficam onde estão
- Novos textos padrão da concordância e do lembrete; a concordância informa quantos lembretes serão enviados e quando
- O padrão passa a ser um lembrete por recorrência, 3 dias antes

### Corrigido
- O e-mail de um fundo sem chave PIX não apresenta mais dados de pagamento vazios

## [2.1.0] - 2026-12-23

### Adicionado
- A contribuição recorrente é apresentada como compromisso com o projeto: entra na previsão e só conta como recebida depois de confirmada
- Quem assume uma contribuição recorrente precisa concordar em receber lembretes por e-mail; recebe a confirmação do compromisso e os lembretes antes do vencimento, enviados com os recursos do próprio WordPress
- Pedido para programar o Pix agendado recorrente no aplicativo do banco, na página de doação e nos e-mails
- Configurações Plugin > Contribuições Recorrentes: dias dos lembretes, pedido sobre o banco, texto da concordância, assunto e texto do lembrete
- Página de lançamentos do projeto: próxima data, cancelamento do compromisso e aceite dos lembretes por quem já contribuía

### Alterado
- Depois do registro, a página de doação avisa que falta fazer o PIX

### Corrigido
- "Doações Recorrentes" no painel público contava cada mês como uma doação nova

## [2.0.4] - 2026-12-23

### Alterado
- Página de doação: o formulário vem antes dos quadros explicativos
- Depois de registrar a doação, a pessoa continua na página, com o número do lançamento, a chave PIX e o valor à vista
- Quem não entrou na conta só vê os valores sugeridos que cabem no limite para doações anônimas

### Corrigido
- Páginas de projetos e de certificados mostravam no topo o cabeçalho do artigo mais recente do blog, em temas como o OceanWP, e informavam aos buscadores o endereço dele
- A descrição que vem do Moodle aparecia com os códigos de formatação
- Títulos escuros sobre fundo colorido, campo de valor estreito e botão de doação com aparência de desativado

## [2.0.3] - 2026-12-23

### Corrigido
- Plugins de cache, inclusive o WP Fastest Cache, não guardam mais as páginas da Gestão Coletiva: o formulário de doação parava de funcionar quando o código de segurança da cópia vencia, e o saldo ficava desatualizado

## [2.0.2] - 2026-12-23

### Adicionado
- `cabecalho="nao"` nos shortcodes de um projeto, para usá-los em páginas que já apresentam o projeto
- Configurações: botão para apagar cópias de lançamentos recorrentes criadas por versões anteriores, guardando-as antes
- Permissões por fundo (`GC_Permissao`): ver, lançar receita, lançar despesa, efetivar e administrar são decididos para cada fundo. Com o Quilombo Lab ativo valem os papéis do projeto; sem ele, a lista de membros do fundo
- Qualquer pessoa contribui com um fundo ativo, mesmo sem conta, até o limite para doações anônimas. Acima dele é preciso ter cadastro no site
- O limite para doações anônimas pode ser único para todos os projetos ou definido por projeto, conforme a opção nas configurações. Sem valor vale R$ 100; zero exige cadastro para qualquer valor. A configuração de cada projeto mostra o limite em vigor e de onde ele vem
- Quem lançou ou alterou o valor não efetiva o lançamento: outra pessoa precisa fazer isso, inclusive entre administradores. O lançamento guarda quem efetivou
- Seletor de fundo em Lançamentos, Contestações e Relatórios
- Página `/verificar-certificado/`, para onde vão o QR Code e o painel do projeto. Certificados já emitidos são levados até ela
- Livro-caixa do projeto: gráfico do saldo no período e exportação em CSV

### Removido
- Campos do projeto e do coletivo que não tinham efeito: "Limite por Doação", "Mensagem de Agradecimento", "Exibir Relatório Público" e "Permitir Doações Anônimas"
- Parâmetros `categoria`, em `[gc_projetos_lista]`, e `mostrar_meta`, em `[gc_projeto_painel]`, que não tinham efeito
- Arquivo de teste `test-multi-projetos.php`, que abria para qualquer pessoa. O `test-migration.php` só roda pela linha de comando
- O sincronizador com o Laboratório, que não sincronizava mais nada, com a página e a tarefa agendada dele; o menu "Trilhas & Projetos", que abria um arquivo inexistente; e as trilhas da Gestão Coletiva. As tabelas `gc_trilhas`, `gc_coletivo` e `gc_lab_sync_mappings` ficam sem uso onde já existem
- API REST e webhooks: a integração com o Quilombo Laboratório acontece dentro do WordPress. Os cabeçalhos CORS que ela trocava em toda a API REST do site voltam ao padrão do WordPress
- Tudo que restava do Kanboard, que não faz mais parte do ecossistema. A coluna `kanboard_project_id` deixa de ser criada; onde já existe, fica sem uso

### Corrigido
- Projeto do Laboratório com descrição muito longa ficava sem fundo
- Atualização a partir da versão de um só projeto: lançamentos, contestações e relatórios ficam no fundo do coletivo, e cada projeto pode ter configurações próprias (o índice antigo impedia)
- Telas do administrador: links de lançamentos, relatórios e contestações abriam "sem permissão"
- Fundo privado não aparece mais para outras contas na tela Projetos, na busca e no Coletivo
- Doação anônima: o nome só aparece para quem doou e para quem administra o fundo
- Editar um lançamento não duplica os anexos, remove os marcados e grava a opção "anônima" e a recorrência
- Contestação procedente com correção: se quem contestou aceitar, ou não responder no prazo, o lançamento volta ao saldo com os dados corrigidos
- A janela do resultado da votação descreve o efeito certo sobre o lançamento
- O painel soma e lista todos os projetos que a pessoa pode ver
- Aspas não ganham mais barras ao salvar; os prazos seguem o fuso do site
- O PIX mostrado ao lançar é o do projeto escolhido
- Descrição, recorrência, prazos, membros, projetos e respostas a contestações são conferidos antes de gravar
- Funcionam: excluir relatório, membros, série de recorrência, novo projeto pelo painel e cancelar contestação
- "Efetivar" na lista e "Processar Vencimentos" não executam mais duas vezes
- "Apagar todos os dados" também limpa o histórico de edições e informa o que é mantido
- O relatório de previsão do administrador não abria: a tela tinha mudado de pasta
- Páginas e shortcodes de um projeto privado abriam para qualquer visitante
- A verificação de certificado e as contestações revelavam quem doou como anônimo; despesas e projetos privados também eram certificados
- Abrir o livro-caixa com previsões gravava lançamentos futuros. As previsões agora são só calculadas
- A rotina das recorrências criava uma cópia para cada lançamento da série, dobrando a quantidade a cada período
- Saldo negativo aparecia como positivo, as entradas do mês somavam doações não confirmadas e as datas do livro-caixa do projeto saíam um dia antes
- Botões das páginas do projeto que chamavam funções inexistentes: ver lançamento, gerar certificado, contestar, exportar e copiar a chave PIX; valores sugeridos na doação sem PIX configurado
- A consulta de um lançamento mostrava a chave PIX geral, e não a do projeto, mesmo em doações já confirmadas
- O QR Code do certificado é gerado no próprio site, sem enviar o número a um serviço externo
- As configurações específicas do projeto não eram enviadas ao salvar o formulário, e o botão "Configurações" não abria nada
- Salvar as configurações gerais sobrescrevia as de cada projeto, e as específicas do coletivo não eram salvas
- As tabelas de fundos e de trilhas não eram criadas, por um índice repetido. Instalações existentes se corrigem sozinhas
- Lançamentos e recorrências são gravados no fundo escolhido, não sempre no do coletivo
- A página de doação e a consulta por número davam erro fatal
- Saldo inicial, movimentação e evolução dos relatórios somavam todos os fundos
- Um lançamento previsto não pode mais ser contestado: ao vencer o prazo ele virava efetivado sem ninguém efetivar
- A chave PIX própria do projeto passa a ser usada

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