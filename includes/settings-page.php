<?php
/**
 * Página de configurações do plugin AI Power
 * 
 * Este arquivo contém as funções para a página de configurações do plugin.
 * NOTA: Este arquivo é carregado no contexto do WordPress e utiliza funções nativas do WP.
 * Os erros de diagnóstico do editor são esperados quando visualizado fora do contexto do WP.
 * 
 * @package AI_Power
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Menu registration is handled by plugin_includes.php

// Register settings
add_action('admin_init', function() {
    register_setting('ci9aip_settings', 'ci9aip_openai_api_key');
    register_setting('ci9aip_settings', 'ci9aip_disable_wp_cron', [
        'type' => 'boolean',
        'default' => false,
        'sanitize_callback' => function($v){ return $v ? 1 : 0; }
    ]);
    
    // Log settings
    register_setting('ci9aip_settings', 'ci9aip_debug_log', [
        'type' => 'boolean',
        'default' => true,
        'sanitize_callback' => function($v){ return $v ? 1 : 0; }
    ]);
    register_setting('ci9aip_settings', 'ci9aip_log_prompts', [
        'type' => 'boolean',
        'default' => true,
        'sanitize_callback' => function($v){ return $v ? 1 : 0; }
    ]);
    register_setting('ci9aip_settings', 'ci9aip_log_responses', [
        'type' => 'boolean',
        'default' => true,
        'sanitize_callback' => function($v){ return $v ? 1 : 0; }
    ]);

    


});

function ci9aip_settings_page() {
    ?>
    <div class="wrap">
        <h1><?php _e('AI Power', 'ai-power'); ?></h1>
        <form method="post" action="options.php">
            <?php
            settings_fields('ci9aip_settings');
            do_settings_sections('ci9aip_settings');
            ?>
            <table class="form-table">
                <tr valign="top">
                    <th scope="row"><?php _e('OpenAI API Key', 'ai-power'); ?></th>
                    <td>
                        <input type="text" name="ci9aip_openai_api_key" value="<?php echo esc_attr(get_option('ci9aip_openai_api_key')); ?>" style="width:400px" />
                    </td>
                </tr>
            </table>

            <h2><?php _e('Agendamento (WP-Cron)', 'ai-power'); ?></h2>
            <table class="form-table">
                <tr valign="top">
                    <th scope="row"><?php _e('Desabilitar WP-Cron padrão', 'ai-power'); ?></th>
                    <td>
                        <?php $disabled = (int) get_option('ci9aip_disable_wp_cron') === 1; ?>
                        <label>
                            <input type="checkbox" name="ci9aip_disable_wp_cron" value="1" <?php checked($disabled, true); ?> />
                            <?php _e('Não disparar o WP-Cron automaticamente a cada requisição (recomendado quando usar cron do servidor).', 'ai-power'); ?>
                        </label>
                        <p class="description">
                            <?php _e('Quando marcado, o WordPress não tentará executar tarefas agendadas em cada pageview. Você deve configurar um cron no servidor para executar o agendador do WordPress.', 'ai-power'); ?>
                        </p>
                        <p><strong><?php _e('Opção 1: URL do WP-Cron (via HTTP)', 'ai-power'); ?></strong><br/>
                            <code><?php echo esc_html(site_url('wp-cron.php?doing_wp_cron')); ?></code>
                        </p>
                        <p class="description"><?php _e('Configure no cPanel/cron do servidor para rodar a cada 5 minutos, por exemplo:', 'ai-power'); ?></p>
                        <pre style="background:#f6f7f7;padding:8px;border:1px solid #ddd;">*/5 * * * * curl -s <?php echo esc_html(site_url('wp-cron.php?doing_wp_cron')); ?> >/dev/null 2>&1</pre>
                        <p><strong><?php _e('Opção 2: Execução PHP direta', 'ai-power'); ?></strong><br/>
                            <code><?php echo esc_html(ABSPATH . 'wp-cron.php'); ?></code>
                        </p>
                        <p class="description"><?php _e('Exemplo no cPanel/cron:', 'ai-power'); ?></p>
                        <pre style="background:#f6f7f7;padding:8px;border:1px solid #ddd;">*/5 * * * * /usr/bin/php -q <?php echo esc_html(ABSPATH . 'wp-cron.php'); ?> >/dev/null 2>&1</pre>
                    </td>
                </tr>
            </table>

            <h2><?php _e('Configurações de Log', 'ai-power'); ?></h2>
            <table class="form-table">
                <tr valign="top">
                    <th scope="row"><?php _e('Habilitar Logs de Debug', 'ai-power'); ?></th>
                    <td>
                        <?php $debug_enabled = (int) get_option('ci9aip_debug_log', 1) === 1; ?>
                        <label>
                            <input type="checkbox" name="ci9aip_debug_log" value="1" <?php checked($debug_enabled, true); ?> />
                            <?php _e('Ativar logs de debug no error_log e banco de dados', 'ai-power'); ?>
                        </label>
                        <p class="description">
                            <?php _e('Quando habilitado, o plugin registrará atividades detalhadas para debug. Logs aparecerão no error_log do servidor e na seção "Logs" do plugin.', 'ai-power'); ?>
                        </p>
                    </td>
                </tr>
                <tr valign="top">
                    <th scope="row"><?php _e('Logar Prompts Enviados', 'ai-power'); ?></th>
                    <td>
                        <?php $log_prompts = (int) get_option('ci9aip_log_prompts', 1) === 1; ?>
                        <label>
                            <input type="checkbox" name="ci9aip_log_prompts" value="1" <?php checked($log_prompts, true); ?> />
                            <?php _e('Registrar conteúdo dos prompts enviados para a OpenAI', 'ai-power'); ?>
                        </label>
                        <p class="description">
                            <?php _e('Útil para debug, mas pode gerar logs extensos. Requer "Logs de Debug" habilitado.', 'ai-power'); ?>
                        </p>
                    </td>
                </tr>
                <tr valign="top">
                    <th scope="row"><?php _e('Logar Respostas da IA', 'ai-power'); ?></th>
                    <td>
                        <?php $log_responses = (int) get_option('ci9aip_log_responses', 1) === 1; ?>
                        <label>
                            <input type="checkbox" name="ci9aip_log_responses" value="1" <?php checked($log_responses, true); ?> />
                            <?php _e('Registrar respostas completas recebidas da OpenAI', 'ai-power'); ?>
                        </label>
                        <p class="description">
                            <?php _e('Inclui conteúdo gerado pela IA. Útil para debug, mas pode gerar logs muito extensos. Requer "Logs de Debug" habilitado.', 'ai-power'); ?>
                        </p>
                    </td>
                </tr>


            </table>



            <?php submit_button(); ?>
        </form>
    </div>
    <?php
}
?>
