<?php
/**
 * Plugin Name:       CryptoPayr Exchange
 * Plugin URI:        https://cryptopayr.com/docs-exchange
 * Description:        Add a white-label, no-account crypto exchange (swap) widget to any WordPress page with a shortcode or block. Fully themeable, and your referral wallet earns 50% of the fee on every swap.
 * Version:           1.0.0
 * Requires at least: 5.0
 * Requires PHP:      7.2
 * Author:            CryptoPayr
 * Author URI:        https://cryptopayr.com
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       cryptopayr-exchange
 *
 * The widget itself is a style-isolated iframe served from your CryptoPayr host;
 * this plugin only stores your preferences and drops the widget markup on the
 * page. No API key required — swaps are public/keyless. Set a referral wallet to
 * earn a commission on every swap placed through your site.
 */

if (!defined('ABSPATH')) {
    exit;
}

define('CPX_VERSION', '1.0.0');
define('CPX_OPTION', 'cryptopayr_exchange');

/** Settings (with sensible defaults). */
function cpx_defaults()
{
    return [
        'base_url'          => 'https://cryptopayr.com',
        'referral_wallet'   => '',
        'referral_to'       => '',
        'referral_network'  => '',
        'theme'             => 'auto',   // light | dark | auto
        'accent'            => '#08a05a',
        'default_from'      => 'BTC',
        'default_to'        => 'ETH',
        'default_amount'    => '',
        'rate_type'         => 'float',  // float | fixed
        'lock_coins'        => 0,
        'width'             => '',       // blank = 100%
        'height'            => '560',
    ];
}

function cpx_opts()
{
    $o = get_option(CPX_OPTION, []);
    if (!is_array($o)) {
        $o = [];
    }
    return array_merge(cpx_defaults(), $o);
}

/** Sanitize the settings form. */
function cpx_sanitize($input)
{
    $d   = cpx_defaults();
    $out = cpx_opts();
    $up  = static function ($v) { return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $v)); };

    $out['base_url']         = esc_url_raw(rtrim(trim((string) ($input['base_url'] ?? $d['base_url'])), '/')) ?: $d['base_url'];
    $out['referral_wallet']  = trim(sanitize_text_field($input['referral_wallet'] ?? ''));
    $out['referral_to']      = $up($input['referral_to'] ?? '');
    $out['referral_network'] = $up($input['referral_network'] ?? '');
    $out['theme']            = in_array(($input['theme'] ?? ''), ['light', 'dark', 'auto'], true) ? $input['theme'] : 'auto';
    $out['accent']           = preg_match('/^#?[0-9a-fA-F]{6}$/', (string) ($input['accent'] ?? '')) ? ('#' . ltrim((string) $input['accent'], '#')) : $d['accent'];
    $out['default_from']     = $up($input['default_from'] ?? $d['default_from']) ?: $d['default_from'];
    $out['default_to']       = $up($input['default_to'] ?? $d['default_to']) ?: $d['default_to'];
    $out['default_amount']   = is_numeric($input['default_amount'] ?? null) ? (string) floatval($input['default_amount']) : '';
    $out['rate_type']        = ($input['rate_type'] ?? '') === 'fixed' ? 'fixed' : 'float';
    $out['lock_coins']       = empty($input['lock_coins']) ? 0 : 1;
    $out['width']            = preg_replace('/[^0-9%px]/', '', (string) ($input['width'] ?? ''));
    $out['height']           = (string) max(200, min(2000, (int) ($input['height'] ?? 560)));

    return $out;
}

add_action('admin_init', function () {
    register_setting(CPX_OPTION . '_group', CPX_OPTION, 'cpx_sanitize');
});

/** Admin menu + settings page. */
add_action('admin_menu', function () {
    add_options_page(
        __('CryptoPayr Exchange', 'cryptopayr-exchange'),
        __('CryptoPayr Exchange', 'cryptopayr-exchange'),
        'manage_options',
        'cryptopayr-exchange',
        'cpx_settings_page'
    );
});

add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {
    $url = admin_url('options-general.php?page=cryptopayr-exchange');
    array_unshift($links, '<a href="' . esc_url($url) . '">' . esc_html__('Settings', 'cryptopayr-exchange') . '</a>');
    return $links;
});

