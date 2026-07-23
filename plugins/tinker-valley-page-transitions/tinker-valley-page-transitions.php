<?php
/**
 * Plugin Name: Tinker Valley Page Transitions
 * Description: GSAP-powered page exit and entry animations for Tinker Valley GSAP Animator.
 * Version: 0.4.11
 * Author: Tinker Valley
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Requires Plugins: tinker-valley-gsap
 * Update URI: https://github.com/tinkervalley/tinker-valley-gsap
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'TVPT_VERSION', '0.4.11' );
define( 'TVPT_FILE', __FILE__ );
define( 'TVPT_URL', plugin_dir_url( __FILE__ ) );

require_once __DIR__ . '/includes/class-tv-github-release-updater.php';

final class TV_Page_Transitions {
	const POST_TYPE = 'tv_gsap_transition';
	const META_KEY = '_tvpt_config';

	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
		add_action( 'admin_notices', array( $this, 'dependency_notice' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'frontend_assets' ), 20 );
		add_action( 'wp_head', array( $this, 'early_transition_style' ), 1 );
	}

	private function base_active() { return defined( 'TV_GSAP_FILE' ) && defined( 'TV_GSAP_VERSION' ); }

	public function dependency_notice() {
		if ( $this->base_active() || ! current_user_can( 'activate_plugins' ) ) return;
		echo '<div class="notice notice-error"><p><strong>Tinker Valley Page Transitions</strong> requires Tinker Valley GSAP Animator.</p></div>';
	}

	public function register_post_type() {
		register_post_type( self::POST_TYPE, array(
			'labels' => array( 'name' => __( 'Page Transitions', 'tvpt' ), 'singular_name' => __( 'Page Transition', 'tvpt' ), 'add_new_item' => __( 'Add Page Transition', 'tvpt' ), 'edit_item' => __( 'Edit Page Transition', 'tvpt' ) ),
			'public' => false, 'show_ui' => true,
			'show_in_menu' => 'edit.php?post_type=tv_gsap_timeline',
			'supports' => array( 'title' ), 'show_in_rest' => false,
			'capability_type' => 'post', 'map_meta_cap' => true,
		) );
	}

	private function defaults() {
		return array(
			'enabled' => true, 'condition' => 'all',
			'links' => array( 'selector' => 'a[href]', 'exclude' => '.no-transition, [download], [target="_blank"]', 'destination' => '', 'sameOrigin' => true ),
			'navigation' => array(
				'timeout' => 2500, 'scrollTop' => true, 'waitForLoad' => true, 'bridgeBackground' => true,
				'transitionBackground' => false, 'backgroundColor' => '#111111',
				'backgroundExitEase' => 'expo.out', 'backgroundExitDuration' => 100,
			),
			'native' => array( 'enabled' => false, 'duration' => 0.8, 'easing' => 'cubic-bezier(0.16, 1, 0.3, 1)' ),
			'overlay' => array( 'enabled' => false, 'color' => '#111111', 'className' => 'tvpt-overlay' ),
			'pageTarget' => 'document | body > *',
			'exit' => array(
				array( 'name' => 'Blur, fade and lift current page', 'method' => 'to', 'target' => 'document | body > *', 'excludeOverlay' => true, 'position' => 0, 'vars' => array( 'filter' => 'blur(12px)', 'autoAlpha' => 0, 'y' => -24, 'duration' => 0.45, 'ease' => 'power2.in' ) ),
			),
			'enter' => array(
				array( 'name' => 'Unblur, fade and lift new page', 'method' => 'fromTo', 'target' => 'document | body > *', 'excludeOverlay' => true, 'position' => 0, 'fromVars' => array( 'filter' => 'blur(12px)', 'autoAlpha' => 0, 'y' => 24 ), 'vars' => array( 'filter' => 'blur(0px)', 'autoAlpha' => 1, 'y' => 0, 'duration' => 0.65, 'ease' => 'expo.out', 'clearProps' => 'filter,opacity,visibility,transform' ) ),
			),
		);
	}

	public function add_meta_box() { add_meta_box( 'tvpt-builder', __( 'Page Transition Builder', 'tvpt' ), array( $this, 'render_editor' ), self::POST_TYPE, 'normal', 'high' ); }

	public function render_editor( $post ) {
		wp_nonce_field( 'tvpt_save', 'tvpt_nonce' );
		$stored = get_post_meta( $post->ID, self::META_KEY, true );
		$defaults = $this->defaults();
		$config = is_array( $stored ) ? wp_parse_args( $stored, $defaults ) : $defaults;
		foreach ( array( 'links', 'navigation', 'native', 'overlay' ) as $section ) {
			$config[ $section ] = wp_parse_args( isset( $config[ $section ] ) && is_array( $config[ $section ] ) ? $config[ $section ] : array(), $defaults[ $section ] );
		}
		// Preserve the previous DOM-ready entry timing for transitions saved before 0.4.0.
		if ( is_array( $stored ) && ( ! isset( $stored['navigation'] ) || ! is_array( $stored['navigation'] ) || ! array_key_exists( 'waitForLoad', $stored['navigation'] ) ) ) $config['navigation']['waitForLoad'] = false;
		// Animation lists are ordered numeric arrays. Never merge them with defaults.
		if ( is_array( $stored ) && array_key_exists( 'exit', $stored ) ) $config['exit'] = is_array( $stored['exit'] ) ? $stored['exit'] : array();
		if ( is_array( $stored ) && array_key_exists( 'enter', $stored ) ) $config['enter'] = is_array( $stored['enter'] ) ? $stored['enter'] : array();
		?>
		<div id="tvpt-app" data-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
			<section class="tvpt-quick-setup">
				<div><h2><?php esc_html_e( 'Quick setup', 'tvpt' ); ?></h2><p><?php esc_html_e( 'Choose a complete transition, then fine-tune its animations below. Applying a preset replaces the current exit and entry animation lists.', 'tvpt' ); ?></p></div>
				<label><span><?php esc_html_e( 'Page content target', 'tvpt' ); ?></span><input data-path="pageTarget" placeholder="document | body > *"><small><?php esc_html_e( 'Use document | #brx-content to animate only the Bricks content wrapper.', 'tvpt' ); ?></small></label>
				<div class="tvpt-presets">
					<button type="button" class="button button-primary" data-preset="blur"><?php esc_html_e( 'Blur + fade + lift', 'tvpt' ); ?></button>
					<button type="button" class="button" data-preset="fade"><?php esc_html_e( 'Simple fade', 'tvpt' ); ?></button>
					<button type="button" class="button" data-preset="slide"><?php esc_html_e( 'Fade + slide', 'tvpt' ); ?></button>
					<button type="button" class="button" data-preset="overlay"><?php esc_html_e( 'Overlay wipe', 'tvpt' ); ?></button>
				</div>
			</section>
			<div class="tvpt-grid">
				<label><span>Link selector</span><input data-path="links.selector"></label>
				<label><span>Exclude selectors</span><input data-path="links.exclude"></label>
				<label><span>Destination URL contains</span><input data-path="links.destination" placeholder="Optional: /projects/"></label>
				<label><span>Screen condition</span><select data-path="condition"><option value="all">All screens</option><option value="desktop">Desktop (992px+)</option><option value="aboveMobile">Larger than mobile landscape (768px+)</option><option value="tabletDown">Tablet & smaller (&lt;992px)</option><option value="mobileDown">Mobile & smaller (&lt;768px)</option><option value="mobilePortrait">Mobile portrait (&lt;478px)</option></select></label>
				<label class="check"><input type="checkbox" data-path="links.sameOrigin"> Same-origin links only</label>
				<label class="check"><input type="checkbox" data-path="navigation.scrollTop"> Scroll new page to top</label>
				<label class="check"><input type="checkbox" data-path="navigation.waitForLoad"> Wait for full page load before entry</label>
				<label class="check"><input type="checkbox" data-path="navigation.bridgeBackground"> Bridge background color between pages</label>
				<label class="check"><input type="checkbox" data-path="navigation.transitionBackground"> Use custom fade background</label>
				<label><span>Fade background color</span><input type="color" data-path="navigation.backgroundColor"><small>Shown behind targets such as <code>#brx-content</code>, <code>#brx-header</code>, and <code>#brx-footer</code>.</small></label>
				<label><span>Exit background ease</span><input data-path="navigation.backgroundExitEase" placeholder="expo.out"><small><code>expo.out</code> reaches the chosen color early and prevents the original background peeking through.</small></label>
				<label><span>Exit background duration (%)</span><input type="number" min="1" max="100" step="1" data-path="navigation.backgroundExitDuration"><small><code>100</code> matches the exit timeline. Try <code>40</code> to finish the color change sooner.</small></label>
			</div>
			<details class="tvpt-advanced">
				<summary><?php esc_html_e( 'Overlay, native transitions, and safety options', 'tvpt' ); ?></summary>
				<div class="tvpt-grid">
					<label class="check"><input type="checkbox" data-path="overlay.enabled"> Use transition overlay</label>
					<label data-overlay-only><span>Overlay color</span><input type="color" data-path="overlay.color"></label>
					<label><span>Safety timeout (ms)</span><input type="number" step="any" data-path="navigation.timeout"></label>
					<label class="check"><input type="checkbox" data-path="native.enabled"> Enable native shared-element transitions</label>
					<label><span>Native duration (seconds)</span><input type="number" step="any" data-path="native.duration"></label>
					<label><span>Native easing</span><input data-path="native.easing"></label>
				</div>
			</details>
			<div class="tvpt-note"><strong>How it flows:</strong> current-page exit animations finish, the link is followed, then destination-page entry animations run. Targets use <code>document | .selector</code>, <code>clicked | &amp;</code>, <code>trigger | .child</code>, or—when enabled—<code>overlay | &amp;</code>.</div>
			<div class="tvpt-columns">
				<section><div class="heading"><div><h3>1. Current page exits</h3><p>Runs after the click and before navigation.</p></div><button type="button" class="button" data-add="exit">+ Add animation</button></div><div data-list="exit"></div></section>
				<section><div class="heading"><div><h3>2. New page enters</h3><p>Runs after the destination is ready.</p></div><button type="button" class="button" data-add="enter">+ Add animation</button></div><div data-list="enter"></div></section>
			</div>
			<details class="tvpt-guide" open><summary>How to build a page transition</summary><div>
				<h3>1. Choose which links use this transition</h3>
				<p><strong>Link selector</strong> accepts CSS such as <code>a[href]</code>, <code>.project-card a</code>, or <code>[data-page-transition]</code>. Use <strong>Destination URL contains</strong> to restrict matching URLs. Add <code>.no-transition</code> to any link that should navigate normally.</p>
				<h3>2. Choose an animation target</h3>
				<p>Enable <strong>Use custom fade background</strong> to add an automatic body-background animation to both timelines. On exit, GSAP animates the body to the chosen color using the configured background ease and duration percentage. The default <code>expo.out</code> ease reaches the color early while still running across the full exit. On entrance, the body animates from that color back to the destination background using the entrance duration and ease. Both background animations begin at timeline position <code>0</code>. This works well with targets such as <code>document | #brx-content, #brx-header, #brx-footer</code>.</p>
				<table><thead><tr><th>Target</th><th>Meaning</th></tr></thead><tbody>
					<tr><td><code>clicked | &amp;</code></td><td>The link or card that was clicked.</td></tr>
					<tr><td><code>trigger | .image</code></td><td>An element inside the clicked link.</td></tr>
					<tr><td><code>document | #brx-content</code></td><td>The main Bricks content wrapper. Recommended for most page fades.</td></tr>
					<tr><td><code>document | body &gt; *</code></td><td>Every direct child of <code>body</code>, including header, content, and footer. <code>&gt;</code> means direct children; <code>*</code> means any element.</td></tr>
					<tr><td><code>document | header, main, footer</code></td><td>Several page regions as one GSAP target array.</td></tr>
					<tr><td><code>overlay | &amp;</code></td><td>The generated transition overlay.</td></tr>
				</tbody></table>
				<p>Keep <strong>Exclude transition overlay</strong> enabled for broad selectors such as <code>body &gt; *</code>. Animations using <code>overlay | &amp;</code> always receive the overlay.</p>
				<h3>3. Add properties and publish</h3>
				<pre>opacity: 0
y: -40
duration: 0.5
ease: power3.inOut</pre>
				<p>Exit animations run before navigation; entry animations run on the destination. Timeline positions accept <code>0</code>, <code>&gt;</code>, <code>&lt;</code>, and values such as <code>+=0.2</code>. Only published transitions run.</p>
				<h3>Native shared-element transitions</h3>
				<p>Enable the native option and assign the same unique CSS property to the source and destination elements: <code>view-transition-name: project-42</code>. In Bricks, use dynamic data such as <code>view-transition-name: project-{post_id}</code>. Names must be unique within each page. Supported browsers morph matching elements; other browsers use the GSAP fallback above.</p>
			</div></details>
			<input type="hidden" name="tvpt_config" data-output>
		</div>
		<?php
	}

	public function save( $post_id ) {
		if ( ! isset( $_POST['tvpt_nonce'], $_POST['tvpt_config'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tvpt_nonce'] ) ), 'tvpt_save' ) ) return;
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
		if ( ! current_user_can( 'edit_post', $post_id ) ) return;
		$data = json_decode( wp_unslash( $_POST['tvpt_config'] ), true );
		if ( is_array( $data ) ) update_post_meta( $post_id, self::META_KEY, $this->sanitize( $data ) );
	}

	private function sanitize( $value ) {
		if ( is_array( $value ) ) { $out = array(); foreach ( $value as $key => $item ) { $clean = is_int( $key ) ? $key : preg_replace( '/[^A-Za-z0-9_-]/', '', $key ); $out[ $clean ] = $this->sanitize( $item ); } return $out; }
		if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) || null === $value ) return $value;
		return sanitize_textarea_field( (string) $value );
	}

	public function admin_assets() {
		$screen = get_current_screen(); if ( ! $screen || self::POST_TYPE !== $screen->post_type ) return;
		wp_enqueue_style( 'tvpt-admin', TVPT_URL . 'assets/admin.css', array(), TVPT_VERSION );
		wp_enqueue_script( 'tvpt-admin', TVPT_URL . 'assets/admin.js', array(), TVPT_VERSION, true );
	}

	private function published_configs() {
		$posts = get_posts( array( 'post_type' => self::POST_TYPE, 'post_status' => 'publish', 'numberposts' => -1 ) ); $configs = array();
		foreach ( $posts as $post ) { $config = get_post_meta( $post->ID, self::META_KEY, true ); if ( is_array( $config ) && ! empty( $config['enabled'] ) ) { $config['id'] = $post->ID; $config['name'] = $post->post_title; $configs[] = $config; } }
		return $configs;
	}

	public function frontend_assets() {
		if ( is_admin() || ! $this->base_active() ) return; $configs = $this->published_configs(); if ( ! $configs ) return;
		$base = plugin_dir_url( TV_GSAP_FILE ) . 'vendor/gsap/';
		wp_enqueue_script( 'gsap', $base . 'gsap.min.js', array(), '3.15.0', true );
		wp_enqueue_script( 'tvpt-runtime', TVPT_URL . 'assets/runtime.js', array( 'gsap' ), TVPT_VERSION, true );
		wp_add_inline_script( 'tvpt-runtime', 'window.TVPT_CONFIG=' . wp_json_encode( $configs ) . ';', 'before' );
	}

	public function early_transition_style() {
		if ( is_admin() || ! $this->base_active() ) return;
		$native_enabled = false;
		foreach ( $this->published_configs() as $config ) { if ( ! empty( $config['native']['enabled'] ) ) { $native_enabled = true; break; } }
		$native_css = $native_enabled ? '@view-transition{navigation:auto}::view-transition-group(*){animation-duration:var(--tvpt-native-duration,.8s);animation-timing-function:var(--tvpt-native-easing,cubic-bezier(.16,1,.3,1))}' : '';
		echo '<style id="tvpt-early">' . $native_css . '.tvpt-overlay{position:fixed;inset:0;z-index:2147483000;pointer-events:none;transform:scaleY(0)}html.tvpt-transition-background,html.tvpt-transition-background body{background-color:var(--tvpt-transition-color,#fff)!important}html.tvpt-entering.tvpt-bridge-background:not(.tvpt-has-cover){background:var(--tvpt-entry-color,#fff)}html.tvpt-entering:not(.tvpt-has-cover) body{visibility:hidden}html.tvpt-entering.tvpt-has-cover::before{content:"";position:fixed;inset:0;z-index:2147483001;pointer-events:none;background:var(--tvpt-entry-color,#111)}</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<script>try{var s=JSON.parse(sessionStorage.getItem("tvpt:navigation")||"null");if(s&&!s.native){document.documentElement.classList.add("tvpt-entering");if(s.transitionColor){document.documentElement.style.setProperty("--tvpt-transition-color",s.transitionColor);document.documentElement.classList.add("tvpt-transition-background")}if(s.cover){document.documentElement.style.setProperty("--tvpt-entry-color",s.color||"#111");document.documentElement.classList.add("tvpt-has-cover")}else if(s.bridgeBackground!==false){document.documentElement.style.setProperty("--tvpt-entry-color",s.transitionColor||s.pageColor||s.themeColor||"#fff");document.documentElement.classList.add("tvpt-bridge-background")}}if(s&&s.native){document.documentElement.style.setProperty("--tvpt-native-duration",(s.nativeDuration||.8)+"s");document.documentElement.style.setProperty("--tvpt-native-easing",s.nativeEasing||"cubic-bezier(.16,1,.3,1)")}if(s&&s.themeColor){var lock=function(m){if(m&&m.name==="theme-color"&&!m.hasAttribute("data-tvpt-theme-lock")){m.setAttribute("data-tvpt-original-theme",m.content||"");m.content=s.themeColor}};document.querySelectorAll("meta[name=theme-color]").forEach(lock);var own=document.createElement("meta");own.name="theme-color";own.content=s.themeColor;own.setAttribute("data-tvpt-theme-lock","1");document.head.appendChild(own);window.__tvptThemeObserver=new MutationObserver(function(rs){rs.forEach(function(r){r.addedNodes.forEach(function(n){if(n.nodeType===1&&n.matches&&n.matches("meta[name=theme-color]"))lock(n)})})});window.__tvptThemeObserver.observe(document.head,{childList:true})}}catch(e){}</script>';
	}
}

new TV_Page_Transitions();

new TV_GitHub_Release_Updater( array(
	'plugin_file' => TVPT_FILE,
	'version'     => TVPT_VERSION,
	'repository'  => 'tinkervalley/tinker-valley-gsap',
	'tag_prefix'  => 'page-transitions-v',
	'asset_name'  => 'tinker-valley-page-transitions.zip',
	'name'        => 'Tinker Valley Page Transitions',
) );
