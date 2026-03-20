# AI Power - WordPress Plugin

Plugin WordPress para geração automática de posts usando inteligência artificial. Coleta conteúdo de diversas fontes (RSS, YouTube, Reddit, Google News e mais), processa com modelos OpenAI (GPT-4o, GPT-4, GPT-3.5) e publica posts completos com texto, imagens e tags — tudo de forma automática via cron.

## Funcionalidades

### Geração de Conteúdo com IA

- **Modelos de texto**: GPT-4o, GPT-4o-mini, GPT-4-turbo, GPT-4, GPT-3.5-turbo (carregados dinamicamente da API OpenAI)
- **Modelos de imagem**: DALL-E 3 e DALL-E 2 para gerar imagens destacadas automaticamente
- **Tamanhos de imagem**: 1024x1024, 1792x1024, 1024x1792
- **Qualidade**: Standard ou HD
- **Formato de resposta**: JSON estruturado com título, resumo, conteúdo HTML, tags e prompt de imagem

### 16 Fontes de Conteúdo

| Fonte | Descrição |
|-------|-----------|
| RSS Feed | Feeds RSS/Atom genéricos |
| Google News | Notícias do Google |
| Bing News | Notícias do Bing |
| Page Scraper | Scraping de páginas web |
| Reddit | Threads do Reddit |
| Reddit Search | Busca no Reddit |
| YouTube | Vídeos do YouTube |
| Vimeo | Vídeos do Vimeo |
| Dailymotion | Vídeos do Dailymotion |
| SoundCloud | Áudio do SoundCloud |
| iTunes | Podcasts e mídia do iTunes |
| Flickr | Imagens do Flickr |
| Medium Search | Artigos do Medium |
| Medium User | Perfis/artigos de usuários do Medium |
| NY Times | Artigos do New York Times |
| BBC News | Feeds da BBC News |

### Pipeline de Agentes IA

Sistema avançado para encadear múltiplos agentes IA em sequência:

- Cada agente pode ter seu próprio modelo, instruções e prompt
- Agentes executam em ordem, passando resultado para o próximo
- Suporte a arrastar e reordenar agentes
- Habilitar/desabilitar agentes individualmente
- Dois modos de processamento:
  - **Agregado** — combina todos os itens das fontes em um único post
  - **Por item** — cria um post para cada item da fonte

### 50+ Variáveis Dinâmicas para Prompts

Use variáveis dentro dos prompts que são substituídas automaticamente:

- **Fontes**: `[sources]` — dados completos das fontes selecionadas
- **Categorias**: `[categories]`, `[category-$id]`, `[category-posts-$id-status-$status-max-$max]`
- **Data/Hora**: `[date-now]`, `[date-now:Y-m-d]`, `[time-now]`, `[day-name]`, `[month-name]`, `[season]`
- **Site**: `[site-name]`, `[site-url]`, `[site-description]`
- **Posts**: `[recent-posts-max-$max]`, `[popular-posts-max-$max]`, `[post-count]`
- **Usuário**: `[current-user]`, `[author-$id]`, `[author-bio-$id]`
- **SEO**: `[focus-keyword-$id]`, `[seo-title-$id]`, `[meta-description-$id]`
- **Sistema**: `[language]`, `[timezone]`, `[wp-version]`, `[php-version]`

### Agendamento com Cron

- Expressões cron flexíveis por prompt (ex: `*/30 * * * *` para cada 30 minutos)
- Opção de usar WP-Cron (automático) ou cron do servidor (externo)
- Configuração por prompt — cada AI Prompt pode ter sua própria agenda

### Configuração por AI Prompt

Cada "AI Prompt" é um Custom Post Type com:

- Seleção de modelo de texto e modelo de imagem
- Instruções do sistema (system prompt)
- Conteúdo do prompt com variáveis
- Seleção de fontes de dados
- Modo de processamento (agregado ou por item)
- Categoria, status (rascunho/pendente/publicado) e autor do post gerado
- Pipeline de agentes configurável
- Opção de desabilitar imagem destacada
- Agenda cron individual

## Requisitos

- WordPress 5.0+
- PHP 7.4+
- Extensões PHP: curl, json, mbstring
- Chave de API da OpenAI

## Instalação

### Via Upload (recomendado)

1. Baixe ou clone este repositório
2. Copie a pasta `ai-power/` para `wp-content/plugins/`
3. No painel do WordPress, vá em **Plugins** e ative **AI Power**

### Via Git

```bash
cd wp-content/plugins/
git clone https://github.com/rodrigorizandobr/ai-power.git
```

Ative o plugin em **Plugins > Plugins Instalados**.

### Configuração Inicial

1. Vá em **AI Power > Settings**
2. Cole sua chave da API OpenAI
3. Crie sua primeira fonte em **AI Power > Sources**
4. Crie seu primeiro prompt em **AI Power > AI Prompts**
5. Configure o agendamento cron e publique

## Estrutura do Plugin

```
ai-power/
├── ai-power.php                          # Arquivo principal do plugin
├── README.md
├── includes/
│   ├── config.php                        # Constantes e funções de log
│   ├── plugin_includes.php               # Menu admin e registro de CPTs
│   ├── settings-page.php                 # Página de configurações
│   ├── class-activator.php               # Ativação do plugin
│   ├── class-autoloader.php              # Autoloader de classes
│   ├── class-cache.php                   # Sistema de cache
│   ├── class-config.php                  # Gerenciamento de configurações
│   ├── class-cron.php                    # Cron jobs do WordPress
│   ├── class-design-system.php           # CSS/JS do admin
│   ├── class-logger.php                  # Sistema de logs
│   ├── class-notification.php            # Notificações
│   ├── class-security.php                # Segurança e validação
│   ├── assets/
│   │   ├── design-system.css
│   │   └── design-system.js
│   ├── ai-prompts/
│   │   ├── cpt-ai-prompt.php             # CPT AI Prompt + metaboxes
│   │   ├── agent-pipeline.php            # Pipeline de agentes IA
│   │   ├── openai-service.php            # Integração com API OpenAI
│   │   ├── openai-service-simple.php     # Serviço simplificado de modelos
│   │   ├── post-generator.php            # Gerador de posts
│   │   ├── variables-processor.php       # Processador de variáveis
│   │   ├── cron-handler.php              # Handler de cron para prompts
│   │   └── assets/
│   │       └── ai-prompt-admin.js
│   └── sources/
│       ├── cpt-source.php                # CPT Source + metaboxes
│       ├── source-interface.php          # Interface de providers
│       ├── source-manager.php            # Gerenciador de fontes
│       ├── cron-handler.php              # Handler de cron para fontes
│       ├── lib/
│       │   └── feed-helper.php
│       └── providers/                    # 16 providers de fontes
├── languages/
└── vendor/
```

## Configurações Disponíveis

| Configuração | Descrição |
|---|---|
| OpenAI API Key | Chave de acesso à API da OpenAI |
| Desabilitar WP-Cron | Usar cron externo do servidor em vez do WP-Cron |
| Logs de Debug | Ativar/desativar logs detalhados |
| Logar Prompts | Registrar prompts enviados à OpenAI |
| Logar Respostas | Registrar respostas recebidas da OpenAI |

## Licença

GPL v2 ou posterior.

## Autor

Desenvolvido por Rodrigo Matheus - rodrigorizando@gmail.com
