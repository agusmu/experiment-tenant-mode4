<?php

/**
 * Plugin Name: Fleetr sign-in
 * Description: Sign in to this site from the Fleetr panel, with no password. Works only with the site's FLEETR_LOGIN_KEY setting (the panel writes it): without it, it does nothing.
 * Version: 1.0.0
 * Author: Fleetr
 * License: GPL-2.0-or-later
 *
 * The same file on every site. The panel signs a short ticket with the site's own private key; this
 * plugin checks it with the site's public key (FLEETR_LOGIN_KEY, in wp-config.php or the .env) and signs
 * in: the ticket is for this hostname, at most a minute old, and works once.
 *
 * Sign in: POST ticket=<ticket> to /wp-login.php?action=fleetr-login (a GET shows a page with a Sign in
 * button that does it, so a link scanner can't use the ticket up).
 */
defined('ABSPATH') || exit;

(static function (): void {
    $key = defined('FLEETR_LOGIN_KEY') ? FLEETR_LOGIN_KEY : (getenv('FLEETR_LOGIN_KEY') ?: ($_ENV['FLEETR_LOGIN_KEY'] ?? $_SERVER['FLEETR_LOGIN_KEY'] ?? ''));
    if (! is_string($key) || $key === '' || ! function_exists('sodium_crypto_sign_verify_detached')) {
        return;
    }

    add_action('login_form_fleetr-login', static function () use ($key): void {
        nocache_headers();
        header('Referrer-Policy: no-referrer');
        $refuse = static function (): void {
            wp_die(
                esc_html__('This sign-in link has expired. Sign in again from the panel.'),
                esc_html__('Sign in'),
                ['response' => 403, 'link_url' => wp_login_url(), 'link_text' => esc_html__('Log in')]
            );
        };
        $ticket = isset($_REQUEST['ticket']) && is_string($_REQUEST['ticket']) ? trim(wp_unslash($_REQUEST['ticket'])) : '';
        if ($ticket === '' || strlen($ticket) > 2048) {
            $refuse();
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            // A link: one button, so only a person signs in.
            login_header(__('Sign in'));
            echo '<form method="post" action="'.esc_url(site_url('wp-login.php?action=fleetr-login', 'login_post')).'">'
                .'<input type="hidden" name="ticket" value="'.esc_attr($ticket).'">'
                .'<p class="submit"><input type="submit" class="button button-primary button-large" value="'.esc_attr__('Log In').'"></p>'
                .'</form>';
            login_footer();
            exit;
        }

        $data = fleetr_login_check($ticket, $key);
        if ($data === null) {
            $refuse();
        }

        $user = fleetr_login_user($data['user'] ?? null);
        if (! $user) {
            $refuse();
        }

        wp_set_current_user($user->ID);
        wp_set_auth_cookie($user->ID, false, is_ssl());
        do_action('wp_login', $user->user_login, $user);

        $to = isset($data['to']) && is_string($data['to']) && preg_match('#^/(?!/)[^\s\\\\]*$#', $data['to']) ? $data['to'] : null;
        $admin = is_multisite() && is_super_admin($user->ID) && is_main_site() ? network_admin_url() : admin_url();
        wp_safe_redirect($to !== null ? home_url($to) : $admin);
        exit;
    });
})();

/**
 * The ticket's data when it is good: signed with this site's key, for this hostname, not expired, not
 * used before. Null otherwise.
 *
 * @return ?array{host: string, id: string, exp: int, user?: string, to?: string}
 */
function fleetr_login_check(string $ticket, string $key): ?array
{
    $public = base64_decode($key, true);
    $parts = explode('.', $ticket);
    if ($public === false || strlen($public) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES || count($parts) !== 2) {
        return null;
    }
    $b64 = static fn (string $s) => base64_decode(strtr($s, '-_', '+/'), true);
    $signature = $b64($parts[1]);
    if ($signature === false || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES) {
        return null;
    }
    try {
        if (! sodium_crypto_sign_verify_detached($signature, $parts[0], $public)) {
            return null;
        }
    } catch (SodiumException $e) {
        return null;
    }
    $data = json_decode((string) $b64($parts[0]), true);
    if (! is_array($data) || ! isset($data['host'], $data['id'], $data['exp']) || ! is_string($data['host']) || ! is_string($data['id']) || ! is_int($data['exp'])) {
        return null;
    }
    $host = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
    $now = time();
    if (! hash_equals($data['host'], $host) || $data['exp'] < $now || $data['exp'] > $now + 300 || ! preg_match('/^[A-Za-z0-9_-]{16,64}$/', $data['id'])) {
        return null;
    }

    // Once: its id is kept until well after it expires (one row; a second insert of the same id adds none).
    global $wpdb;
    $name = 'fleetr_login_'.$data['id'];
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s AND option_value < %d", $wpdb->esc_like('fleetr_login_').'%', $now - 600));
    $added = $wpdb->query($wpdb->prepare("INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %d, 'no')", $name, $now));
    if ($added !== 1) {
        return null;
    }

    return $data;
}

/** The ticket's user (by login or email; never another one), else the first administrator (a network: the first super admin). */
function fleetr_login_user(?string $who): ?WP_User
{
    if (is_string($who) && $who !== '') {
        $user = get_user_by('login', $who) ?: (is_email($who) ? get_user_by('email', $who) : false);
        if (! $user || (is_multisite() && ! is_super_admin($user->ID) && ! is_user_member_of_blog($user->ID))) {
            return null;
        }

        return $user;
    }
    if (is_multisite()) {
        $ids = [];
        foreach (get_super_admins() as $login) {
            $u = get_user_by('login', $login);
            if ($u) {
                $ids[] = $u->ID;
            }
        }
        if ($ids !== []) {
            return get_user_by('id', min($ids)) ?: null;
        }
    }
    $admins = get_users(['role' => 'administrator', 'orderby' => 'ID', 'order' => 'ASC', 'number' => 1]);

    return $admins[0] ?? null;
}
