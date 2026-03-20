# Sistema de Tradução - AI Power

Este diretório contém os arquivos necessários para a internacionalização (i18n) do plugin AI Power.

## Arquivos Incluídos

### 1. `ai-power.pot`
- **Arquivo POT (Template de Tradução)**: Contém todas as strings traduzíveis do plugin
- Este é o arquivo base que deve ser usado para criar traduções em outros idiomas
- **NÃO EDITE** este arquivo diretamente

### 2. `ai-power-pt_BR.po`
- **Arquivo PO em Português Brasileiro**: Exemplo de tradução completa
- Este arquivo pode ser editado para ajustar as traduções em português
- Após editar, deve ser compilado para gerar o arquivo `.mo`

### 3. `README.md` (este arquivo)
- Documentação sobre como usar o sistema de tradução

## Como Criar Traduções

### Passo 1: Copiar o arquivo POT
```bash
cp ai-power.pot ai-power-seu_idioma.po
```

### Passo 2: Editar o arquivo PO
- Abra o arquivo `.po` em um editor de texto ou ferramenta como Poedit
- Traduza as strings na coluna `msgstr`
- Mantenha as variáveis como `[categories]`, `[date-now]`, etc. inalteradas

### Passo 3: Compilar o arquivo PO
```bash
msgfmt ai-power-seu_idioma.po -o ai-power-seu_idioma.mo
```

### Passo 4: Testar
- Coloque o arquivo `.mo` no diretório `languages/`
- Configure o idioma no WordPress
- Verifique se as traduções estão funcionando

## Códigos de Idioma Comuns

- **Português Brasileiro**: `pt_BR`
- **Português**: `pt`
- **Espanhol**: `es_ES`
- **Francês**: `fr_FR`
- **Alemão**: `de_DE`
- **Italiano**: `it_IT`
- **Japonês**: `ja`
- **Chinês**: `zh_CN`

## Ferramentas Recomendadas

### Poedit (Interface Gráfica)
- Download: https://poedit.net/
- Interface amigável para editar arquivos PO
- Compilação automática para MO

### Comandos de Linha
```bash
# Extrair strings do código (se necessário)
xgettext -o ai-power.pot --from-code=UTF-8 *.php

# Compilar PO para MO
msgfmt ai-power-seu_idioma.po -o ai-power-seu_idioma.mo

# Verificar sintaxe do arquivo PO
msgfmt --check ai-power-seu_idioma.po
```

## Estrutura do Arquivo PO

```po
msgid "AI Power"
msgstr "Gerador de Posts com IA"

msgid "OpenAI API Key"
msgstr "Chave da API OpenAI"
```

## Notas Importantes

1. **Sempre mantenha o arquivo POT atualizado** quando adicionar novas strings ao plugin
2. **Use as funções de tradução** no código: `__()`, `_e()`, `esc_html__()`, etc.
3. **Teste as traduções** em um ambiente de desenvolvimento antes de usar em produção
4. **Mantenha as variáveis intactas** - elas são substituídas dinamicamente pelo plugin
5. **Use UTF-8** para todos os arquivos de tradução

## Suporte

Para dúvidas sobre traduções ou para contribuir com traduções em novos idiomas, entre em contato: rodrigorizando@gmail.com

## Licença

Este plugin e suas traduções seguem a licença GPL v2 ou posterior.
