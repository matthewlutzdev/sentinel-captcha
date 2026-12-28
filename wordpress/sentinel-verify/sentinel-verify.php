<?php
/**
 * Plugin Name: Sentinel Verify
 * Description: Protects WordPress comment, login, registration, lost-password and Contact Form 7 forms with Sentinel. Shortcode: [sentinel action="contact"].
 * Version: 0.3.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * License: MIT
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** wp-config.php constants win over saved settings, so the secret can stay out of the database. */
function sentinel_verify_option( $key, $default = '' ) {
	$const = 'SENTINEL_' . strtoupper( $key );
	if ( defined( $const ) ) { return constant( $const ); }
	$o = get_option( 'sentinel_verify', array() );
	return isset( $o[ $key ] ) && '' !== $o[ $key ] ? $o[ $key ] : $default;
}
function sentinel_verify_api() { return untrailingslashit( sentinel_verify_option( 'api_url', 'https://api.sentinelcaptcha.com' ) ); }
function sentinel_verify_ready() { return sentinel_verify_option( 'site_key' ) && sentinel_verify_option( 'secret' ); }

function sentinel_verify_widget( $action ) {
	if ( ! sentinel_verify_ready() ) { return ''; }
	wp_enqueue_script( 'sentinel-widget', sentinel_verify_api() . '/v1/widget.js', array(), null, true );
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

add_filter( 'authenticate', function ( $user ) {
	// Only the interactive login form: XML-RPC, REST and application passwords have no widget to fill in.
	if ( ! isset( $_POST['log'], $_POST['pwd'] ) || ! isset( $GLOBALS['pagenow'] ) || 'wp-login.php' !== $GLOBALS['pagenow'] ) { return $user; }
	$ok = sentinel_verify_check( 'wp-login' );
	return is_wp_error( $ok ) ? $ok : $user;
}, 99 );
add_filter( 'registration_errors', function ( $errors ) { $ok = sentinel_verify_check( 'wp-register' ); if ( is_wp_error( $ok ) ) { $errors->add( 'sentinel_failed', $ok->get_error_message() ); } return $errors; } );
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

add_action( 'admin_menu', function () { add_options_page( 'Sentinel', 'Sentinel', 'manage_options', 'sentinel-verify', 'sentinel_verify_page' ); } );
add_action( 'admin_init', function () {
	register_setting( 'sentinel_verify', 'sentinel_verify', array( 'sanitize_callback' => function ( $in ) {
		$old = get_option( 'sentinel_verify', array() );
		return array(
			'site_key'  => sanitize_text_field( $in['site_key'] ?? '' ),
			'secret'    => ! empty( $in['secret'] ) ? sanitize_text_field( $in['secret'] ) : ( $old['secret'] ?? '' ),
			'api_url'   => esc_url_raw( $in['api_url'] ?? '' ),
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
		<tr><th><label for="au">API URL</label></th><td><input id="au" class="regular-text" name="sentinel_verify[api_url]" value="<?php echo esc_attr( sentinel_verify_option( 'api_url' ) ); ?>" placeholder="https://api.sentinelcaptcha.com"></td></tr>
		<tr><th><label for="fm">If Sentinel is unreachable</label></th><td><select id="fm" name="sentinel_verify[fail_mode]"><option value="closed">Block the form</option><option value="open" <?php selected( sentinel_verify_option( 'fail_mode' ), 'open' ); ?>>Let the form through</option></select></td></tr>
	</table><?php submit_button(); ?></form></div>
<?php }
