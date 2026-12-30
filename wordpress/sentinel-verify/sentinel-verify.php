<?php
/**
 * Plugin Name: Sentinel Verify
 * Description: Protects WordPress comment, login (including XML-RPC), registration and lost-password forms, Contact Form 7, WPForms, Fluent Forms, Forminator, and WooCommerce accounts and payments with Sentinel. Shortcode: [sentinel action="contact"].
 * Version: 0.8.0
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

/** WooCommerce and each form plugin can be left out, for a theme whose own form has no place for the slider. */
function sentinel_verify_covers( $what ) { return sentinel_verify_ready() && 'off' !== sentinel_verify_option( $what, 'on' ); }

function sentinel_verify_widget( $action ) {
	if ( ! sentinel_verify_ready() ) { return ''; }
	wp_enqueue_script( 'sentinel-widget', sentinel_verify_api() . '/v1/widget.js', array(), null, true ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- the service sets how long browsers keep it.
	return '<div class="sentinel" style="margin:0 0 16px" data-size="flexible" data-sitekey="' . esc_attr( sentinel_verify_option( 'site_key' ) ) . '" data-action="' . esc_attr( $action ) . '"></div>';
}
/** @return true|WP_Error */
function sentinel_verify_check( $action, $token = null ) {
	if ( ! sentinel_verify_ready() ) { return true; }
	$denied = new WP_Error( 'sentinel_failed', __( 'Please complete the verification and try again.', 'sentinel-verify' ) );
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the token is itself single-use and verified remotely.
	if ( null === $token ) { $token = isset( $_POST['sentinel-response'] ) && is_string( $_POST['sentinel-response'] ) ? sanitize_text_field( wp_unslash( $_POST['sentinel-response'] ) ) : ''; }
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
add_action( 'lostpassword_post', function ( $errors ) { if ( ! isset( $_POST['user_login'] ) || is_user_logged_in() || ( isset( $_POST['wc_reset_password'] ) && ! ( isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'] ) && ! sentinel_verify_covers( 'woocommerce' ) ) ) { return; } $ok = sentinel_verify_check( 'wp-lostpassword' ); if ( is_wp_error( $ok ) ) { $errors->add( 'sentinel_failed', $ok->get_error_message() ); } } );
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

// WPForms: the slider goes above the send button. It's only asked about once everything else is filled in right, because a token works once.
add_action( 'wpforms_display_submit_before', function () {
	if ( ! sentinel_verify_covers( 'wpforms' ) ) { return; }
	echo sentinel_verify_widget( 'wp-contact' ); // phpcs:ignore WordPress.Security.EscapeOutput
	wp_add_inline_script( 'sentinel-widget', "window.jQuery&&jQuery(document).on('wpformsAjaxSubmitFailed wpformsAjaxSubmitError',function(e,j){if(j&&j.data&&j.data.errors&&j.data.errors.field)return;var s=e.target.querySelector&&e.target.querySelector('.sentinel');if(s&&window.sentinel)window.sentinel.reset(s.dataset.sentinelId)})" );
} );
add_filter( 'wpforms_process_initial_errors', function ( $errors, $form ) {
	if ( ! sentinel_verify_covers( 'wpforms' ) || ! isset( $form['id'] ) || ! empty( $errors[ $form['id'] ] ) ) { return $errors; }
	$ok = sentinel_verify_check( 'wp-contact' );
	if ( is_wp_error( $ok ) ) { $errors[ $form['id'] ]['footer'] = esc_html( $ok->get_error_message() ); }
	return $errors;
}, 99, 2 );

// Fluent Forms: sends its fields packed into one, so the token is unpacked here. Conversational forms have no page to put the slider on and are left out.
function sentinel_verify_fluent( $form ) { return sentinel_verify_covers( 'fluentform' ) && ! ( isset( $form->id ) && is_callable( array( 'FluentForm\App\Helpers\Helper', 'isConversionForm' ) ) && FluentForm\App\Helpers\Helper::isConversionForm( $form->id ) ); }
foreach ( array( 'fluentform/render_item_submit_button', 'fluentform/render_item_step_end' ) as $sentinel_hook ) {
	add_action( $sentinel_hook, function ( $item, $form ) {
		if ( ! sentinel_verify_fluent( $form ) ) { return; }
		echo sentinel_verify_widget( 'wp-contact' ); // phpcs:ignore WordPress.Security.EscapeOutput
		wp_add_inline_script( 'sentinel-widget', "window.jQuery&&jQuery(document).on('fluentform_submission_failed',function(e,d){var x=d&&d.response,j=x&&(x.responseJSON||x),r=j&&j.errors;if(r&&typeof r==='object'&&!r.sentinel_failed)return;var f=d&&d.form&&(d.form[0]||d.form)||e.target,s=f.querySelector&&f.querySelector('.sentinel');if(s&&window.sentinel)window.sentinel.reset(s.dataset.sentinelId)})" );
	}, 5, 2 );
}
add_filter( 'fluentform/validation_errors', function ( $errors, $data, $form ) {
	if ( ! empty( $errors ) || ! sentinel_verify_fluent( $form ) ) { return $errors; }
	$sent = array();
	// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- only the token is used, and it's cleaned below.
	if ( isset( $_POST['data'] ) && is_string( $_POST['data'] ) ) { parse_str( wp_unslash( $_POST['data'] ), $sent ); }
	$ok = sentinel_verify_check( 'wp-contact', isset( $sent['sentinel-response'] ) && is_string( $sent['sentinel-response'] ) ? sanitize_text_field( $sent['sentinel-response'] ) : '' );
	return is_wp_error( $ok ) ? array( 'sentinel_failed' => array( $ok->get_error_message() ) ) : $errors;
}, 99, 3 );

// Forminator: its forms, not its polls and quizzes. It can ask for errors more than once in a request, and a token works once, so the answer is kept.
$GLOBALS['sentinel_verify_forminator'] = array( 'type' => '', 'said' => null );
add_action( 'forminator_before_form_render', function ( $id, $type ) { $GLOBALS['sentinel_verify_forminator']['type'] = $type; }, 10, 2 );
add_filter( 'forminator_render_button_markup', function ( $html ) {
	if ( 'custom-form' !== $GLOBALS['sentinel_verify_forminator']['type'] || ! sentinel_verify_covers( 'forminator' ) ) { return $html; }
	$w = sentinel_verify_widget( 'wp-contact' );
	wp_add_inline_script( 'sentinel-widget', "window.jQuery&&jQuery(document).on('forminator:form:submit:failed',function(e){var s=e.target.querySelector&&e.target.querySelector('.sentinel');if(s&&window.sentinel)window.sentinel.reset(s.dataset.sentinelId)})" );
	return $w . $html;
} );
add_filter( 'forminator_custom_form_submit_errors', function ( $errors ) {
	if ( ! empty( $errors ) || ! sentinel_verify_covers( 'forminator' ) ) { return $errors; }
	if ( null === $GLOBALS['sentinel_verify_forminator']['said'] ) { $GLOBALS['sentinel_verify_forminator']['said'] = sentinel_verify_check( 'wp-contact' ); }
	$ok = $GLOBALS['sentinel_verify_forminator']['said'];
	return is_wp_error( $ok ) ? array( array( 'sentinel_failed' => $ok->get_error_message() ) ) : $errors;
}, 99 );

// Otherwise it only says that something in the form is wrong.
add_filter( 'forminator_custom_form_invalid_form_message', function ( $message ) { return is_wp_error( $GLOBALS['sentinel_verify_forminator']['said'] ) ? $GLOBALS['sentinel_verify_forminator']['said']->get_error_message() : $message; } );

// Ninja Forms: draws its form in the browser and sends it packed into one, so the slider is put in once the button is there and its token goes along separately.
add_action( 'ninja_forms_enqueue_scripts', function () {
	static $done = false;
	if ( $done || ! sentinel_verify_covers( 'ninjaforms' ) ) { return; }
	$done = true;
	sentinel_verify_widget( 'wp-contact' ); // only for its script
	wp_add_inline_script( 'nf-front-end', '(function(o){var box={},ids={};function show(){if(!window.sentinel)return;document.querySelectorAll(".nf-form-cont").forEach(function(c){var m=/^nf-form-(\\w+)-cont$/.exec(c.id),b=c.querySelector(".submit-container"),k=m&&m[1];if(!k||!b||(box[k]&&box[k].isConnected))return;b=b.closest("nf-field")||b;var d=box[k]=document.createElement("div");d.style.margin="0 0 16px";b.parentNode.insertBefore(d,b);ids[k]=window.sentinel.render(d,o)})}'
		. 'new MutationObserver(show).observe(document.documentElement,{childList:true,subtree:true});addEventListener("sentinel:ready",show);show();'
		. 'jQuery.ajaxPrefilter(function(s){if(typeof s.data!=="string"||s.data.indexOf("action=nf_ajax_submit")<0)return;try{var k=String(JSON.parse(new URLSearchParams(s.data).get("formData")).id),t=ids[k]&&window.sentinel.getResponse(ids[k]);if(t)s.data+="&sentinel-response="+encodeURIComponent(t)}catch(e){}});'
		// A page that was open for long gets a new code from WordPress first and sends again by itself. The slide isn't used up by then.
		. 'jQuery(document).on("nfFormSubmitResponse",function(e,d){var x=d&&d.response&&d.response.errors;if(d&&ids[d.id]&&!(x&&x.nonce))window.sentinel.reset(ids[d.id])})'
		. '})(' . wp_json_encode( array( 'sitekey' => sentinel_verify_option( 'site_key' ), 'action' => 'wp-contact', 'size' => 'flexible', 'fieldName' => false ) ) . ')' );
} );
add_filter( 'ninja_forms_submit_data', function ( $data ) {
	if ( ! sentinel_verify_covers( 'ninjaforms' ) ) { return $data; }
	$ok = sentinel_verify_check( 'wp-contact' );
	if ( is_wp_error( $ok ) ) { wp_send_json( array( 'data' => (object) array(), 'errors' => array( 'form' => array( 'sentinel_failed' => esc_html( $ok->get_error_message() ) ) ), 'debug' => array() ) ); }
	return $data;
}, 1 );

// WooCommerce: signing in, registering and lost password on the account page, and signing in at the checkout. Paying is further down.
foreach ( array( 'woocommerce_login_form' => 'wp-login', 'woocommerce_register_form' => 'wp-register', 'woocommerce_lostpassword_form' => 'wp-lostpassword' ) as $sentinel_hook => $sentinel_action ) {
	add_action( $sentinel_hook, function () use ( $sentinel_action ) { if ( sentinel_verify_covers( 'woocommerce' ) ) { echo sentinel_verify_widget( $sentinel_action ); } } ); // phpcs:ignore WordPress.Security.EscapeOutput
}
unset( $sentinel_hook, $sentinel_action );
function sentinel_verify_woo( $errors, $action ) {
	if ( ! sentinel_verify_covers( 'woocommerce' ) || ! is_wp_error( $errors ) || $errors->has_errors() ) { return $errors; }
	$ok = sentinel_verify_check( $action );
	if ( is_wp_error( $ok ) ) { $errors->add( 'sentinel_failed', $ok->get_error_message() ); }
	return $errors;
}
add_filter( 'woocommerce_process_login_errors', function ( $errors ) { return sentinel_verify_woo( $errors, 'wp-login' ); }, 99 );
add_filter( 'woocommerce_process_registration_errors', function ( $errors ) { return sentinel_verify_woo( $errors, 'wp-register' ); }, 99 );

// WooCommerce payments, off until the owner turns them on. Stolen cards are tried wherever a payment starts, so all of these ask:
// both kinds of checkout, paying for an existing order, and saving a card. Each try with a card needs a new slide.
function sentinel_verify_pays() { return sentinel_verify_ready() && 'on' === sentinel_verify_option( 'checkout', 'off' ); }
function sentinel_verify_pay_box() { if ( sentinel_verify_pays() ) { echo sentinel_verify_widget( 'wp-checkout' ); } } // phpcs:ignore WordPress.Security.EscapeOutput
// Between the order and the payment box: both of those are replaced while someone types their address, and this isn't.
add_action( 'woocommerce_checkout_order_review', function () {
	if ( ! sentinel_verify_pays() ) { return; }
	sentinel_verify_pay_box();
	wp_add_inline_script( 'sentinel-widget', "window.jQuery&&jQuery(document.body).on('checkout_error',function(){var s=document.querySelector('form.checkout .sentinel');if(s&&window.sentinel)window.sentinel.reset(s.dataset.sentinelId)})" );
}, 15 );
add_action( 'woocommerce_pay_order_before_submit', 'sentinel_verify_pay_box' );
add_action( 'woocommerce_add_payment_method_form_bottom', 'sentinel_verify_pay_box' );
// Asked last, and only when the rest is right, because a token works once.
add_action( 'woocommerce_after_checkout_validation', function ( $data, $errors ) {
	if ( ! sentinel_verify_pays() || $errors->has_errors() || wc_notice_count( 'error' ) ) { return; }
	$ok = sentinel_verify_check( 'wp-checkout' );
	if ( is_wp_error( $ok ) ) { $errors->add( 'sentinel_failed', $ok->get_error_message() ); }
}, 999, 2 );
add_action( 'woocommerce_before_pay_action', function () {
	if ( ! sentinel_verify_pays() ) { return; }
	$ok = sentinel_verify_check( 'wp-checkout' );
	if ( is_wp_error( $ok ) ) { wc_add_notice( $ok->get_error_message(), 'error' ); wp_safe_redirect( wc_get_raw_referer() ? wc_get_raw_referer() : wc_get_checkout_url() ); exit; }
}, 1 );
add_filter( 'woocommerce_add_payment_method_form_is_valid', function ( $valid ) {
	if ( ! $valid || ! sentinel_verify_pays() ) { return $valid; }
	$ok = sentinel_verify_check( 'wp-checkout' );
	if ( is_wp_error( $ok ) ) { wc_add_notice( $ok->get_error_message(), 'error' ); return false; }
	return true;
}, 99 );
// The checkout block pays through WooCommerce's own API. Programs call that directly, so it's checked there, in a batch too.
// WooCommerce drops fields it doesn't know, so it has to hear about ours first.
add_action( 'woocommerce_blocks_loaded', function () {
	if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) { return; }
	woocommerce_store_api_register_endpoint_data( array(
		'endpoint'        => 'checkout',
		'namespace'       => 'sentinel-verify',
		'schema_callback' => function () { return array( 'token' => array( 'description' => 'The result of the slider.', 'type' => 'string', 'context' => array(), 'default' => '' ) ); },
		'schema_type'     => ARRAY_A,
	) );
} );
add_filter( 'rest_request_before_callbacks', function ( $response, $handler, $request ) {
	if ( is_wp_error( $response ) || 'POST' !== $request->get_method() || ! preg_match( '#^/wc/store(/v\d+)?/checkout(/|$)#i', $request->get_route() ) || ! sentinel_verify_pays() ) { return $response; }
	$ext = $request->get_param( 'extensions' ); $token = is_array( $ext ) && isset( $ext['sentinel-verify']['token'] ) && is_string( $ext['sentinel-verify']['token'] ) ? sanitize_text_field( $ext['sentinel-verify']['token'] ) : '';
	$ok = sentinel_verify_check( 'wp-checkout', $token );
	return is_wp_error( $ok ) ? new WP_Error( 'sentinel_failed', $ok->get_error_message(), array( 'status' => 403 ) ) : $response;
}, 10, 3 );
add_filter( 'render_block_woocommerce/checkout', function ( $html ) {
	if ( ! sentinel_verify_pays() || ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) ) { return $html; }
	sentinel_verify_widget( 'wp-checkout' ); // only for its script: the block builds its own page, so the slider is put in once that's there
	wp_add_inline_script( 'sentinel-widget', '(function(o){var id,box;function put(t){var d=window.wp&&wp.data&&wp.data.dispatch("wc/store/checkout"),f=d&&(d.setExtensionData||d.__internalSetExtensionData);if(f)f("sentinel-verify",{token:t})}'
		. 'o.callback=put;o.expiredCallback=function(){put("")};o.fieldName=false;function show(){var at=document.querySelector(".wc-block-checkout__actions");if(!at||!window.sentinel||(box&&box.isConnected))return;box=document.createElement("div");box.style.margin="0 0 16px";at.parentNode.insertBefore(box,at);put("");id=window.sentinel.render(box,o)}'
		. 'new MutationObserver(show).observe(document.documentElement,{childList:true,subtree:true});addEventListener("sentinel:ready",show);show();'
		. 'var was=false;if(window.wp&&wp.data)wp.data.subscribe(function(){var s=wp.data.select("wc/store/checkout");if(!s)return;var now=s.isProcessing()||s.isBeforeProcessing()||s.isAfterProcessing();var over=was&&!now;was=now;if(over&&!s.isComplete()&&id){put("");window.sentinel.reset(id)}})'
		. '})(' . wp_json_encode( array( 'sitekey' => sentinel_verify_option( 'site_key' ), 'action' => 'wp-checkout', 'size' => 'flexible' ) ) . ')' );
	return $html;
} );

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
		) + sentinel_verify_switches( $in, $old );
	} ) );
} );
/** A switch that wasn't on the page changes nothing. */
function sentinel_verify_switches( $in, $old ) {
	$out = array();
	foreach ( array( 'woocommerce' => 'on', 'checkout' => 'off', 'wpforms' => 'on', 'fluentform' => 'on', 'forminator' => 'on', 'ninjaforms' => 'on' ) as $key => $usual ) {
		$v = isset( $in[ $key ] ) ? $in[ $key ] : ( isset( $old[ $key ] ) ? $old[ $key ] : $usual );
		$out[ $key ] = in_array( $v, array( 'on', 'off' ), true ) ? $v : $usual;
	}
	return $out;
}
function sentinel_verify_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; } ?>
	<div class="wrap"><h1>Sentinel</h1><form method="post" action="options.php"><?php settings_fields( 'sentinel_verify' ); ?>
	<table class="form-table">
		<tr><th><label for="sk">Site key</label></th><td><input id="sk" class="regular-text" name="sentinel_verify[site_key]" value="<?php echo esc_attr( sentinel_verify_option( 'site_key' ) ); ?>"></td></tr>
		<tr><th><label for="ss">Secret</label></th><td><input id="ss" type="password" autocomplete="off" class="regular-text" name="sentinel_verify[secret]" placeholder="<?php echo sentinel_verify_option( 'secret' ) ? 'Saved. Leave blank to keep it.' : ''; ?>"><p class="description">Or define SENTINEL_SECRET in wp-config.php.</p></td></tr>
		<tr><th><label for="au">API URL</label></th><td><input id="au" type="url" pattern="https://.+" class="regular-text" name="sentinel_verify[api_url]" value="<?php echo esc_attr( sentinel_verify_option( 'api_url' ) ); ?>" placeholder="https://api.sentinelcaptcha.com"></td></tr>
		<tr><th><label for="fm">If Sentinel is unreachable</label></th><td><select id="fm" name="sentinel_verify[fail_mode]"><option value="closed">Block the form</option><option value="open" <?php selected( sentinel_verify_option( 'fail_mode' ), 'open' ); ?>>Let the form through</option></select></td></tr>
		<?php foreach ( array( 'woocommerce' => array( 'WooCommerce', class_exists( 'WooCommerce' ), __( 'Signing in, registering and lost password. Turn it off if your theme has its own sign-in form and the slider doesn’t show there.', 'sentinel-verify' ) ), 'checkout' => array( __( 'WooCommerce payments', 'sentinel-verify' ), class_exists( 'WooCommerce' ), __( 'Asks for a slide before each payment, against people who try stolen cards. After turning it on, buy something yourself with every way to pay you offer. Leave it off if you use express buttons such as Apple Pay, Google Pay or PayPal, because they may be refused.', 'sentinel-verify' ) ), 'wpforms' => array( 'WPForms', function_exists( 'wpforms' ), __( 'Every form.', 'sentinel-verify' ) ), 'fluentform' => array( 'Fluent Forms', defined( 'FLUENTFORM' ), __( 'Every form except conversational ones.', 'sentinel-verify' ) ), 'forminator' => array( 'Forminator', class_exists( 'Forminator' ), __( 'Every form. Polls and quizzes are left out.', 'sentinel-verify' ) ), 'ninjaforms' => array( 'Ninja Forms', class_exists( 'Ninja_Forms' ), __( 'Every form.', 'sentinel-verify' ) ) ) as $sentinel_key => $sentinel_row ) { if ( ! $sentinel_row[1] ) { continue; } ?>
		<tr><th><label for="<?php echo esc_attr( 'sentinel-' . $sentinel_key ); ?>"><?php echo esc_html( $sentinel_row[0] ); ?></label></th><td><select id="<?php echo esc_attr( 'sentinel-' . $sentinel_key ); ?>" name="sentinel_verify[<?php echo esc_attr( $sentinel_key ); ?>]"><option value="on"><?php esc_html_e( 'Protected', 'sentinel-verify' ); ?></option><option value="off" <?php selected( sentinel_verify_option( $sentinel_key, 'checkout' === $sentinel_key ? 'off' : 'on' ), 'off' ); ?>><?php esc_html_e( 'Not protected', 'sentinel-verify' ); ?></option></select><p class="description"><?php echo esc_html( $sentinel_row[2] ); ?></p></td></tr>
		<?php } ?>
	</table><?php submit_button(); ?></form></div>
<?php }
