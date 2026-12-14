<?php
/**
 * Plugin Name: GSAP Visual
 * Description: A visual timeline workspace for Bricks by Tinker Valley. Deactivate GSAP Animator before use.
 * Version: 0.1.4
 * Author: Tinker Valley
 * Requires PHP: 7.4
 * Requires at least: 6.2
 * Update URI: https://github.com/tinkervalley/tinker-valley-gsap
 */
namespace TinkerValley\Visual;
defined( 'ABSPATH' ) || exit;
const VERSION = '0.1.4';
const LIBRARY = 'tvgv_library_v1';
const PLUGIN_FILE = __FILE__;
require_once __DIR__ . '/includes/updates.php';

function allowed() {
	return current_user_can( 'manage_options' ) && current_user_can( 'unfiltered_html' );
}

function library() {
	return get_option( LIBRARY, array( 'revision' => 0, 'items' => array() ) );
}

function workspace() {
	check_ajax_referer( LIBRARY, 'nonce' );
	if ( ! allowed() ) wp_send_json_error( 'Administrator access required.', 403 );
	$current = library();
	if ( ! isset( $_POST['payload'] ) ) wp_send_json_success( $current );
	$next = json_decode( wp_unslash( $_POST['payload'] ), true, 64 );
	if ( ! is_array( $next['items'] ?? null ) ) wp_send_json_error( 'Invalid library.', 400 );
	if ( $current['revision'] !== ( $next['revision'] ?? null ) ) wp_send_json_error( 'Library changed in another editor. Export your changes before reloading.', 409 );
	$items = array();
	foreach ( $next['items'] as $item ) {
		$c = $item['config'] ?? null;
		if ( ! is_array( $c['steps'] ?? null ) || ! is_array( $c['trigger'] ?? null ) || ! is_string( $item['title'] ?? null ) || ! is_string( $item['id'] ?? null ) ) {
			wp_send_json_error( 'Invalid timeline.', 400 );
		}
		foreach ( $c['steps'] as $step ) {
			if ( ! is_array( $step ) || ! in_array( $step['method'] ?? '', array( 'to','from','fromTo','set','flip' ), true ) ) wp_send_json_error( 'Unknown animation method.', 400 );
		}
		$items[] = array(
			'id' => sanitize_key( $item['id'] ), 'title' => sanitize_text_field( $item['title'] ),
			'status' => 'publish' === ( $item['status'] ?? '' ) ? 'publish' : 'draft',
			'folders' => array_map( 'sanitize_text_field', (array) ( $item['folders'] ?? array() ) ),
			'config' => $c,
		);
	}
	$result = array( 'revision' => $current['revision'] + 1, 'items' => $items );
	if ( ! update_option( LIBRARY, $result, false ) ) wp_send_json_error( 'Library save failed.', 500 );
	wp_send_json_success( $result );
}
add_action( 'wp_ajax_tvgv_workspace', __NAMESPACE__ . '\\workspace' );

function builder() {
	return function_exists( 'bricks_is_builder_main' ) && bricks_is_builder_main();
}
function canvas() {
	return function_exists( 'bricks_is_builder_iframe' ) && bricks_is_builder_iframe();
}
function live_configs() {
	$list = array();
	foreach ( library()['items'] as $item ) {
		if ( 'publish' !== $item['status'] || empty( $item['config']['enabled'] ) ) continue;
		$list[] = array_merge( $item['config'], array( 'id' => $item['id'], 'name' => $item['title'] ) );
	}
	return $list;
}
function assets() {
	if ( is_admin() || defined( 'TV_GSAP_VERSION' ) ) return;
	$url = plugin_dir_url( __FILE__ );
	$json = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
	if ( builder() ) {
		if ( ! allowed() ) return;
		wp_enqueue_script( 'tvgv-clock', $url . 'vendor/gsap/gsap.min.js', array(), '3.15.0', true );
		wp_enqueue_script( 'tvgv-editor', $url . 'assets/editor.js', array( 'tvgv-clock' ), VERSION, true );
		$settings = array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( LIBRARY ), 'css' => $url . 'assets/editor.css?ver=' . VERSION );
		wp_add_inline_script( 'tvgv-editor', 'window.TVGV=' . wp_json_encode( $settings, $json ) . ';', 'before' );
		return;
	}
	$preview = canvas() && allowed();
	$configs = $preview ? array() : live_configs();
	if ( ! $preview && ! $configs ) return;
	$handles = array();
	foreach ( array( 'gsap', 'ScrollTrigger', 'SplitText', 'Flip' ) as $file ) {
		$handle = 'gsap' === $file ? 'gsap' : 'gsap-' . strtolower( $file );
		wp_enqueue_script( $handle, $url . 'vendor/gsap/' . $file . '.min.js', $handles ? array( 'gsap' ) : array(), '3.15.0', true );
		$handles[] = $handle;
	}
	wp_enqueue_script( 'tvgv-runtime', $url . 'assets/runtime.js', $handles, VERSION, true );
	wp_add_inline_script( 'tvgv-runtime', 'window.TVGSAP_CONFIG=' . wp_json_encode( $configs, $json ) . ';window.TVGSAP_VISUAL_PREVIEW=' . ( $preview ? 'true' : 'false' ) . ';', 'before' );
}
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\assets', 20 );

add_action( 'wp_head', function () {
	if ( builder() || canvas() || defined( 'TV_GSAP_VERSION' ) ) return;
	$rules = array();
	foreach ( live_configs() as $config ) {
		if ( empty( $config['preventFouc'] ) ) continue;
		$selector = $config['foucSelector'] ?? '';
		if ( ! $selector ) $selector = $config['trigger']['selector'] ?? '';
		if ( $selector && ! preg_match( '/[{}<]/', $selector ) ) $rules[] = 'html.tv-gsap-loading :is(' . $selector . '){visibility:hidden!important}';
	}
	if ( $rules ) echo '<style>' . implode( '', $rules ) . '</style><script>document.documentElement.classList.add("tv-gsap-loading");setTimeout(()=>document.documentElement.classList.remove("tv-gsap-loading"),4000)</script>';
}, 1 );

add_action( 'admin_notices', function () {
	if ( defined( 'TV_GSAP_VERSION' ) ) echo '<div class="notice notice-warning"><p>GSAP Visual is paused. Export your Animator timelines and deactivate GSAP Animator to use Visual.</p></div>';
} );