function cpx_settings_page()
{
    if (!current_user_can('manage_options')) {
        return;
    }
    $o = cpx_opts();
    $coins = ['BTC', 'ETH', 'USDT', 'USDC', 'LTC', 'BNB', 'SOL', 'TRX', 'DOGE'];
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('CryptoPayr Exchange', 'cryptopayr-exchange'); ?></h1>
        <p><?php esc_html_e('Add the swap widget with the shortcode', 'cryptopayr-exchange'); ?>
            <code>[cryptopayr_exchange]</code>
            <?php esc_html_e('or the “CryptoPayr Exchange” block. Any shortcode attribute overrides the defaults below.', 'cryptopayr-exchange'); ?></p>

        <div style="display:flex;gap:30px;flex-wrap:wrap;align-items:flex-start">
            <form method="post" action="options.php" style="flex:1;min-width:420px">
                <?php settings_fields(CPX_OPTION . '_group'); ?>
                <table class="form-table" role="presentation">
                    <tr><th><label><?php esc_html_e('Referral wallet', 'cryptopayr-exchange'); ?></label></th>
                        <td><input type="text" class="regular-text" name="<?php echo CPX_OPTION; ?>[referral_wallet]" value="<?php echo esc_attr($o['referral_wallet']); ?>" placeholder="0x… / bc1… / T…">
                        <p class="description"><?php esc_html_e('Earns 50% of the swap fee. Set the coin + network you want paid out below.', 'cryptopayr-exchange'); ?></p></td></tr>
                    <tr><th><label><?php esc_html_e('Referral payout coin', 'cryptopayr-exchange'); ?></label></th>
                        <td><input type="text" name="<?php echo CPX_OPTION; ?>[referral_to]" value="<?php echo esc_attr($o['referral_to']); ?>" placeholder="USDT" style="width:120px">
                        &nbsp;<?php esc_html_e('network', 'cryptopayr-exchange'); ?>
                        <input type="text" name="<?php echo CPX_OPTION; ?>[referral_network]" value="<?php echo esc_attr($o['referral_network']); ?>" placeholder="TRON" style="width:120px"></td></tr>
                    <tr><th><label><?php esc_html_e('Theme', 'cryptopayr-exchange'); ?></label></th>
                        <td><select name="<?php echo CPX_OPTION; ?>[theme]">
                            <?php foreach (['auto', 'light', 'dark'] as $t): ?>
                                <option value="<?php echo esc_attr($t); ?>" <?php selected($o['theme'], $t); ?>><?php echo esc_html(ucfirst($t)); ?></option>
                            <?php endforeach; ?>
                        </select></td></tr>
                    <tr><th><label><?php esc_html_e('Accent colour', 'cryptopayr-exchange'); ?></label></th>
                        <td><input type="color" name="<?php echo CPX_OPTION; ?>[accent]" value="<?php echo esc_attr($o['accent']); ?>"></td></tr>
                    <tr><th><label><?php esc_html_e('Default coins', 'cryptopayr-exchange'); ?></label></th>
                        <td>
                            <select name="<?php echo CPX_OPTION; ?>[default_from]"><?php foreach ($coins as $c): ?><option value="<?php echo esc_attr($c); ?>" <?php selected($o['default_from'], $c); ?>><?php echo esc_html($c); ?></option><?php endforeach; ?></select>
                            &rarr;
                            <select name="<?php echo CPX_OPTION; ?>[default_to]"><?php foreach ($coins as $c): ?><option value="<?php echo esc_attr($c); ?>" <?php selected($o['default_to'], $c); ?>><?php echo esc_html($c); ?></option><?php endforeach; ?></select>
                            &nbsp;<?php esc_html_e('amount', 'cryptopayr-exchange'); ?>
                            <input type="text" name="<?php echo CPX_OPTION; ?>[default_amount]" value="<?php echo esc_attr($o['default_amount']); ?>" placeholder="0.01" style="width:90px">
                        </td></tr>
                    <tr><th><label><?php esc_html_e('Rate type', 'cryptopayr-exchange'); ?></label></th>
                        <td><select name="<?php echo CPX_OPTION; ?>[rate_type]">
                            <option value="float" <?php selected($o['rate_type'], 'float'); ?>><?php esc_html_e('Float', 'cryptopayr-exchange'); ?></option>
                            <option value="fixed" <?php selected($o['rate_type'], 'fixed'); ?>><?php esc_html_e('Fixed', 'cryptopayr-exchange'); ?></option>
                        </select>
                        &nbsp;<label><input type="checkbox" name="<?php echo CPX_OPTION; ?>[lock_coins]" value="1" <?php checked($o['lock_coins'], 1); ?>> <?php esc_html_e('Lock coin selection', 'cryptopayr-exchange'); ?></label></td></tr>
                    <tr><th><label><?php esc_html_e('Size', 'cryptopayr-exchange'); ?></label></th>
                        <td><?php esc_html_e('width', 'cryptopayr-exchange'); ?>
                            <input type="text" name="<?php echo CPX_OPTION; ?>[width]" value="<?php echo esc_attr($o['width']); ?>" placeholder="100%" style="width:90px">
                            &nbsp;<?php esc_html_e('height', 'cryptopayr-exchange'); ?>
                            <input type="number" name="<?php echo CPX_OPTION; ?>[height]" value="<?php echo esc_attr($o['height']); ?>" style="width:90px"> px
                            <p class="description"><?php esc_html_e('Height auto-adjusts to the widget; this is the starting height.', 'cryptopayr-exchange'); ?></p></td></tr>
                    <tr><th><label><?php esc_html_e('Widget host', 'cryptopayr-exchange'); ?></label></th>
                        <td><input type="url" class="regular-text" name="<?php echo CPX_OPTION; ?>[base_url]" value="<?php echo esc_attr($o['base_url']); ?>">
                        <p class="description"><?php esc_html_e('Your CryptoPayr host. Leave as-is unless you self-host.', 'cryptopayr-exchange'); ?></p></td></tr>
                </table>
                <?php submit_button(); ?>
            </form>

            <div style="flex:1;min-width:340px">
                <h2><?php esc_html_e('Live preview', 'cryptopayr-exchange'); ?></h2>
                <?php echo cpx_render(); // already-escaped markup ?>
            </div>
        </div>
    </div>
    <?php
}

