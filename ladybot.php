<?php
/**
 * Plugin Name:       Ladybot
 * Plugin URI:        https://mention.report/crawlers/
 * Description:       Ladybot shows which AI and search crawlers read your site, live. Optional ladybug badge shows visitors who is reading. No cookies, no visitor tracking.
 * Version:           1.0.1
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Mention Group
 * Author URI:        https://mentiongroup.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ladybot
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CRAWLER_REPORT_VERSION', '1.0.1' );
define( 'CRAWLER_REPORT_HIT_URL', 'https://dpgtmyyjgoootvymkznz.supabase.co/rest/v1/rpc/crawler_hit_k' );
define( 'CRAWLER_REPORT_REGISTER_URL', 'https://dpgtmyyjgoootvymkznz.supabase.co/functions/v1/crawler-register' );
define( 'CRAWLER_REPORT_PUBLIC_KEY', 'sb_publishable_b4shv2DImQ9yZK4R6HgXhA_LkZWvc6u' ); // publishable; can only log known crawlers for a verified site key
define( 'CRAWLER_REPORT_WIDGET', 'https://mention.report/crawlers/widget.js?v=5' );

/** Known crawlers, matched against the user agent. Longest tokens first so the specific name wins. */
function crawler_report_bots() {
	return array( 'Applebot-Extended', 'meta-externalagent', 'meta-webindexer', 'Claude-SearchBot', 'Perplexity-User',
		'MistralAI-User', 'Google-Extended', 'OAI-SearchBot', 'PerplexityBot', 'DuckAssistBot', 'ChatGPT-User', 'Pinterestbot',
		'GoogleOther', 'Claude-User', 'Baiduspider', 'DuckDuckBot', 'LinkedInBot', 'SemrushBot', 'Bytespider', 'Twitterbot',
		'Discordbot', 'YandexBot', 'SeznamBot', 'AhrefsBot', 'Googlebot', 'ClaudeBot', 'Amazonbot', 'cohere-ai', 'Applebot',
		'redditbot', 'Slackbot', 'WhatsApp', 'Bravebot', 'MJ12bot', 'GPTBot', 'YouBot', 'bingbot', 'DotBot', 'CCBot', 'Yeti' );
}

function crawler_report_match( $ua ) {
	$ua = strtolower( (string) $ua );
	if ( '' === $ua ) {
		return null;
	}
	foreach ( crawler_report_bots() as $bot ) {
		if ( false !== strpos( $ua, strtolower( $bot ) ) ) {
			return $bot;
		}
	}
	return null;
}

function crawler_report_site() {
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	return preg_replace( '/^www\./', '', strtolower( (string) $host ) );
}

/** A private key, made once. It proves this install owns the site. */
function crawler_report_key() {
	$key = get_option( 'crawler_report_key' );
	if ( ! $key ) {
		$key = wp_generate_password( 48, false, false );
		update_option( 'crawler_report_key', $key, false );
	}
	return $key;
}
register_activation_hook( __FILE__, 'crawler_report_key' );

