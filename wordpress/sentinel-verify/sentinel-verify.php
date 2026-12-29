<?php
/**
 * Plugin Name: Sentinel Verify
 * Description: Protects WordPress comment, login (including XML-RPC), registration, lost-password and Contact Form 7 forms with Sentinel. Shortcode: [sentinel action="contact"].
 * Version: 0.4.1
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Plugin URI: https://sentinelcaptcha.com/docs/wordpress
 * Author: Matthew Lutz
 * Author URI: https://matt-lutz.com
 * License: MIT
 * License URI: https://opensource.org/license/mit
 * Text Domain: sentinel-verify
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** wp-config.php constants win over saved settings, so the secret can stay out of the database. */
function sentinel_verify_option( $key, $default = '' ) {
	$const = 'SENTINEL_' . strtoupper( $key );
	if ( defined( $const ) ) { return constant( $const ); }
	$o = get_option( 'sentinel_verify', array() );
	return isset( $o[ $key ] ) && '' !== $o[ $key ] ? $o[ $key ] : $default;
}
/** Always https, whatever was saved or defined, because the secret is sent there. */
function sentinel_verify_api() {
	$url = trim( (string) sentinel_verify_option( 'api_url' ) );
	return preg_match( '#^https?://[^\s/]#i', $url ) ? untrailingslashit( preg_replace( '#^http://#i', 'https://', $url ) ) : 'https://api.sentinelcaptcha.com';
}
function sentinel_verify_ready() { return sentinel_verify_option( 'site_key' ) && sentinel_verify_option( 'secret' ); }