/** Enqueue the widget SDK from the configured host. */
function cpx_enqueue()
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $base = cpx_opts()['base_url'];
    wp_enqueue_script('cryptopayr-exchange', trailingslashit($base) . 'js/exchange-widget.js', [], CPX_VERSION, true);
}

/**
 * Render the widget markup. The SDK auto-mounts any element carrying
 * data-cryptopayr-exchange, so we just emit an escaped, data-attributed div.
 */
function cpx_render($atts = [])
{
    $o = cpx_opts();
    $a = shortcode_atts([
        'referral'         => $o['referral_wallet'],
        'referral_to'      => $o['referral_to'],
        'referral_network' => $o['referral_network'],
        'theme'            => $o['theme'],
        'accent'           => $o['accent'],
        'from'             => $o['default_from'],
        'to'               => $o['default_to'],
        'amount'           => $o['default_amount'],
        'rate_type'        => $o['rate_type'],
        'lock'             => $o['lock_coins'] ? 'true' : '',
        'width'            => $o['width'],
        'height'           => $o['height'],
    ], $atts, 'cryptopayr_exchange');

    cpx_enqueue();

    // Map option keys → the data-* attributes the SDK reads (dataset camelCase).
    $map = [
        'referral' => 'referral-wallet', 'referral_to' => 'referral-to', 'referral_network' => 'referral-network',
        'theme' => 'theme', 'accent' => 'accent', 'from' => 'from', 'to' => 'to',
        'amount' => 'amount', 'rate_type' => 'rate-type', 'lock' => 'lock-coins',
        'width' => 'width', 'height' => 'height',
    ];
    $data = '';
    foreach ($map as $k => $attr) {
        if (isset($a[$k]) && $a[$k] !== '' && $a[$k] !== null) {
            $data .= ' data-' . $attr . '="' . esc_attr($a[$k]) . '"';
        }
    }
    return '<div class="cryptopayr-exchange" data-cryptopayr-exchange' . $data . '></div>';
}

add_shortcode('cryptopayr_exchange', 'cpx_render');

/** Gutenberg block (dynamic; renders via the same callback). */
add_action('init', function () {
    if (!function_exists('register_block_type')) {
        return;
    }
    register_block_type('cryptopayr/exchange', [
        'api_version'     => 2,
        'render_callback' => function () { return cpx_render(); },
    ]);

    if (function_exists('wp_register_script')) {
        wp_register_script('cryptopayr-exchange-block', '', ['wp-blocks', 'wp-element'], CPX_VERSION, true);
        wp_add_inline_script('cryptopayr-exchange-block',
            "(function(b,e){if(!b||!e)return;b.registerBlockType('cryptopayr/exchange',{" .
            "title:'CryptoPayr Exchange',icon:'update',category:'widgets'," .
            "edit:function(){return e.createElement('div',{style:{padding:'18px',border:'1px dashed #08a05a',borderRadius:'10px',textAlign:'center',color:'#0a9d5a',fontWeight:600}},'CryptoPayr Exchange widget — configured under Settings → CryptoPayr Exchange');}," .
            "save:function(){return null;}});})(window.wp&&wp.blocks,window.wp&&wp.element);"
        );
        add_action('enqueue_block_editor_assets', function () { wp_enqueue_script('cryptopayr-exchange-block'); });
    }
});