/** Serve the ownership file at /.well-known/crawler-report.txt (and ?crawler_report_verify=1 as a fallback). */
function crawler_report_verify_file() {
	$path = wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	$want = rtrim( $home, '/' ) . '/.well-known/crawler-report.txt';
	if ( $path === $want || isset( $_GET['crawler_report_verify'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! get_option( 'crawler_report_pending' ) ) {
			return; // Only answer during the few seconds of a Connect check, so the key never stays public.
		}
		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		echo 'crawler-report-key: ' . esc_html( crawler_report_key() );
		exit;
	}
}
add_action( 'init', 'crawler_report_verify_file', 0 );

/** Count a crawler visit. Non-blocking, never slows the page. */
function crawler_report_log() {
	if ( ! get_option( 'crawler_report_connected' ) || is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
		return;
	}
	$ua  = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
	$bot = crawler_report_match( $ua );
	if ( ! $bot ) {
		return;
	}
	wp_remote_post( CRAWLER_REPORT_HIT_URL, array(
		'blocking' => false,
		'timeout'  => 1,
		'headers'  => array( 'apikey' => CRAWLER_REPORT_PUBLIC_KEY, 'Content-Type' => 'application/json' ),
		'body'     => wp_json_encode( array( 'p_site' => crawler_report_site(), 'p_key' => crawler_report_key(), 'p_bot' => $bot ) ),
	) );
}
add_action( 'init', 'crawler_report_log', 1 );

/** Optional ladybug badge on the public site (off until the owner turns it on). */
function crawler_report_badge() {
	if ( get_option( 'crawler_report_connected' ) && get_option( 'crawler_report_badge' ) ) {
		wp_enqueue_script( 'crawler-report-badge', CRAWLER_REPORT_WIDGET, array(), null, array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
}
add_action( 'wp_enqueue_scripts', 'crawler_report_badge' );

function crawler_report_script_attr( $tag, $handle ) {
	if ( in_array( $handle, array( 'crawler-report-badge', 'crawler-report-card' ), true ) ) {
		$extra = 'crawler-report-card' === $handle ? ' data-mode="inline" data-target="crawler-report-card"' : '';
		$tag   = str_replace( ' src=', ' data-site="' . esc_attr( crawler_report_site() ) . '"' . $extra . ' src=', $tag );
	}
	return $tag;
}
add_filter( 'script_loader_tag', 'crawler_report_script_attr', 10, 2 );

/* ---------- Admin: Tools > Crawler Report ---------- */

function crawler_report_menu() {
	add_management_page( 'Ladybot', 'Ladybot', 'manage_options', 'ladybot', 'crawler_report_page' );
}
add_action( 'admin_menu', 'crawler_report_menu' );

function crawler_report_plugin_link( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'tools.php?page=ladybot' ) ) . '">Connect</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'crawler_report_plugin_link' );

function crawler_report_handle_post() {
	if ( ! isset( $_POST['crawler_report_action'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}
	check_admin_referer( 'crawler_report' );
	$action = sanitize_key( wp_unslash( $_POST['crawler_report_action'] ) );

	if ( 'connect' === $action ) {
		$email = isset( $_POST['crawler_report_email'] ) ? sanitize_email( wp_unslash( $_POST['crawler_report_email'] ) ) : '';
		update_option( 'crawler_report_pending', 1, false );
		$res = wp_remote_post( CRAWLER_REPORT_REGISTER_URL, array(
			'timeout' => 20,
			'headers' => array( 'Content-Type' => 'application/json' ),
			'body'    => wp_json_encode( array( 'site' => crawler_report_site(), 'key' => crawler_report_key(), 'email' => $email, 'platform' => 'wordpress' ) ),
		) );
		delete_option( 'crawler_report_pending' );
		$body = is_wp_error( $res ) ? null : json_decode( wp_remote_retrieve_body( $res ), true );
		if ( is_array( $body ) && ! empty( $body['ok'] ) ) {
			update_option( 'crawler_report_connected', 1, false );
			set_transient( 'crawler_report_notice', array( 'success', 'Connected. Crawler visits now count toward your card.' ), 60 );
		} else {
			$msg = is_wp_error( $res ) ? $res->get_error_message() : ( isset( $body['error'] ) ? $body['error'] : 'Could not connect.' );
			set_transient( 'crawler_report_notice', array( 'error', $msg ), 60 );
		}
	} elseif ( 'settings' === $action ) {
		update_option( 'crawler_report_badge', empty( $_POST['crawler_report_badge'] ) ? 0 : 1, false );
		set_transient( 'crawler_report_notice', array( 'success', 'Saved.' ), 60 );
	} elseif ( 'disconnect' === $action ) {
		delete_option( 'crawler_report_connected' );
		delete_option( 'crawler_report_badge' );
		delete_option( 'crawler_report_key' ); // a fresh key is made on the next Connect
		set_transient( 'crawler_report_notice', array( 'success', 'Disconnected. Nothing more is sent.' ), 60 );
	}
	wp_safe_redirect( admin_url( 'tools.php?page=ladybot' ) );
	exit;
}
add_action( 'admin_init', 'crawler_report_handle_post' );

function crawler_report_admin_assets( $hook ) {
	if ( 'tools_page_ladybot' === $hook && get_option( 'crawler_report_connected' ) ) {
		wp_enqueue_script( 'crawler-report-card', CRAWLER_REPORT_WIDGET, array(), null, array( 'in_footer' => true ) );
	}
}
add_action( 'admin_enqueue_scripts', 'crawler_report_admin_assets' );

function crawler_report_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$connected = (bool) get_option( 'crawler_report_connected' );
	$notice    = get_transient( 'crawler_report_notice' );
	delete_transient( 'crawler_report_notice' );
	$site = crawler_report_site();
	?>
	<div class="wrap">
		<h1>Ladybot</h1>
		<?php if ( $notice ) : ?>
			<div class="notice notice-<?php echo esc_attr( $notice[0] ); ?> is-dismissible"><p><?php echo esc_html( $notice[1] ); ?></p></div>
		<?php endif; ?>
		<p style="max-width:640px">AI assistants and search engines send crawlers to read your site before they answer questions about it. This plugin counts which crawlers visit, by the name they announce. It records nothing about your human visitors and sets no cookies.</p>

		<?php if ( ! $connected ) : ?>
			<h2>Connect <?php echo esc_html( $site ); ?></h2>
			<form method="post">
				<?php wp_nonce_field( 'crawler_report' ); ?>
				<input type="hidden" name="crawler_report_action" value="connect">
				<p><label for="crawler_report_email">Email (optional, for updates about The Crawler Report)</label><br>
				<input type="email" class="regular-text" id="crawler_report_email" name="crawler_report_email" value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>"></p>
				<p class="description" style="max-width:640px">Connecting sends your domain to mention.report and confirms you own it by checking a small file this plugin serves at /.well-known/crawler-report.txt. After that, each crawler visit sends only the crawler's name and the time.</p>
				<?php submit_button( 'Connect' ); ?>
			</form>
		<?php else : ?>
			<h2>Crawlers seen on <?php echo esc_html( $site ); ?></h2>
			<div id="crawler-report-card"></div>
			<form method="post" style="margin-top:20px">
				<?php wp_nonce_field( 'crawler_report' ); ?>
				<input type="hidden" name="crawler_report_action" value="settings">
				<label><input type="checkbox" name="crawler_report_badge" value="1" <?php checked( (bool) get_option( 'crawler_report_badge' ) ); ?>>
				Show the ladybug badge to visitors (bottom-right corner, links to The Crawler Report)</label>
				<?php submit_button( 'Save' ); ?>
			</form>
			<form method="post">
				<?php wp_nonce_field( 'crawler_report' ); ?>
				<input type="hidden" name="crawler_report_action" value="disconnect">
				<?php submit_button( 'Disconnect', 'secondary' ); ?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}