function sentinel_verify_widget( $action ) {
	if ( ! sentinel_verify_ready() ) { return ''; }
	wp_enqueue_script( 'sentinel-widget', sentinel_verify_api() . '/v1/widget.js', array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- the service sets how long browsers keep it.
	return '<div class="sentinel" style="margin:0 0 16px" data-size="flexible" data-sitekey="' . esc_attr( sentinel_verify_option( 'site_key' ) ) . '" data-action="' . esc_attr( $action ) . '"></div>';
}
/** @return true|WP_Error */
function sentinel_verify_check( $action ) {
	if ( ! sentinel_verify_ready() ) { return true; }
	$denied = new WP_Error( 'sentinel_failed', __( 'Please complete the verification and try again.', 'sentinel-verify' ) );
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the token is itself single-use and verified remotely.
	$token = isset( $_POST['sentinel-response'] ) ? sanitize_text_field( wp_unslash( $_POST['sentinel-response'] ) ) : '';
	if ( '' === $token ) { return $denied; }
	$res = wp_remote_post( sentinel_verify_api() . '/v1/siteverify', array(
		'timeout' => 5,
		'redirection' => 0, // the secret goes to this address and nowhere else
		'headers' => array( 'Content-Type' => 'application/json' ),
		'body'    => wp_json_encode( array( 'secret' => sentinel_verify_option( 'secret' ), 'response' => $token, 'action' => $action, 'idempotency_key' => wp_generate_uuid4() ) ),
	) );
	if ( is_wp_error( $res ) || wp_remote_retrieve_response_code( $res ) >= 500 ) {
		return 'open' === sentinel_verify_option( 'fail_mode', 'closed' ) ? true : $denied;
	}
	$body = json_decode( wp_remote_retrieve_body( $res ), true );
	return is_array( $body ) && isset( $body['success'] ) && true === $body['success'] ? true : $denied;
}

// Lets the owner verify the domain from the dashboard with one press. The site key is public.
add_action( 'wp_head', function () { if ( is_front_page() && sentinel_verify_option( 'site_key' ) ) { echo '<meta name="sentinel-verify" content="' . esc_attr( sentinel_verify_option( 'site_key' ) ) . '">' . "\n"; } } );
add_shortcode( 'sentinel', function ( $a ) { $a = shortcode_atts( array( 'action' => 'contact' ), $a ); return sentinel_verify_widget( $a['action'] ); } );
add_action( 'login_form', function () { echo sentinel_verify_widget( 'wp-login' ); } ); // phpcs:ignore WordPress.Security.EscapeOutput
add_action( 'register_form', function () { echo sentinel_verify_widget( 'wp-register' ); } ); // phpcs:ignore WordPress.Security.EscapeOutput
add_action( 'lostpassword_form', function () { echo sentinel_verify_widget( 'wp-lostpassword' ); } ); // phpcs:ignore WordPress.Security.EscapeOutput
add_filter( 'comment_form_submit_field', function ( $field ) { return ( is_user_logged_in() ? '' : sentinel_verify_widget( 'wp-comment' ) ) . $field; } );

// XML-RPC has no page to show the slider on, so an account's own password never works there. Otherwise a program could guess it there instead.
// Application passwords still work: WordPress makes them, and they're far too long to guess. A right and a wrong password get the same answer.
$GLOBALS['sentinel_verify_app_user'] = 0;
add_action( 'application_password_did_authenticate', function ( $user ) { $GLOBALS['sentinel_verify_app_user'] = $user->ID; } );
add_filter( 'authenticate', function ( $user ) {
	$by_app = $GLOBALS['sentinel_verify_app_user']; $GLOBALS['sentinel_verify_app_user'] = 0; // one request can hold many sign-ins
	if ( ! defined( 'XMLRPC_REQUEST' ) || ! XMLRPC_REQUEST || ! sentinel_verify_ready() ) { return $user; }
	if ( $user instanceof WP_User && $by_app === $user->ID ) { return $user; }
	return new WP_Error( 'sentinel_xmlrpc', __( 'Use an application password here. Your own password only works on the sign-in page.', 'sentinel-verify' ) );
}, 98 );
add_filter( 'authenticate', function ( $user ) {
	// The interactive sign-in form. XML-RPC is handled above, and REST only takes application passwords.
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- a public form of WordPress itself, and only whether a field is there matters.
	if ( ! isset( $_POST['log'], $_POST['pwd'] ) || ! isset( $GLOBALS['pagenow'] ) || 'wp-login.php' !== $GLOBALS['pagenow'] ) { return $user; }
	$ok = sentinel_verify_check( 'wp-login' );
	return is_wp_error( $ok ) ? $ok : $user;
}, 99 );
add_filter( 'registration_errors', function ( $errors ) { $ok = sentinel_verify_check( 'wp-register' ); if ( is_wp_error( $ok ) ) { $errors->add( 'sentinel_failed', $ok->get_error_message() ); } return $errors; } );
// phpcs:ignore WordPress.Security.NonceVerification.Missing -- as above.
add_action( 'lostpassword_post', function ( $errors ) { if ( ! isset( $_POST['user_login'] ) || is_user_logged_in() ) { return; } $ok = sentinel_verify_check( 'wp-lostpassword' ); if ( is_wp_error( $ok ) ) { $errors->add( 'sentinel_failed', $ok->get_error_message() ); } } );
add_filter( 'preprocess_comment', function ( $c ) {
	if ( is_user_logged_in() || ( ! empty( $c['comment_type'] ) && 'comment' !== $c['comment_type'] ) || defined( 'REST_REQUEST' ) ) { return $c; }
	$ok = sentinel_verify_check( 'wp-comment' );
	if ( is_wp_error( $ok ) ) { wp_die( esc_html( $ok->get_error_message() ), '', array( 'response' => 403, 'back_link' => true ) ); }
	return $c;
} );

// Contact Form 7: the slider goes above the send button, and the message is held back unless the check passes.
add_filter( 'wpcf7_form_elements', function ( $html ) {
	$w = sentinel_verify_widget( 'wp-contact' );
	if ( '' === $w || false !== strpos( $html, 'class="sentinel"' ) ) { return $html; }
	// A token works once. After anything but a missing field, the next try needs a new one.
	wp_add_inline_script( 'sentinel-widget', "document.addEventListener('wpcf7submit',function(e){if(/^(validation_failed|acceptance_missing)$/.test(e.detail.status))return;var s=e.target.querySelector('.sentinel');if(s&&window.sentinel)window.sentinel.reset(s.dataset.sentinelId)})" );
	$at = preg_match( '/(<p>\s*)?<(input|button)[^>]*wpcf7-submit/', $html, $m, PREG_OFFSET_CAPTURE ) ? $m[0][1] : strlen( $html );
	return substr( $html, 0, $at ) . $w . substr( $html, $at );
} );
add_filter( 'wpcf7_spam', function ( $spam, $submission = null ) {
	if ( $spam ) { return $spam; }
	$ok = sentinel_verify_check( 'wp-contact' );
	if ( ! is_wp_error( $ok ) ) { return false; }
	if ( $submission && method_exists( $submission, 'add_spam_log' ) ) { $submission->add_spam_log( array( 'agent' => 'sentinel', 'reason' => 'The Sentinel check was missing or did not pass.' ) ); }
	return true;
}, 9, 2 );
add_filter( 'wpcf7_display_message', function ( $message, $status ) { return 'spam' === $status && sentinel_verify_ready() ? __( 'Please slide to verify, then send again.', 'sentinel-verify' ) : $message; }, 10, 2 );

// Without both keys nothing is checked, so say so on every admin page until it's fixed.
add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$missing = array_filter( array( sentinel_verify_option( 'site_key' ) ? '' : __( 'site key', 'sentinel-verify' ), sentinel_verify_option( 'secret' ) ? '' : __( 'secret', 'sentinel-verify' ) ) );
	if ( $missing ) {
		/* translators: %s: what is missing, such as "site key and secret" */
		$text = sprintf( __( 'Your forms are not protected. Sentinel needs your %s, and lets every form through until it has them.', 'sentinel-verify' ), implode( __( ' and ', 'sentinel-verify' ), $missing ) );
		echo '<div class="notice notice-error"><p><strong>' . esc_html( $text ) . '</strong> <a href="' . esc_url( admin_url( 'options-general.php?page=sentinel-verify' ) ) . '">' . esc_html__( 'Finish setting up Sentinel', 'sentinel-verify' ) . '</a></p></div>';
	}
	$url = (string) sentinel_verify_option( 'api_url' );
	if ( '' !== $url && 0 !== stripos( $url, 'https://' ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html( sprintf( /* translators: %s: a web address */ __( 'Sentinel’s API address has to start with https://, so your secret is never sent unencrypted. %s is used instead.', 'sentinel-verify' ), sentinel_verify_api() ) ) . '</p></div>';
	}
} );

