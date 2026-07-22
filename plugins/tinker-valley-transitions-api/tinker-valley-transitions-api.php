<?php
/**
 * Plugin Name: Tinker Valley Transitions API
 * Description: Native cross-document View Transitions for WordPress and Bricks.
 * Version: 0.1.7
 * Author: Tinker Valley
 * Requires at least: 6.2
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'TVNTA_VERSION', '0.1.7' );
define( 'TVNTA_FILE', __FILE__ );
define( 'TVNTA_URL', plugin_dir_url( __FILE__ ) );

final class TV_Native_Transitions_API {
	const POST_TYPE = 'tv_native_transition';
	const META_KEY  = '_tvnta_config';

	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
		add_action( 'wp_head', array( $this, 'frontend_head' ), 1 );
		add_action( 'wp_enqueue_scripts', array( $this, 'frontend_assets' ), 20 );
	}

	public function register_post_type() {
		register_post_type( self::POST_TYPE, array(
			'labels' => array(
				'name'          => __( 'Transitions API', 'tvnta' ),
				'singular_name' => __( 'Native Transition', 'tvnta' ),
				'add_new_item'  => __( 'Add Native Transition', 'tvnta' ),
				'edit_item'     => __( 'Edit Native Transition', 'tvnta' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => 'edit.php?post_type=tv_gsap_timeline',
			'supports'        => array( 'title' ),
			'show_in_rest'    => false,
			'capability_type' => 'post',
			'map_meta_cap'    => true,
		) );
	}

	private function defaults() {
		return array(
			'enabled'   => true,
			'priority'  => 0,
			'condition' => 'all',
			'links'     => array(
				'selector'    => 'a[href]',
				'exclude'     => '.no-transition, [download], [target="_blank"]',
				'destination' => '',
			),
			'options'   => array(
				'reducedMotion' => true,
				'skipTraverse'  => false,
				'criticalId'    => '',
			),
			'old'       => array(
				'opacity' => 0, 'x' => 0, 'y' => -18, 'scale' => 1, 'blur' => 10,
				'duration' => 0.4, 'delay' => 0, 'easing' => 'cubic-bezier(0.4, 0, 1, 1)',
				'origin' => 'center center', 'clipPath' => '', 'mixBlendMode' => '',
			),
			'new'       => array(
				'opacity' => 0, 'x' => 0, 'y' => 18, 'scale' => 1, 'blur' => 10,
				'duration' => 0.65, 'delay' => 0, 'easing' => 'cubic-bezier(0.16, 1, 0.3, 1)',
				'origin' => 'center center', 'clipPath' => '', 'mixBlendMode' => '',
			),
			'shared' => array(),
		);
	}

	private function normalized_config( $stored ) {
		$defaults = $this->defaults();
		$config = is_array( $stored ) ? wp_parse_args( $stored, $defaults ) : $defaults;
		foreach ( array( 'links', 'options', 'old', 'new' ) as $section ) {
			$value = isset( $config[ $section ] ) && is_array( $config[ $section ] ) ? $config[ $section ] : array();
			$config[ $section ] = wp_parse_args( $value, $defaults[ $section ] );
		}
		$config['shared'] = is_array( $stored ) && isset( $stored['shared'] ) && is_array( $stored['shared'] ) ? array_values( $stored['shared'] ) : array();
		return $config;
	}

	public function add_meta_box() {
		add_meta_box( 'tvnta-builder', __( 'Native View Transition Builder', 'tvnta' ), array( $this, 'render_editor' ), self::POST_TYPE, 'normal', 'high' );
	}

	public function render_editor( $post ) {
		wp_nonce_field( 'tvnta_save', 'tvnta_nonce' );
		$config = $this->normalized_config( get_post_meta( $post->ID, self::META_KEY, true ) );
		?>
		<div id="tvnta-app" data-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
			<section class="tvnta-hero">
				<div><h2><?php esc_html_e( 'Native page transitions', 'tvnta' ); ?></h2><p><?php esc_html_e( 'The browser holds the outgoing page while the destination loads, then animates captured page snapshots without intercepting the link.', 'tvnta' ); ?></p></div>
				<div class="tvnta-presets">
					<button type="button" class="button button-primary" data-preset="blurLift">Blur + fade + lift</button>
					<button type="button" class="button" data-preset="fade">Simple fade</button>
					<button type="button" class="button" data-preset="slide">Fade + slide</button>
					<button type="button" class="button" data-preset="zoom">Soft zoom</button>
				</div>
			</section>

			<div class="tvnta-grid tvnta-settings">
				<label class="check"><input type="checkbox" data-path="enabled"> Enable this transition</label>
				<label><span>Priority</span><input type="number" step="any" data-path="priority"><small>Transitions are checked from highest to lowest. The first matching transition wins and checking stops.</small></label>
				<label><span>Link selector</span><input data-path="links.selector"><small>Examples: <code>a[href]</code>, <code>.project-card a</code>, <code>[data-transition]</code></small></label>
				<label><span>Exclude selectors</span><input data-path="links.exclude"></label>
				<label><span>Destination URL contains</span><input data-path="links.destination" placeholder="Optional: /projects/"></label>
				<label><span>Screen condition</span><select data-path="condition"><option value="all">All screens</option><option value="desktop">Desktop (992px+)</option><option value="aboveMobile">Larger than mobile landscape (768px+)</option><option value="tabletDown">Tablet & smaller (&lt;992px)</option><option value="mobileDown">Mobile & smaller (&lt;768px)</option><option value="mobilePortrait">Mobile portrait (&lt;478px)</option></select></label>
				<label class="check"><input type="checkbox" data-path="options.reducedMotion"> Disable for reduced motion</label>
				<label class="check"><input type="checkbox" data-path="options.skipTraverse"> Skip browser Back/Forward transitions</label>
				<label><span>Wait for element ID</span><input data-path="options.criticalId" placeholder="brx-content"><small>Optional ID without <code>#</code>. Keeps the old page visible until this element is parsed.</small></label>
				<label><span>Outgoing snapshot blend</span><select data-path="old.mixBlendMode"><option value="">Browser default</option><option value="normal">normal</option><option value="plus-lighter">plus-lighter</option><option value="multiply">multiply</option><option value="screen">screen</option><option value="overlay">overlay</option><option value="darken">darken</option><option value="lighten">lighten</option></select><small>Use <code>normal</code> to remove Safari's grey blend.</small></label>
				<label><span>Incoming snapshot blend</span><select data-path="new.mixBlendMode"><option value="">Browser default</option><option value="normal">normal</option><option value="plus-lighter">plus-lighter</option><option value="multiply">multiply</option><option value="screen">screen</option><option value="overlay">overlay</option><option value="darken">darken</option><option value="lighten">lighten</option></select><small>For slide transitions, choose <code>normal</code>.</small></label>
			</div>

			<div class="tvnta-columns">
				<section class="tvnta-card"><div class="tvnta-card-heading"><span class="tvnta-step">1</span><div><h3>Current page exits</h3><p>The final state of the outgoing snapshot.</p></div></div><div data-phase="old"></div></section>
				<section class="tvnta-card"><div class="tvnta-card-heading"><span class="tvnta-step">2</span><div><h3>New page enters</h3><p>The starting state of the incoming snapshot.</p></div></div><div data-phase="new"></div></section>
			</div>

			<section class="tvnta-card tvnta-shared-card">
				<div class="tvnta-card-heading"><span class="tvnta-step">3</span><div><h3>Shared elements</h3><p>Morph matching elements between their old and new size and position.</p></div><button type="button" class="button" data-add-shared>+ Add shared element</button></div>
				<div data-shared-list></div>
			</section>

			<details class="tvnta-guide" open><summary>Native transition guide and selector examples</summary><div>
				<h3>Which element does the user click?</h3>
				<p><strong>Link selector</strong> decides which links activate this transition. It may target the anchor directly, such as <code>.project-card a</code>, or an attribute such as <code>[data-transition="project"]</code>. The shared element does not have to be the clicked element.</p>
				<p>Published transitions are checked from highest to lowest <strong>Priority</strong>. The first matching transition wins and no lower-priority transition is considered. For example, use priority <code>0</code> for a general <code>a[href]</code> transition and priority <code>10</code> for <code>#finish-lab-cta</code>; the CTA does not need to be excluded from the general transition.</p>
				<h3>Shared-element selectors</h3>
				<p>A selector is applied on both pages. The name connects its old and new snapshots. Shared-element names are activated only when this transition wins the link match, so elements configured on a specific CTA transition will not morph when another link is clicked.</p>
				<table><thead><tr><th>Selector</th><th>Name</th><th>Result</th></tr></thead><tbody>
					<tr><td><code>#brx-header</code></td><td><code>site-header</code></td><td>The header stays continuous between pages.</td></tr>
					<tr><td><code>.project-featured-image</code></td><td><code>project-image</code></td><td>The image morphs to the matching destination image.</td></tr>
					<tr><td><code>.site-logo</code></td><td><code>site-logo</code></td><td>The logo moves or resizes without blinking.</td></tr>
				</tbody></table>
				<p>Each transition name must be unique on a page. For query-loop cards, apply <code>view-transition-name</code> directly in Bricks with a unique dynamic value such as <code>project-{post_id}</code>; this plugin’s static mapping is intended for one matching element per page.</p>
				<h3>Browser behaviour</h3>
				<p>Supported browsers animate normal same-origin navigation. External links, downloads, reloads, cross-origin redirects and unsupported browsers navigate normally without animation. The plugin does not delay or replace links and does not create an overlay.</p>
			</div></details>
			<input type="hidden" name="tvnta_config" data-output>
		</div>
		<?php
	}

	public function save( $post_id ) {
		if ( ! isset( $_POST['tvnta_nonce'], $_POST['tvnta_config'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tvnta_nonce'] ) ), 'tvnta_save' ) ) return;
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
		if ( ! current_user_can( 'edit_post', $post_id ) ) return;
		$data = json_decode( wp_unslash( $_POST['tvnta_config'] ), true );
		if ( is_array( $data ) ) update_post_meta( $post_id, self::META_KEY, $this->sanitize( $data ) );
	}

	private function sanitize( $value ) {
		if ( is_array( $value ) ) {
			$out = array();
			foreach ( $value as $key => $item ) {
				$clean = is_int( $key ) ? $key : preg_replace( '/[^A-Za-z0-9_-]/', '', $key );
				$out[ $clean ] = $this->sanitize( $item );
			}
			return $out;
		}
		if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) || null === $value ) return $value;
		return sanitize_textarea_field( (string) $value );
	}

	public function admin_assets() {
		$screen = get_current_screen();
		if ( ! $screen || self::POST_TYPE !== $screen->post_type ) return;
		wp_enqueue_style( 'tvnta-admin', TVNTA_URL . 'assets/admin.css', array(), TVNTA_VERSION );
		wp_enqueue_script( 'tvnta-admin', TVNTA_URL . 'assets/admin.js', array(), TVNTA_VERSION, true );
	}

	private function published_configs() {
		$posts = get_posts( array( 'post_type' => self::POST_TYPE, 'post_status' => 'publish', 'numberposts' => -1 ) );
		$configs = array();
		foreach ( $posts as $post ) {
			$stored = get_post_meta( $post->ID, self::META_KEY, true );
			if ( ! is_array( $stored ) ) continue;
			$config = $this->normalized_config( $stored );
			if ( empty( $config['enabled'] ) ) continue;
			$config['id']   = $post->ID;
			$config['name'] = $post->post_title;
			$config['type'] = 'tvnta-' . absint( $post->ID );
			$configs[] = $config;
		}
		return $configs;
	}

	private function number( $value, $default = 0 ) {
		return is_numeric( $value ) ? (float) $value : (float) $default;
	}

	private function css_value( $value ) {
		return preg_replace( '/[{};<>]/', '', (string) $value );
	}

	private function phase_css( $phase, $incoming = false ) {
		$x = $this->number( $phase['x'] );
		$y = $this->number( $phase['y'] );
		$scale = $this->number( $phase['scale'], 1 );
		$blur = max( 0, $this->number( $phase['blur'] ) );
		$opacity = max( 0, min( 1, $this->number( $phase['opacity'], $incoming ? 0 : 1 ) ) );
		$duration = max( 0, $this->number( $phase['duration'], 0.5 ) );
		$delay = max( 0, $this->number( $phase['delay'] ) );
		$easing = $this->css_value( $phase['easing'] );
		$origin = $this->css_value( $phase['origin'] );
		$allowed_blends = array( 'normal', 'plus-lighter', 'multiply', 'screen', 'overlay', 'darken', 'lighten' );
		$blend = isset( $phase['mixBlendMode'] ) && in_array( $phase['mixBlendMode'], $allowed_blends, true ) ? $phase['mixBlendMode'] : '';
		$clip = trim( $this->css_value( $phase['clipPath'] ) );
		$from = $incoming ? sprintf( 'opacity:%s;transform:translate(%spx,%spx) scale(%s);filter:blur(%spx);', $opacity, $x, $y, $scale, $blur ) : 'opacity:1;transform:none;filter:blur(0);';
		$to = $incoming ? 'opacity:1;transform:none;filter:blur(0);' : sprintf( 'opacity:%s;transform:translate(%spx,%spx) scale(%s);filter:blur(%spx);', $opacity, $x, $y, $scale, $blur );
		if ( $clip ) {
			if ( $incoming ) $from .= 'clip-path:' . $clip . ';';
			else $to .= 'clip-path:' . $clip . ';';
		}
		return array( 'from' => $from, 'to' => $to, 'duration' => $duration, 'delay' => $delay, 'easing' => $easing ?: 'ease', 'origin' => $origin ?: 'center center', 'blend' => $blend );
	}

	private function generated_css( $configs ) {
		if ( ! $configs ) return '';
		$css = '@view-transition{navigation:auto}';
		foreach ( $configs as $config ) {
			$type = $config['type'];
			$old = $this->phase_css( $config['old'], false );
			$new = $this->phase_css( $config['new'], true );
			$old_key = $type . '-old';
			$new_key = $type . '-new';
			$css .= '@keyframes ' . $old_key . '{from{' . $old['from'] . '}to{' . $old['to'] . '}}';
			$css .= '@keyframes ' . $new_key . '{from{' . $new['from'] . '}to{' . $new['to'] . '}}';
			$prefix = 'html.tvnta-transition-' . absint( $config['id'] );
			$css .= $prefix . '::view-transition-old(root){animation:' . $old['duration'] . 's ' . $old['easing'] . ' ' . $old['delay'] . 's both ' . $old_key . ';transform-origin:' . $old['origin'] . ( $old['blend'] ? ';mix-blend-mode:' . $old['blend'] : '' ) . '}';
			$css .= $prefix . '::view-transition-new(root){animation:' . $new['duration'] . 's ' . $new['easing'] . ' ' . $new['delay'] . 's both ' . $new_key . ';transform-origin:' . $new['origin'] . ( $new['blend'] ? ';mix-blend-mode:' . $new['blend'] : '' ) . '}';
			$shared_duration = max( $old['duration'] + $old['delay'], $new['duration'] + $new['delay'] );
			$css .= $prefix . '::view-transition-group(*){animation-duration:' . $shared_duration . 's;animation-timing-function:' . $new['easing'] . '}';
			foreach ( $config['shared'] as $shared ) {
				$selector = isset( $shared['selector'] ) ? trim( wp_strip_all_tags( $shared['selector'] ) ) : '';
				$name = isset( $shared['name'] ) ? sanitize_key( $shared['name'] ) : '';
				if ( ! $selector || ! $name || preg_match( '/[{};<>]/', $selector ) ) continue;
				// Activate shared names only while this transition is selected. The first
				// selector supports the document root; the second supports descendants
				// while safely containing comma-separated selectors inside :is().
				$css .= $prefix . ':is(' . $selector . '),' . $prefix . ' :is(' . $selector . '){view-transition-name:' . $name . '}';
			}
		}
		$css .= '::view-transition-group(*){animation-fill-mode:both}';
		return $css;
	}

	public function frontend_head() {
		if ( is_admin() ) return;
		$configs = $this->published_configs();
		if ( ! $configs ) return;
		echo '<style id="tvnta-native-css">' . $this->generated_css( $configs ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		$critical_ids = array();
		foreach ( $configs as $config ) {
			$id = sanitize_html_class( ltrim( (string) $config['options']['criticalId'], '#' ) );
			if ( $id ) $critical_ids[] = $id;
		}
		foreach ( array_unique( $critical_ids ) as $id ) echo '<link rel="expect" href="#' . esc_attr( $id ) . '" blocking="render">';
	}

	public function frontend_assets() {
		if ( is_admin() ) return;
		$configs = $this->published_configs();
		if ( ! $configs ) return;
		wp_enqueue_script( 'tvnta-runtime', TVNTA_URL . 'assets/runtime.js', array(), TVNTA_VERSION, false );
		wp_add_inline_script( 'tvnta-runtime', 'window.TVNTA_CONFIG=' . wp_json_encode( $configs ) . ';', 'before' );
	}
}

new TV_Native_Transitions_API();
