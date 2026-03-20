# AI Power - WordPress Plugin

WordPress plugin for automatic post generation using artificial intelligence. It collects content from multiple sources (RSS, YouTube, Reddit, Google News and more), processes it with OpenAI models (GPT-4o, GPT-4, GPT-3.5), and publishes complete posts with text, images, and tags — all automatically via cron.

## Features

### AI Content Generation

- **Text models**: GPT-4o, GPT-4o-mini, GPT-4-turbo, GPT-4, GPT-3.5-turbo (dynamically loaded from the OpenAI API)
- **Image models**: DALL-E 3 and DALL-E 2 for automatic featured image generation
- **Image sizes**: 1024x1024, 1792x1024, 1024x1792
- **Quality**: Standard or HD
- **Response format**: Structured JSON with title, excerpt, HTML content, tags, and image prompt

### 16 Content Sources

| Source | Description |
|--------|-------------|
| RSS Feed | Generic RSS/Atom feeds |
| Google News | Google News articles |
| Bing News | Bing News articles |
| Page Scraper | Web page scraping |
| Reddit | Reddit threads |
| Reddit Search | Reddit search results |
| YouTube | YouTube videos |
| Vimeo | Vimeo videos |
| Dailymotion | Dailymotion videos |
| SoundCloud | SoundCloud audio |
| iTunes | iTunes podcasts and media |
| Flickr | Flickr images |
| Medium Search | Medium articles |
| Medium User | Medium user profiles/articles |
| NY Times | New York Times articles |
| BBC News | BBC News feeds |

### AI Agent Pipeline

Advanced system for chaining multiple AI agents in sequence:

- Each agent can have its own model, instructions, and prompt
- Agents execute in order, passing output to the next one
- Drag-and-drop reordering support
- Enable/disable agents individually
- Two processing modes:
  - **Aggregated** — combines all source items into a single post
  - **Per item** — creates one post for each source item

### 50+ Dynamic Prompt Variables

Use variables within prompts that are automatically replaced:

- **Sources**: `[sources]` — full data from selected sources
- **Categories**: `[categories]`, `[category-$id]`, `[category-posts-$id-status-$status-max-$max]`
- **Date/Time**: `[date-now]`, `[date-now:Y-m-d]`, `[time-now]`, `[day-name]`, `[month-name]`, `[season]`
- **Site**: `[site-name]`, `[site-url]`, `[site-description]`
- **Posts**: `[recent-posts-max-$max]`, `[popular-posts-max-$max]`, `[post-count]`
- **User**: `[current-user]`, `[author-$id]`, `[author-bio-$id]`
- **SEO**: `[focus-keyword-$id]`, `[seo-title-$id]`, `[meta-description-$id]`
- **System**: `[language]`, `[timezone]`, `[wp-version]`, `[php-version]`

### Cron Scheduling

- Flexible cron expressions per prompt (e.g., `*/30 * * * *` for every 30 minutes)
- Option to use WP-Cron (automatic) or server cron (external)
- Per-prompt configuration — each AI Prompt can have its own schedule

### AI Prompt Configuration

Each "AI Prompt" is a Custom Post Type with:

- Text model and image model selection
- System instructions (system prompt)
- Prompt content with variables
- Data source selection
- Processing mode (aggregated or per item)
- Category, status (draft/pending/published), and author for generated posts
- Configurable agent pipeline
- Option to disable featured image
- Individual cron schedule

## Screenshots

![Screenshot 1](prints/print-1.png)

![Screenshot 2](prints/print-2.png)

![Screenshot 3](prints/print-3.png)

![Screenshot 4](prints/print-4.png)

![Screenshot 5](prints/print-5.png)

![Screenshot 6](prints/print-6.png)

![Screenshot 7](prints/print-7.png)

![Screenshot 8](prints/print-8.png)

![Screenshot 9](prints/print-9.png)

![Screenshot 10](prints/print-10.png)

![Screenshot 11](prints/print-11.png)

## Requirements

- WordPress 5.0+
- PHP 7.4+
- PHP extensions: curl, json, mbstring
- OpenAI API key

## Installation

### Via Upload (recommended)

1. Download or clone this repository
2. Copy the `ai-power/` folder to `wp-content/plugins/`
3. In the WordPress dashboard, go to **Plugins** and activate **AI Power**

### Via Git

```bash
cd wp-content/plugins/
git clone https://github.com/rodrigorizandobr/ai-power.git
```

Activate the plugin under **Plugins > Installed Plugins**.

### Initial Setup

1. Go to **AI Power > Settings**
2. Enter your OpenAI API key
3. Create your first source under **AI Power > Sources**
4. Create your first prompt under **AI Power > AI Prompts**
5. Set up the cron schedule and publish

## Plugin Structure

```
ai-power/
├── ai-power.php                          # Main plugin file
├── README.md
├── includes/
│   ├── config.php                        # Constants and log functions
│   ├── plugin_includes.php               # Admin menu and CPT registration
│   ├── settings-page.php                 # Settings page
│   ├── class-activator.php               # Plugin activation
│   ├── class-autoloader.php              # Class autoloader
│   ├── class-cache.php                   # Cache system
│   ├── class-config.php                  # Configuration management
│   ├── class-cron.php                    # WordPress cron jobs
│   ├── class-design-system.php           # Admin CSS/JS
│   ├── class-logger.php                  # Logging system
│   ├── class-notification.php            # Notifications
│   ├── class-security.php                # Security and validation
│   ├── assets/
│   │   ├── design-system.css
│   │   └── design-system.js
│   ├── ai-prompts/
│   │   ├── cpt-ai-prompt.php             # AI Prompt CPT + metaboxes
│   │   ├── agent-pipeline.php            # AI agent pipeline
│   │   ├── openai-service.php            # OpenAI API integration
│   │   ├── openai-service-simple.php     # Simplified model service
│   │   ├── post-generator.php            # Post generator
│   │   ├── variables-processor.php       # Variables processor
│   │   ├── cron-handler.php              # Prompt cron handler
│   │   └── assets/
│   │       └── ai-prompt-admin.js
│   └── sources/
│       ├── cpt-source.php                # Source CPT + metaboxes
│       ├── source-interface.php          # Provider interface
│       ├── source-manager.php            # Source manager
│       ├── cron-handler.php              # Source cron handler
│       ├── lib/
│       │   └── feed-helper.php
│       └── providers/                    # 16 source providers
├── languages/
└── vendor/
```

## Available Settings

| Setting | Description |
|---|---|
| OpenAI API Key | OpenAI API access key |
| Disable WP-Cron | Use server cron instead of WP-Cron |
| Debug Logs | Enable/disable detailed logs |
| Log Prompts | Log prompts sent to OpenAI |
| Log Responses | Log responses received from OpenAI |

## License

GPL v2 or later.

## Author

Developed by Rodrigo Matheus - rodrigorizando@gmail.com