add_action( 'admin_menu', function () { add_options_page( 'Sentinel', 'Sentinel', 'manage_options', 'sentinel-verify', 'sentinel_verify_page' ); } );
add_action( 'admin_init', function () {
	register_setting( 'sentinel_verify', 'sentinel_verify', array( 'sanitize_callback' => function ( $in ) {
		$old = get_option( 'sentinel_verify', array() );
		$url = trim( (string) ( $in['api_url'] ?? '' ) );
		if ( '' !== $url && ( 0 !== stripos( $url, 'https://' ) || ! wp_http_validate_url( $url ) ) ) {
			add_settings_error( 'sentinel_verify', 'api_url', __( 'The API URL was not saved. It has to start with https://, so your secret is never sent unencrypted.', 'sentinel-verify' ) );
			$url = 0 === stripos( (string) ( $old['api_url'] ?? '' ), 'https://' ) ? $old['api_url'] : '';
		}
		return array(
			'site_key'  => sanitize_text_field( $in['site_key'] ?? '' ),
			'secret'    => ! empty( $in['secret'] ) ? sanitize_text_field( $in['secret'] ) : ( $old['secret'] ?? '' ),
			'api_url'   => esc_url_raw( $url, array( 'https' ) ),
			'fail_mode' => 'open' === ( $in['fail_mode'] ?? '' ) ? 'open' : 'closed',
		);
	} ) );
} );
function sentinel_verify_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; } ?>
	<div class="wrap"><h1>Sentinel</h1><form method="post" action="options.php"><?php settings_fields( 'sentinel_verify' ); ?>
	<table class="form-table">
		<tr><th><label for="sk">Site key</label></th><td><input id="sk" class="regular-text" name="sentinel_verify[site_key]" value="<?php echo esc_attr( sentinel_verify_option( 'site_key' ) ); ?>"></td></tr>
		<tr><th><label for="ss">Secret</label></th><td><input id="ss" type="password" autocomplete="off" class="regular-text" name="sentinel_verify[secret]" placeholder="<?php echo sentinel_verify_option( 'secret' ) ? 'Saved. Leave blank to keep it.' : ''; ?>"><p class="description">Or define SENTINEL_SECRET in wp-config.php.</p></td></tr>
		<tr><th><label for="au">API URL</label></th><td><input id="au" type="url" pattern="https://.+" class="regular-text" name="sentinel_verify[api_url]" value="<?php echo esc_attr( sentinel_verify_option( 'api_url' ) ); ?>" placeholder="https://api.sentinelcaptcha.com"></td></tr>
		<tr><th><label for="fm">If Sentinel is unreachable</label></th><td><select id="fm" name="sentinel_verify[fail_mode]"><option value="closed">Block the form</option><option value="open" <?php selected( sentinel_verify_option( 'fail_mode' ), 'open' ); ?>>Let the form through</option></select></td></tr>
	</table><?php submit_button(); ?></form></div>
<?php }
