<?php
/**
 * Plugin Name: Tinker Valley GSAP Animator
 * Description: Visual GSAP timelines for WordPress and Bricks with scoped selector arrays, ScrollTrigger and SplitText.
 * Version: 0.7.2
 * Author: Tinker Valley
 * Text Domain: tv-gsap
 * Requires at least: 6.2
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TV_GSAP_VERSION', '0.7.2' );
define( 'TV_GSAP_FILE', __FILE__ );
define( 'TV_GSAP_URL', plugin_dir_url( __FILE__ ) );

final class TV_GSAP_Animator {
	const POST_TYPE = 'tv_gsap_timeline';
	const META_KEY  = '_tv_gsap_config';

	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save_timeline' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
		add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		add_action( 'admin_post_tv_gsap_export_all', array( $this, 'export_all' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'frontend_assets' ) );
		add_action( 'wp_head', array( $this, 'fouc_guard' ), 1 );
		add_shortcode( 'tv_gsap_anchor', array( $this, 'anchor_shortcode' ) );
		add_action( 'init', array( $this, 'register_bricks_element' ), 20 );
	}

	public function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels' => array(
					'name'          => __( 'GSAP Timelines', 'tv-gsap' ),
					'singular_name' => __( 'GSAP Timeline', 'tv-gsap' ),
					'add_new_item'  => __( 'Add Timeline', 'tv-gsap' ),
					'edit_item'     => __( 'Edit Timeline', 'tv-gsap' ),
				),
				'public'             => false,
				'show_ui'            => true,
				'show_in_menu'       => true,
				'menu_icon'          => 'dashicons-controls-repeat',
				'supports'           => array( 'title' ),
				'capability_type'    => 'post',
				'map_meta_cap'       => true,
				'show_in_rest'       => false,
				'exclude_from_search'=> true,
			)
		);

		register_taxonomy(
			'tv_gsap_folder',
			self::POST_TYPE,
			array(
				'labels' => array(
					'name'          => __( 'Timeline Folders', 'tv-gsap' ),
					'singular_name' => __( 'Timeline Folder', 'tv-gsap' ),
					'add_new_item'  => __( 'Add New Folder', 'tv-gsap' ),
					'edit_item'     => __( 'Edit Folder', 'tv-gsap' ),
				),
				'public'            => false,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => false,
				'hierarchical'      => true,
				'rewrite'           => false,
			)
		);
	}

	public function add_meta_box() {
		add_meta_box( 'tv-gsap-builder', __( 'Timeline Builder', 'tv-gsap' ), array( $this, 'render_builder' ), self::POST_TYPE, 'normal', 'high' );
	}

	public function admin_menu() {
		add_submenu_page(
			'edit.php?post_type=' . self::POST_TYPE,
			__( 'Export Timelines', 'tv-gsap' ),
			__( 'Export', 'tv-gsap' ),
			'edit_posts',
			'tv-gsap-export',
			array( $this, 'render_export_page' )
		);
	}

	private function export_all_url() {
		return wp_nonce_url( admin_url( 'admin-post.php?action=tv_gsap_export_all' ), 'tv_gsap_export_all' );
	}

	public function render_export_page() {
		?>
		<div class="wrap"><h1><?php esc_html_e( 'Export GSAP Timelines', 'tv-gsap' ); ?></h1>
			<p><?php esc_html_e( 'Download every timeline, its publication status, folder assignments, and complete animation configuration in one JSON file.', 'tv-gsap' ); ?></p>
			<p><a class="button button-primary" href="<?php echo esc_url( $this->export_all_url() ); ?>"><?php esc_html_e( 'Export all timelines', 'tv-gsap' ); ?></a></p>
		</div>
		<?php
	}

	public function export_all() {
		if ( ! current_user_can( 'edit_posts' ) ) wp_die( esc_html__( 'You are not allowed to export timelines.', 'tv-gsap' ) );
		check_admin_referer( 'tv_gsap_export_all' );
		$posts = get_posts( array( 'post_type' => self::POST_TYPE, 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
		$timelines = array();
		foreach ( $posts as $post ) {
			$config = get_post_meta( $post->ID, self::META_KEY, true );
			$folders = wp_get_post_terms( $post->ID, 'tv_gsap_folder', array( 'fields' => 'slugs' ) );
			$timelines[] = array(
				'title'   => $post->post_title,
				'slug'    => $post->post_name,
				'status'  => $post->post_status,
				'folders' => is_wp_error( $folders ) ? array() : $folders,
				'config'  => is_array( $config ) ? $this->restore_config_keys( $config ) : $this->default_config(),
			);
		}
		$payload = array( 'format' => 'tinker-valley-gsap', 'version' => TV_GSAP_VERSION, 'exportedAt' => gmdate( 'c' ), 'timelines' => $timelines );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="tv-gsap-all-timelines-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		exit;
	}

	private function default_config() {
		return array(
			'enabled' => true,
			'respectReducedMotion' => true,
			'preventFouc' => false,
			'foucSelector' => '',
			'condition' => 'all',
			'trigger' => array(
				'type' => 'load', 'selector' => '', 'separate' => false,
				'reverseOnLeave' => true, 'reverseSelector' => '', 'clickOutsideReverse' => false, 'clickToggleReverse' => false, 'clickRestart' => false, 'continueLink' => false, 'hoverFallback' => 'none', 'eventOptions' => array(),
			),
			'timeline' => array( 'paused' => false, 'delay' => 0, 'repeat' => 0, 'repeatDelay' => 0, 'yoyo' => false, 'defaults' => array() ),
			'scrollTrigger' => array( 'start' => 'top 80%', 'end' => 'bottom 20%', 'toggleActions' => 'play none none reverse', 'scrub' => false, 'pin' => false, 'markers' => false ),
			'steps' => array(),
		);
	}

	public function render_builder( $post ) {
		wp_nonce_field( 'tv_gsap_save', 'tv_gsap_nonce' );
		$stored = get_post_meta( $post->ID, self::META_KEY, true );
		$stored = is_array( $stored ) ? $this->restore_config_keys( $stored ) : $stored;
		$defaults = $this->default_config();
		$config = is_array( $stored ) ? wp_parse_args( $stored, $defaults ) : $defaults;
		$config['trigger'] = wp_parse_args( isset( $config['trigger'] ) && is_array( $config['trigger'] ) ? $config['trigger'] : array(), $defaults['trigger'] );
		$config['timeline'] = wp_parse_args( isset( $config['timeline'] ) && is_array( $config['timeline'] ) ? $config['timeline'] : array(), $defaults['timeline'] );
		$config['scrollTrigger'] = wp_parse_args( isset( $config['scrollTrigger'] ) && is_array( $config['scrollTrigger'] ) ? $config['scrollTrigger'] : array(), $defaults['scrollTrigger'] );
		?>
		<div id="tv-gsap-app" data-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
			<div class="tv-toolbar">
				<label><span><?php esc_html_e( 'Trigger', 'tv-gsap' ); ?></span><select data-path="trigger.type">
					<option value="load">Page load</option><option value="scroll">ScrollTrigger</option><option value="hover">Hover</option>
					<option value="click">Click</option><option value="dblclick">Double click</option><option value="focus">Focus</option>
					<option value="custom">Custom event</option><option value="manual">Manual only</option>
				</select></label>
				<label class="tv-grow"><span><?php esc_html_e( 'Trigger selector', 'tv-gsap' ); ?></span><input data-path="trigger.selector" placeholder=".card or [data-animation='card']"></label>
				<label data-hover-fallback><span><?php esc_html_e( 'Hover fallback', 'tv-gsap' ); ?></span><select data-path="trigger.hoverFallback">
					<option value="none">Keep hover on all screens</option><option value="mobileDown">Use click/tap below 768px</option><option value="tabletDown">Use click/tap below 992px</option><option value="touch">Use click/tap on touch devices</option>
				</select></label>
				<label data-click-reverse><span><?php esc_html_e( 'Reverse selector', 'tv-gsap' ); ?></span><input data-path="trigger.reverseSelector" placeholder="For example: .menu-close"></label>
				<label data-fouc-selector><span><?php esc_html_e( 'FOUC selector', 'tv-gsap' ); ?></span><input data-path="foucSelector" placeholder="Defaults to trigger selector"></label>
				<label><span><?php esc_html_e( 'Timeline screen condition', 'tv-gsap' ); ?></span><select data-path="condition">
					<option value="all">All screen sizes</option><option value="desktop">Desktop (992px+)</option><option value="aboveMobile">Larger than mobile landscape (768px+)</option><option value="tablet">Tablet portrait only (768–991px)</option><option value="tabletDown">Tablet portrait &amp; smaller (&lt;992px)</option><option value="mobileLandscape">Mobile landscape only (478–767px)</option><option value="mobileDown">Mobile landscape &amp; smaller (&lt;768px)</option><option value="mobilePortrait">Mobile portrait (&lt;478px)</option>
				</select></label>
				<div class="tv-option-group tv-trigger-options"><strong><?php esc_html_e( 'Trigger options', 'tv-gsap' ); ?></strong>
					<label class="tv-check"><input type="checkbox" data-path="trigger.separate"> <?php esc_html_e( 'Handle separately', 'tv-gsap' ); ?></label>
					<label class="tv-check" data-reverse-on-leave><input type="checkbox" data-path="trigger.reverseOnLeave"> <?php esc_html_e( 'Reverse on leave', 'tv-gsap' ); ?></label>
					<label class="tv-check" data-click-capable><input type="checkbox" data-path="trigger.clickToggleReverse"> <?php esc_html_e( 'Second click reverses', 'tv-gsap' ); ?></label>
					<label class="tv-check" data-click-capable><input type="checkbox" data-path="trigger.clickRestart"> <?php esc_html_e( 'Restart on every click', 'tv-gsap' ); ?></label>
					<label class="tv-check" data-click-capable><input type="checkbox" data-path="trigger.continueLink"> <?php esc_html_e( 'Play before following link', 'tv-gsap' ); ?></label>
					<label class="tv-check" data-click-reverse><input type="checkbox" data-path="trigger.clickOutsideReverse"> <?php esc_html_e( 'Click outside animated targets to reverse', 'tv-gsap' ); ?></label>
				</div>
				<div class="tv-option-group tv-behavior-options"><strong><?php esc_html_e( 'Playback safeguards', 'tv-gsap' ); ?></strong>
					<label class="tv-check"><input type="checkbox" data-path="respectReducedMotion"> <?php esc_html_e( 'Respect reduced motion', 'tv-gsap' ); ?></label>
					<label class="tv-check"><input type="checkbox" data-path="preventFouc"> <?php esc_html_e( 'Prevent FOUC', 'tv-gsap' ); ?></label>
				</div>
			</div>
			<div class="tv-io"><a class="button" href="<?php echo esc_url( $this->export_all_url() ); ?>"><?php esc_html_e( 'Export all timelines', 'tv-gsap' ); ?></a><button type="button" class="button" data-export><?php esc_html_e( 'Export this timeline', 'tv-gsap' ); ?></button><button type="button" class="button" data-import><?php esc_html_e( 'Import JSON', 'tv-gsap' ); ?></button><input type="file" accept="application/json,.json" data-import-file hidden></div>

			<details class="tv-settings"><summary><?php esc_html_e( 'Timeline & ScrollTrigger settings', 'tv-gsap' ); ?></summary>
				<div class="tv-grid">
					<label><span>Timeline delay (seconds)</span><input type="number" step="0.05" min="0" data-path="timeline.delay"></label>
					<label><span>Repeat</span><input type="number" step="1" data-path="timeline.repeat"></label>
					<label><span>Repeat delay</span><input type="number" step="0.1" data-path="timeline.repeatDelay"></label>
					<label class="tv-check"><input type="checkbox" data-path="timeline.yoyo"> Yoyo</label>
					<label><span>Start</span><input data-path="scrollTrigger.start"></label>
					<label><span>End</span><input data-path="scrollTrigger.end"></label>
					<label><span>Toggle actions</span><input data-path="scrollTrigger.toggleActions"></label>
					<label><span>Scrub</span><input data-path="scrollTrigger.scrub" placeholder="false, true, or seconds"></label>
					<label class="tv-check"><input type="checkbox" data-path="scrollTrigger.pin"> Pin</label>
					<label class="tv-check"><input type="checkbox" data-path="scrollTrigger.markers"> Markers</label>
				</div>
			</details>

			<div class="tv-heading"><div><h3><?php esc_html_e( 'Animations', 'tv-gsap' ); ?></h3><p><?php esc_html_e( 'Animations run in the order shown below.', 'tv-gsap' ); ?></p></div><button type="button" class="button button-primary" data-add-step>+ <?php esc_html_e( 'Add animation', 'tv-gsap' ); ?></button></div>
			<div data-step-list></div>
			<input type="hidden" name="tv_gsap_config" data-config-input value="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
			<details class="tv-selector-help" open>
				<summary><?php esc_html_e( 'How scopes and selectors work', 'tv-gsap' ); ?></summary>
				<div class="tv-help-content">
					<p>Enter one target per line using <code>scope | CSS selector</code>. Multiple lines are combined into one GSAP target array.</p>
					<table><thead><tr><th>Scope</th><th>Starting point</th><th>Example</th></tr></thead><tbody>
						<tr><td><code>document</code></td><td>The entire page</td><td><code>document | .site-menu</code></td></tr>
						<tr><td><code>trigger</code></td><td>The bound trigger</td><td><code>trigger | &amp;</code> or <code>trigger | .icon</code></td></tr>
						<tr><td><code>eventTarget</code></td><td>The event receiver</td><td><code>eventTarget | &amp;</code></td></tr>
						<tr><td><code>children</code></td><td>Any trigger descendant</td><td><code>children | .card__image</code></td></tr>
						<tr><td><code>directChildren</code></td><td>Immediate children</td><td><code>directChildren | .item</code></td></tr>
						<tr><td><code>parent</code></td><td>Direct parent</td><td><code>parent | .card</code></td></tr>
						<tr><td><code>closest</code></td><td>Trigger, then ancestors</td><td><code>closest | .menu-wrapper</code></td></tr>
						<tr><td><code>siblings</code></td><td>Other elements under the same parent</td><td><code>siblings | .menu-item</code></td></tr>
					</tbody></table>
					<h4>Dynamic selectors from trigger attributes</h4>
					<p>For a trigger with <code>data-target-menu="main"</code>, target the matching menu with:</p>
					<pre>document | .menu[data-menu="{trigger.targetMenu}"]</pre>
					<p>The Bricksforge-style form also works: <code>document | .menu[data-menu="trigger.targetMenu"]</code>. Access any HTML attribute with <code>{trigger.attr:aria-controls}</code>. Enable <strong>Handle triggers separately</strong> when matching multiple triggers.</p>
					<p>Exclude matches with a third section: <code>siblings | .menu-item | exclude: .is-active</code>.</p>
				</div>
			</details>
		</div>
		<?php
	}

	public function save_timeline( $post_id ) {
		if ( ! isset( $_POST['tv_gsap_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tv_gsap_nonce'] ) ), 'tv_gsap_save' ) ) return;
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
		if ( ! current_user_can( 'edit_post', $post_id ) || ! isset( $_POST['tv_gsap_config'] ) ) return;

		$decoded = json_decode( wp_unslash( $_POST['tv_gsap_config'] ), true );
		if ( is_array( $decoded ) ) {
			update_post_meta( $post_id, self::META_KEY, $this->sanitize_config( $this->restore_config_keys( $decoded ) ) );
		}
	}

	private function sanitize_config( $value, $key = '' ) {
		if ( is_array( $value ) ) {
			$out = array();
			foreach ( $value as $k => $v ) {
				// Configuration keys are case-sensitive (for example easeReverse and toVars).
				$clean_key = is_int( $k ) ? $k : preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $k );
				$out[ $clean_key ] = $this->sanitize_config( $v, (string) $k );
			}
			return $out;
		}
		if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) || null === $value ) return $value;
		if ( in_array( $key, array( 'selector', 'exclude', 'eventName' ), true ) ) return sanitize_text_field( $value );
		return sanitize_textarea_field( (string) $value );
	}

	/**
	 * Recover configurations saved by 0.1.0, whose sanitizer lowercased keys.
	 */
	private function restore_config_keys( $value ) {
		$key_map = array(
			'respectreducedmotion' => 'respectReducedMotion',
			'reverseonleave'       => 'reverseOnLeave',
			'eventoptions'         => 'eventOptions',
			'repeatdelay'          => 'repeatDelay',
			'scrolltrigger'        => 'scrollTrigger',
			'toggleactions'        => 'toggleActions',
			'triggersselector'     => 'triggerSelector',
			'triggerselector'      => 'triggerSelector',
			'fromvars'             => 'fromVars',
			'tovars'               => 'toVars',
			'splittext'            => 'splitText',
			'autosplit'            => 'autoSplit',
			'easereverse'          => 'easeReverse',
			'eventname'            => 'eventName',
			'clickaction'          => 'clickAction',
			'clicktogglereverse'   => 'clickToggleReverse',
			'clickrestart'         => 'clickRestart',
			'directchildren'       => 'directChildren',
			'eventtarget'          => 'eventTarget',
		);
		$out = array();
		foreach ( $value as $key => $item ) {
			$restored_key = is_string( $key ) && isset( $key_map[ $key ] ) ? $key_map[ $key ] : $key;
			$out[ $restored_key ] = is_array( $item ) ? $this->restore_config_keys( $item ) : $item;
		}
		return $out;
	}

	public function admin_assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || self::POST_TYPE !== $screen->post_type ) return;
		wp_enqueue_style( 'tv-gsap-admin', TV_GSAP_URL . 'assets/admin.css', array(), TV_GSAP_VERSION );
		wp_enqueue_script( 'tv-gsap-admin', TV_GSAP_URL . 'assets/admin.js', array(), TV_GSAP_VERSION, true );
	}

	public function frontend_assets() {
		if ( is_admin() ) return;
		$posts = get_posts( array( 'post_type' => self::POST_TYPE, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'menu_order date', 'order' => 'ASC' ) );
		$configs = array();
		foreach ( $posts as $post ) {
			$config = get_post_meta( $post->ID, self::META_KEY, true );
			$config = is_array( $config ) ? $this->restore_config_keys( $config ) : $config;
			if ( is_array( $config ) && ! empty( $config['enabled'] ) ) { $config['id'] = $post->ID; $config['name'] = $post->post_title; $configs[] = $config; }
		}
		if ( ! $configs ) return;

		$base = TV_GSAP_URL . 'vendor/gsap/';
		wp_enqueue_script( 'gsap', $base . 'gsap.min.js', array(), '3.15.0', true );
		wp_enqueue_script( 'gsap-scrolltrigger', $base . 'ScrollTrigger.min.js', array( 'gsap' ), '3.15.0', true );
		wp_enqueue_script( 'gsap-splittext', $base . 'SplitText.min.js', array( 'gsap' ), '3.15.0', true );
		wp_enqueue_script( 'tv-gsap-runtime', TV_GSAP_URL . 'assets/runtime.js', array( 'gsap', 'gsap-scrolltrigger', 'gsap-splittext' ), TV_GSAP_VERSION, true );
		wp_add_inline_script( 'tv-gsap-runtime', 'window.TVGSAP_CONFIG=' . wp_json_encode( $configs ) . ';', 'before' );
	}

	public function fouc_guard() {
		if ( is_admin() ) return;
		$posts = get_posts( array( 'post_type' => self::POST_TYPE, 'post_status' => 'publish', 'numberposts' => -1 ) );
		$selectors = array();
		foreach ( $posts as $post ) {
			$config = get_post_meta( $post->ID, self::META_KEY, true );
			if ( ! is_array( $config ) || empty( $config['enabled'] ) || empty( $config['preventFouc'] ) ) continue;
			$selector = ! empty( $config['foucSelector'] ) ? $config['foucSelector'] : ( isset( $config['trigger']['selector'] ) ? $config['trigger']['selector'] : '' );
			if ( $selector ) $selectors[] = preg_replace( '/<\/?(?:style|script)\b/i', '', sanitize_text_field( $selector ) );
		}
		if ( ! $selectors ) return;
		$guarded = array_map( function( $selector ) { return 'html.tv-gsap-loading ' . $selector; }, array_unique( $selectors ) );
		// Selectors are sanitized above and tag-breaking sequences are removed.
		echo '<style id="tv-gsap-fouc">' . implode( ',', $guarded ) . '{visibility:hidden!important}</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<script>document.documentElement.classList.add("tv-gsap-loading");setTimeout(function(){document.documentElement.classList.remove("tv-gsap-loading")},4000);</script>';
	}

	public function anchor_shortcode( $atts, $content = '' ) {
		$atts = shortcode_atts( array( 'name' => '', 'tag' => 'div', 'class' => '' ), $atts );
		$tag = tag_escape( $atts['tag'] );
		if ( ! in_array( $tag, array( 'div', 'span', 'section' ), true ) ) $tag = 'div';
		return sprintf( '<%1$s data-tv-gsap="%2$s" class="%3$s">%4$s</%1$s>', $tag, esc_attr( $atts['name'] ), esc_attr( $atts['class'] ), do_shortcode( $content ) );
	}

	public function register_bricks_element() {
		if ( class_exists( '\\Bricks\\Elements' ) ) {
			\Bricks\Elements::register_element( __DIR__ . '/includes/class-tv-gsap-bricks-anchor.php' );
		}
	}
}

new TV_GSAP_Animator();

register_activation_hook( __FILE__, function() { ( new TV_GSAP_Animator() )->register_post_type(); flush_rewrite_rules(); } );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
