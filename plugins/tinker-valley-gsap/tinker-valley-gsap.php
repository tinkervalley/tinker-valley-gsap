<?php
/**
 * Plugin Name: Tinker Valley GSAP Animator
 * Description: Visual GSAP timelines for WordPress and Bricks with scoped selector arrays, ScrollTrigger and SplitText.
 * Version: 0.8.12
 * Author: Tinker Valley
 * Text Domain: tv-gsap
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Update URI: https://github.com/tinkervalley/tinker-valley-gsap
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TV_GSAP_VERSION', '0.8.12' );
define( 'TV_GSAP_FILE', __FILE__ );
define( 'TV_GSAP_URL', plugin_dir_url( __FILE__ ) );

require_once __DIR__ . '/includes/class-tv-github-release-updater.php';

final class TV_GSAP_Animator {
	const POST_TYPE = 'tv_gsap_timeline';
	const META_KEY  = '_tv_gsap_config';

	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save_timeline' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
		add_action( 'admin_menu', array( $this, 'admin_menu' ) );
		add_action( 'wp_ajax_tv_gsap_workspace', array( $this, 'workspace_request' ) );
		add_action( 'admin_post_tv_gsap_import', array( $this, 'import_timeline' ) );
		add_action( 'admin_post_tv_gsap_export_all', array( $this, 'export_all' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'frontend_assets' ) );
		add_action( 'wp_head', array( $this, 'fouc_guard' ), 1 );
		add_shortcode( 'tv_gsap_anchor', array( $this, 'anchor_shortcode' ) );
		add_action( 'init', array( $this, 'register_bricks_element' ), 20 );
		add_filter( 'manage_edit-' . self::POST_TYPE . '_columns', array( $this, 'timeline_columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'timeline_column_content' ), 10, 2 );
		add_action( 'manage_posts_extra_tablenav', array( $this, 'render_label_filters' ) );
		add_action( 'pre_get_posts', array( $this, 'filter_timelines_by_label' ) );
		add_action( 'tv_gsap_folder_add_form_fields', array( $this, 'render_add_label_color' ) );
		add_action( 'tv_gsap_folder_edit_form_fields', array( $this, 'render_edit_label_color' ) );
		add_action( 'created_tv_gsap_folder', array( $this, 'save_label_color' ) );
		add_action( 'edited_tv_gsap_folder', array( $this, 'save_label_color' ) );
		add_action( 'admin_notices', array( $this, 'import_notice' ) );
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
					'name'                       => __( 'Timeline Labels', 'tv-gsap' ),
					'singular_name'              => __( 'Timeline Label', 'tv-gsap' ),
					'menu_name'                  => __( 'Labels', 'tv-gsap' ),
					'all_items'                  => __( 'All Labels', 'tv-gsap' ),
					'edit_item'                  => __( 'Edit Label', 'tv-gsap' ),
					'update_item'                => __( 'Update Label', 'tv-gsap' ),
					'add_new_item'               => __( 'Add New Label', 'tv-gsap' ),
					'new_item_name'              => __( 'New Label Name', 'tv-gsap' ),
					'search_items'               => __( 'Search Labels', 'tv-gsap' ),
					'popular_items'              => __( 'Popular Labels', 'tv-gsap' ),
					'separate_items_with_commas' => __( 'Separate labels with commas', 'tv-gsap' ),
					'add_or_remove_items'        => __( 'Add or remove labels', 'tv-gsap' ),
					'choose_from_most_used'      => __( 'Choose from the most used labels', 'tv-gsap' ),
				),
				'public'            => false,
				'show_ui'           => true,
				'show_admin_column' => false,
				'show_in_rest'      => false,
				'hierarchical'      => false,
				'rewrite'           => false,
			)
		);
	}

	public function timeline_columns( $columns ) {
		$updated = array();
		foreach ( $columns as $key => $label ) {
			$updated[ $key ] = $label;
			if ( 'title' === $key ) {
				$updated['tv_gsap_labels'] = __( 'Labels', 'tv-gsap' );
			}
		}
		return $updated;
	}

	public function timeline_column_content( $column, $post_id ) {
		if ( 'tv_gsap_labels' !== $column ) return;
		$terms = wp_get_post_terms( $post_id, 'tv_gsap_folder' );
		if ( is_wp_error( $terms ) || ! $terms ) {
			echo '<span class="tv-no-label">' . esc_html__( 'Unlabelled', 'tv-gsap' ) . '</span>';
			return;
		}
		foreach ( $terms as $term ) {
			$color = $this->label_color( $term->term_id );
			$url   = add_query_arg(
				array( 'post_type' => self::POST_TYPE, 'tv_gsap_label' => $term->term_id ),
				admin_url( 'edit.php' )
			);
			echo '<a class="tv-label-pill" style="--tv-label-color:' . esc_attr( $color ) . ';--tv-label-text:' . esc_attr( $this->label_text_color( $color ) ) . '" href="' . esc_url( $url ) . '">' . esc_html( $term->name ) . '</a> ';
		}
	}

	public function render_label_filters( $which ) {
		$screen = get_current_screen();
		if ( 'top' !== $which || ! $screen || self::POST_TYPE !== $screen->post_type ) return;
		$terms = get_terms( array( 'taxonomy' => 'tv_gsap_folder', 'hide_empty' => false, 'orderby' => 'name' ) );
		if ( is_wp_error( $terms ) || ! $terms ) return;
		$current  = isset( $_GET['tv_gsap_label'] ) ? absint( $_GET['tv_gsap_label'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$base_url = add_query_arg( 'post_type', self::POST_TYPE, admin_url( 'edit.php' ) );
		echo '<div class="tv-label-filters" aria-label="' . esc_attr__( 'Filter timelines by label', 'tv-gsap' ) . '">';
		echo '<a class="tv-label-pill tv-label-all' . ( 0 === $current ? ' is-selected' : '' ) . '" href="' . esc_url( $base_url ) . '">' . esc_html__( 'All', 'tv-gsap' ) . '</a>';
		foreach ( $terms as $term ) {
			$color = $this->label_color( $term->term_id );
			$url   = add_query_arg( 'tv_gsap_label', $term->term_id, $base_url );
			echo '<a class="tv-label-pill' . ( $current === (int) $term->term_id ? ' is-selected' : '' ) . '" style="--tv-label-color:' . esc_attr( $color ) . ';--tv-label-text:' . esc_attr( $this->label_text_color( $color ) ) . '" href="' . esc_url( $url ) . '">' . esc_html( $term->name ) . '<span class="tv-label-count">' . esc_html( (string) $term->count ) . '</span></a>';
		}
		echo '</div>';
	}

	public function filter_timelines_by_label( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || self::POST_TYPE !== $query->get( 'post_type' ) ) return;
		$term_id = isset( $_GET['tv_gsap_label'] ) ? absint( $_GET['tv_gsap_label'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! $term_id ) return;
		$query->set(
			'tax_query',
			array(
				array(
					'taxonomy' => 'tv_gsap_folder',
					'field'    => 'term_id',
					'terms'    => $term_id,
				),
			)
		);
	}

	public function render_add_label_color() {
		?>
		<div class="form-field term-tv-gsap-color-wrap">
			<label for="tv-gsap-label-color"><?php esc_html_e( 'Pill color', 'tv-gsap' ); ?></label>
			<input type="color" id="tv-gsap-label-color" name="tv_gsap_label_color" value="#6d4aff">
			<p><?php esc_html_e( 'Used for this label on timeline screens.', 'tv-gsap' ); ?></p>
		</div>
		<?php
	}

	public function render_edit_label_color( $term ) {
		$color = $this->label_color( $term->term_id );
		?>
		<tr class="form-field term-tv-gsap-color-wrap">
			<th scope="row"><label for="tv-gsap-label-color"><?php esc_html_e( 'Pill color', 'tv-gsap' ); ?></label></th>
			<td><input type="color" id="tv-gsap-label-color" name="tv_gsap_label_color" value="<?php echo esc_attr( $color ); ?>"><p class="description"><?php esc_html_e( 'Used for this label on timeline screens.', 'tv-gsap' ); ?></p></td>
		</tr>
		<?php
	}

	public function save_label_color( $term_id ) {
		if ( ! current_user_can( 'manage_categories' ) ) return;
		if ( isset( $_POST['tv_gsap_label_color'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$color = sanitize_hex_color( wp_unslash( $_POST['tv_gsap_label_color'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( $color ) update_term_meta( $term_id, 'tv_gsap_color', $color );
			return;
		}
		if ( ! get_term_meta( $term_id, 'tv_gsap_color', true ) ) {
			update_term_meta( $term_id, 'tv_gsap_color', $this->label_color( $term_id ) );
		}
	}

	private function label_color( $term_id ) {
		$stored = sanitize_hex_color( get_term_meta( $term_id, 'tv_gsap_color', true ) );
		if ( $stored ) return $stored;
		$palette = array( '#6d4aff', '#147d64', '#b54708', '#b4235d', '#175cd3', '#7a5af8', '#027a9b', '#a15c00', '#344054', '#c4320a' );
		return $palette[ absint( $term_id ) % count( $palette ) ];
	}

	private function label_text_color( $hex ) {
		$hex = ltrim( $hex, '#' );
		$r = hexdec( substr( $hex, 0, 2 ) );
		$g = hexdec( substr( $hex, 2, 2 ) );
		$b = hexdec( substr( $hex, 4, 2 ) );
		return ( ( $r * 299 + $g * 587 + $b * 114 ) / 1000 ) > 160 ? '#172033' : '#ffffff';
	}

	public function add_meta_box() {
		add_meta_box( 'tv-gsap-builder', __( 'Timeline Builder', 'tv-gsap' ), array( $this, 'render_builder' ), self::POST_TYPE, 'normal', 'high' );
	}

	public function admin_menu() {
		add_submenu_page(
			'edit.php?post_type=' . self::POST_TYPE,
			__( 'Import Timeline', 'tv-gsap' ),
			__( 'Import', 'tv-gsap' ),
			'edit_posts',
			'tv-gsap-import',
			array( $this, 'render_import_page' ),
			2
		);

		add_submenu_page(
			'edit.php?post_type=' . self::POST_TYPE,
			__( 'Export Timelines', 'tv-gsap' ),
			__( 'Export', 'tv-gsap' ),
			'edit_posts',
			'tv-gsap-export',
			array( $this, 'render_export_page' )
		);
	}

	public function render_import_page() {
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Import GSAP Timeline', 'tv-gsap' ); ?></h1>
			<p><?php esc_html_e( 'Choose one or more single-timeline JSON files. Each valid file creates a separate draft timeline.', 'tv-gsap' ); ?></p>
			<form id="tv-gsap-bulk-import" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
				<input type="hidden" name="action" value="tv_gsap_import">
				<?php wp_nonce_field( 'tv_gsap_import', 'tv_gsap_import_nonce' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="tv-gsap-import-files"><?php esc_html_e( 'Timeline JSON files', 'tv-gsap' ); ?></label></th>
						<td><input id="tv-gsap-import-files" name="tv_gsap_import_files[]" type="file" accept="application/json,.json" multiple required><p class="description"><?php esc_html_e( 'Select several files at once. The maximum number may depend on your server upload settings.', 'tv-gsap' ); ?></p></td>
					</tr>
				</table>
				<div class="tv-import-review" data-import-review hidden>
					<h2><?php esc_html_e( 'Review timeline names', 'tv-gsap' ); ?></h2>
					<p><?php esc_html_e( 'Names found inside the JSON are filled automatically. Rename any timeline and assign its labels before importing; unnamed files use a readable version of their filename.', 'tv-gsap' ); ?> <a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=tv_gsap_folder&post_type=' . self::POST_TYPE ) ); ?>"><?php esc_html_e( 'Manage labels', 'tv-gsap' ); ?></a></p>
					<div data-import-rows></div>
				</div>
				<?php submit_button( __( 'Import timelines', 'tv-gsap' ), 'primary', 'submit', true, array( 'data-import-submit' => '', 'disabled' => 'disabled' ) ); ?>
			</form>
		</div>
		<?php
	}

	public function import_timeline() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to import timelines.', 'tv-gsap' ) );
		}
		check_admin_referer( 'tv_gsap_import', 'tv_gsap_import_nonce' );

		if ( empty( $_FILES['tv_gsap_import_files'] ) || ! isset( $_FILES['tv_gsap_import_files']['error'] ) || ! is_array( $_FILES['tv_gsap_import_files']['error'] ) ) {
			wp_die( esc_html__( 'Choose one or more JSON files to import.', 'tv-gsap' ) );
		}

		$uploads = $_FILES['tv_gsap_import_files']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$errors  = $uploads['error'];
		if ( count( $errors ) > 50 ) {
			wp_die( esc_html__( 'Import no more than 50 timeline files at once.', 'tv-gsap' ) );
		}
		$requested_names = isset( $_POST['tv_gsap_import_names'] ) && is_array( $_POST['tv_gsap_import_names'] ) ? wp_unslash( $_POST['tv_gsap_import_names'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$requested_labels = isset( $_POST['tv_gsap_import_labels'] ) && is_array( $_POST['tv_gsap_import_labels'] ) ? wp_unslash( $_POST['tv_gsap_import_labels'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$prepared = array();

		foreach ( $errors as $index => $upload_error ) {
			$original_name = isset( $uploads['name'][ $index ] ) ? sanitize_file_name( $uploads['name'][ $index ] ) : '';
			if ( UPLOAD_ERR_OK !== (int) $upload_error || empty( $uploads['tmp_name'][ $index ] ) ) {
				wp_die( esc_html( sprintf( __( '%s could not be uploaded.', 'tv-gsap' ), $original_name ?: __( 'A timeline file', 'tv-gsap' ) ) ) );
			}
			if ( ! is_uploaded_file( $uploads['tmp_name'][ $index ] ) || ( isset( $uploads['size'][ $index ] ) && (int) $uploads['size'][ $index ] > 2 * MB_IN_BYTES ) ) {
				wp_die( esc_html( sprintf( __( '%s is invalid or larger than 2 MB.', 'tv-gsap' ), $original_name ?: __( 'A timeline file', 'tv-gsap' ) ) ) );
			}
			$contents = file_get_contents( $uploads['tmp_name'][ $index ] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$decoded  = false !== $contents ? json_decode( $contents, true ) : null;
			if ( ! is_array( $decoded ) || ! isset( $decoded['steps'] ) || ! is_array( $decoded['steps'] ) ) {
				wp_die( esc_html( sprintf( __( '%s is not a valid single-timeline Tinker Valley GSAP import.', 'tv-gsap' ), $original_name ?: __( 'A selected file', 'tv-gsap' ) ) ) );
			}

			$custom_name = isset( $requested_names[ $index ] ) ? sanitize_text_field( (string) $requested_names[ $index ] ) : '';
			$json_name   = isset( $decoded['name'] ) && is_scalar( $decoded['name'] ) ? sanitize_text_field( (string) $decoded['name'] ) : '';
			$file_name   = $this->timeline_name_from_filename( $original_name );
			$name        = $custom_name ?: ( $json_name ?: ( $file_name ?: __( 'New Timeline', 'tv-gsap' ) ) );
			$label_ids   = isset( $requested_labels[ $index ] ) && is_array( $requested_labels[ $index ] ) ? array_map( 'absint', $requested_labels[ $index ] ) : array();
			$label_ids   = array_values(
				array_filter(
					array_unique( $label_ids ),
					function ( $term_id ) {
						$term = get_term( $term_id, 'tv_gsap_folder' );
						return $term && ! is_wp_error( $term );
					}
				)
			);
			unset( $decoded['name'] );
			$prepared[] = array( 'name' => $name, 'config' => $decoded, 'labels' => $label_ids );
		}

		$post_ids = array();
		foreach ( $prepared as $timeline ) {
			$post_id = wp_insert_post(
				array(
					'post_type'   => self::POST_TYPE,
					'post_status' => 'draft',
					'post_title'  => $timeline['name'],
				),
				true
			);
			if ( is_wp_error( $post_id ) ) {
				wp_die( esc_html( $post_id->get_error_message() ) );
			}
			update_post_meta( $post_id, self::META_KEY, $this->sanitize_config( $this->restore_config_keys( $timeline['config'] ) ) );
			if ( $timeline['labels'] ) wp_set_post_terms( $post_id, $timeline['labels'], 'tv_gsap_folder', false );
			$post_ids[] = $post_id;
		}

		if ( 1 === count( $post_ids ) ) {
			wp_safe_redirect( get_edit_post_link( $post_ids[0], 'url' ) );
		} else {
			wp_safe_redirect( add_query_arg( array( 'post_type' => self::POST_TYPE, 'tv_gsap_imported' => count( $post_ids ) ), admin_url( 'edit.php' ) ) );
		}
		exit;
	}

	private function timeline_name_from_filename( $filename ) {
		$name = pathinfo( $filename, PATHINFO_FILENAME );
		$name = preg_replace( '/[-_]+/', ' ', $name );
		$name = preg_replace( '/\s+/', ' ', trim( $name ) );
		return $name ? ucwords( $name ) : '';
	}

	public function import_notice() {
		$screen = get_current_screen();
		if ( ! $screen || self::POST_TYPE !== $screen->post_type || empty( $_GET['tv_gsap_imported'] ) ) return; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$count = absint( $_GET['tv_gsap_imported'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! $count ) return;
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( _n( '%d timeline imported as a draft.', '%d timelines imported as drafts.', $count, 'tv-gsap' ), $count ) ) . '</p></div>';
	}

	private function export_all_url() {
		return wp_nonce_url( admin_url( 'admin-post.php?action=tv_gsap_export_all' ), 'tv_gsap_export_all' );
	}

	public function render_export_page() {
		?>
		<div class="wrap"><h1><?php esc_html_e( 'Export GSAP Timelines', 'tv-gsap' ); ?></h1>
			<p><?php esc_html_e( 'Download every timeline, its publication status, label assignments, and complete animation configuration in one JSON file.', 'tv-gsap' ); ?></p>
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
		$config['name'] = $post->post_title ? $post->post_title : __( 'New Timeline', 'tv-gsap' );
		?>
		<div id="tv-gsap-app" data-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
			<div hidden data-workspace-api="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-workspace-nonce="<?php echo esc_attr( wp_create_nonce( 'tv_gsap_workspace' ) ); ?>"></div>
			<button type="button" class="button" data-visual-toggle aria-expanded="false" aria-controls="tv-gsap-preview">Open visual preview</button>
			<button type="button" class="button" data-preview-window>Open full-width preview</button>
			<span data-preview-window-status role="status"></span>
			<div class="tv-visual-layout">
			<div class="tv-visual-editor">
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
				<label data-click-reverse><span><?php esc_html_e( 'Reverse selector', 'tv-gsap' ); ?></span><input data-path="trigger.reverseSelector" placeholder='For example: [data-menu-close="{trigger.menuOpen}"]'><small><?php esc_html_e( 'May use values from the main trigger, such as {trigger.menuOpen}.', 'tv-gsap' ); ?></small></label>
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
					<label><span>Timeline delay (seconds)</span><input type="number" step="any" data-path="timeline.delay"></label>
					<label><span>Repeat</span><input type="number" step="any" data-path="timeline.repeat"></label>
					<label><span>Repeat delay</span><input type="number" step="any" data-path="timeline.repeatDelay"></label>
					<label class="tv-check"><input type="checkbox" data-path="timeline.yoyo"> Yoyo</label>
					<label><span>Start</span><input data-path="scrollTrigger.start"></label>
					<label><span>End</span><input data-path="scrollTrigger.end"></label>
					<label><span>Toggle actions</span><input data-path="scrollTrigger.toggleActions"></label>
					<label><span>Scrub / scroll smoothing</span><input data-path="scrollTrigger.scrub" list="tv-gsap-scrub-options" placeholder="Off, direct, or seconds"><small>Try <code>0.5</code> for a short catch-up time. <code>true</code> follows scroll directly, and <code>false</code> turns scrub off.</small></label>
					<label class="tv-check"><input type="checkbox" data-path="scrollTrigger.pin"> Pin</label>
					<label class="tv-check"><input type="checkbox" data-path="scrollTrigger.markers"> Markers</label>
				</div>
			</details>
			<datalist id="tv-gsap-scrub-options">
				<option value="false" label="Off"></option>
				<option value="true" label="Direct"></option>
				<option value="0.25" label="Light smoothing · 0.25 s"></option>
				<option value="0.5" label="Medium smoothing · 0.5 s"></option>
				<option value="1" label="Slow catch-up · 1 s"></option>
			</datalist>

			<div class="tv-heading"><div><h3><?php esc_html_e( 'Animations', 'tv-gsap' ); ?></h3><p><?php esc_html_e( 'Animations run in the order shown below.', 'tv-gsap' ); ?></p></div><button type="button" class="button button-primary" data-add-step>+ <?php esc_html_e( 'Add animation', 'tv-gsap' ); ?></button></div>
			<div data-step-list></div>
			</div>
			<section id="tv-gsap-preview" class="tv-visual-preview" hidden data-home="<?php echo esc_url( home_url( '/' ) ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'tv_gsap_visual_preview' ) ); ?>" data-timelines="<?php echo esc_url( admin_url( 'edit.php?post_type=' . self::POST_TYPE ) ); ?>" data-new-timeline="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . self::POST_TYPE ) ); ?>" data-edit-timeline="<?php echo esc_url( admin_url( 'post.php?action=edit&post=' . absint( $post->ID ) ) ); ?>" data-post-id="<?php echo esc_attr( $post->ID ); ?>" aria-label="Visual preview">
				<label><span>Preview page</span><input type="text" data-preview-url value="<?php echo esc_attr( home_url( '/' ) ); ?>"></label>
				<div class="tv-preview-actions">
					<button type="button" class="button" data-preview-load>Load page</button>
					<button type="button" class="button button-primary" data-preview-play>Play timeline</button>
					<button type="button" class="button" data-preview-reverse>Reverse</button>
					<button type="button" class="button" data-preview-reset>Reset</button>
				</div>
				<label><span>Inspect CSS selector</span><input data-preview-selector placeholder=".button-primary or [data-animation]"></label>
				<p data-preview-status role="status"></p>
				<div class="tv-preview-viewport">
					<iframe title="Live site preview" sandbox="allow-same-origin allow-scripts"></iframe>
					<div data-preview-highlights aria-hidden="true"></div>
				</div>
				<details open><summary>Matched elements and data attributes</summary><div data-preview-matches></div></details>
			</section>
			</div>
			<input type="hidden" name="tv_gsap_config" data-config-input value="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
			<details class="tv-selector-help" open>
				<summary><?php esc_html_e( 'Selector reference and examples', 'tv-gsap' ); ?></summary>
				<div class="tv-help-content">
					<p><strong>Target format:</strong> enter one target per line using <code>scope | CSS selector</code>. Every line is resolved and combined into one flexible GSAP target array. A normal selector without a scope is treated as <code>document</code>.</p>
					<pre>trigger | &amp;
children | .card__icon
closest | .card
document | .site-decoration</pre>
					<table><thead><tr><th>Scope</th><th>Where it starts</th><th>Examples</th></tr></thead><tbody>
						<tr><td><code>document</code></td><td>The entire page. All matches are returned.</td><td><code>document | .site-menu</code><br><code>document | body &gt; *</code></td></tr>
						<tr><td><code>trigger</code></td><td>The bound main trigger.</td><td><code>trigger | &amp;</code> selects the trigger itself.<br><code>trigger | .icon</code> selects matching descendants.</td></tr>
						<tr><td><code>eventTarget</code></td><td>The element that received the event, falling back to the trigger.</td><td><code>eventTarget | &amp;</code><br><code>eventTarget | .label</code></td></tr>
						<tr><td><code>children</code></td><td>Any depth below the trigger.</td><td><code>children | .card__image</code></td></tr>
						<tr><td><code>directChildren</code></td><td>Immediate children only.</td><td><code>directChildren | .item</code></td></tr>
						<tr><td><code>parent</code></td><td>The trigger's direct parent, only when it matches.</td><td><code>parent | .card</code></td></tr>
						<tr><td><code>closest</code></td><td>The trigger itself, then its ancestors.</td><td><code>closest | .menu-wrapper</code></td></tr>
						<tr><td><code>siblings</code></td><td>Matching elements under the same parent, excluding the trigger.</td><td><code>siblings | .menu-item</code></td></tr>
					</tbody></table>

					<h4>The <code>&amp;</code> selector</h4>
					<p><code>&amp;</code> means “use the scope element itself.” It is meaningful with <code>trigger</code> and <code>eventTarget</code>: <code>trigger | &amp;</code> animates the main trigger, while <code>eventTarget | &amp;</code> animates the element that received the event. With other scopes, use a CSS selector such as <code>*</code> or a class.</p>

					<h4>Search inside matches with <code>&gt;&gt;</code></h4>
					<p>In animation targets, first select elements using any scope. After <code>&gt;&gt;</code>, enter the CSS selector to find inside each match. The first example animates spans and headings inside the other cards, leaving the hovered card alone.</p>
					<pre>siblings | .product-type-card &gt;&gt; span, h3
parent | .gallery &gt;&gt; :scope &gt; .caption
closest | .section &gt;&gt; .card &gt;&gt; h3 | exclude: .muted</pre>
					<p>Exclusions apply to the final matches. Use ordinary CSS for trigger and reverse selectors.</p>

					<h4>Flexible selector arrays and exclusions</h4>
					<p>Add as many target lines as needed. Duplicate elements are automatically removed. Add a third section to exclude matching elements from a line:</p>
					<pre>siblings | .menu-item | exclude: .is-active
document | .card | exclude: [aria-hidden="true"]</pre>

					<h4>Dynamic selectors from the main trigger</h4>
					<p>Dynamic values let one timeline work for many buttons, cards, or menus. A trigger with <code>data-target-menu="main"</code> exposes the camel-cased dataset property <code>targetMenu</code>. Use braces inside any target selector:</p>
					<pre>document | .menu[data-menu="{trigger.targetMenu}"]</pre>
					<p>The Bricksforge-style quoted form also works: <code>document | .menu[data-menu="trigger.targetMenu"]</code>. Hyphenated <code>data-*</code> names become camelCase: <code>data-menu-open</code> becomes <code>{trigger.menuOpen}</code>, and <code>data-card-id</code> becomes <code>{trigger.cardId}</code>.</p>
					<p>Access any regular HTML attribute with <code>{trigger.attr:attribute-name}</code>. For example, <code>{trigger.attr:aria-controls}</code> or <code>{trigger.attr:href}</code>. Event receiver values use <code>{eventTarget.propertyName}</code> and <code>{eventTarget.attr:aria-controls}</code>.</p>
					<div class="tv-help-note"><strong>Important:</strong> enable <em>Handle separately</em> when multiple triggers match and each trigger's attributes should resolve a different animation target. Each trigger then receives its own timeline and selector context.</div>

					<h4>Reverse selector variables</h4>
					<p>The <strong>Reverse selector</strong> is resolved from the same main trigger, so it can use all of the same <code>{trigger...}</code> variables. This is useful when each open button has a matching close or back button:</p>
					<pre>Main trigger:    [data-menu-open]
Animated target: document | [data-menu="{trigger.menuOpen}"]
Reverse selector: [data-menu-close="{trigger.menuOpen}"]</pre>
					<p>If the opener is <code>&lt;button data-menu-open="products"&gt;</code>, both selectors resolve with <code>products</code>. Braces are preferred, but <code>[data-menu-close="trigger.menuOpen"]</code> is also supported.</p>

					<h4>Common recipes</h4>
					<div class="tv-help-recipes">
						<div><strong>Animate the clicked card</strong><pre>Trigger: .card
Target: trigger | &amp;</pre></div>
						<div><strong>Animate content inside each card</strong><pre>Trigger: .card
Handle separately: on
Target: children | .card__content</pre></div>
						<div><strong>Animate a matching menu</strong><pre>Trigger: [data-menu-open]
Handle separately: on
Target: document | [data-menu="{trigger.menuOpen}"]
Reverse: [data-menu-close="{trigger.menuOpen}"]</pre></div>
						<div><strong>Animate the trigger's wrapper</strong><pre>Trigger: .button
Target: closest | .card</pre></div>
					</div>

					<h4>Selector troubleshooting</h4>
					<ul>
						<li>Selectors must be valid CSS after dynamic variables are substituted.</li>
						<li>Use browser DevTools to confirm the final class or attribute exists on the frontend.</li>
						<li>Use <code>document</code> for elements elsewhere on the page; use local scopes for elements related to the trigger.</li>
						<li>If repeated items all control the first result, turn on <strong>Handle separately</strong>.</li>
						<li>Query-loop and load-more content is detected automatically after it is inserted.</li>
					</ul>
				</div>
			</details>
			<details class="tv-selector-help tv-ai-help">
				<summary><?php esc_html_e( 'Instructions for AI Generation', 'tv-gsap' ); ?></summary>
				<div class="tv-help-content">
					<p>Use an AI agent to design a timeline and return a JSON file that imports directly into this editor. Describe the result you want and, when possible, give it the relevant HTML, Bricks structure, screenshot, or existing classes and data attributes.</p>
					<div class="tv-help-note"><strong>Selector help:</strong> the AI can inspect supplied markup and choose the best existing trigger and target selectors automatically. If your elements do not have dependable selectors, ask it to suggest semantic <code>gsap-*</code> classes or <code>data-*</code> attributes first. It should list exactly which elements receive each class, then use those selectors in the generated JSON.</div>
					<h4>Suggested request</h4>
					<pre>Review my markup and design a GSAP animation for it.
Use existing selectors when they are stable. Otherwise, suggest semantic gsap-* classes and tell me which elements need them.
Then return a valid Tinker Valley GSAP Animator import JSON file using the instructions below.</pre>
					<h4>Copy these instructions into your AI agent</h4>
					<p><button type="button" class="button" data-copy-ai-instructions><?php esc_html_e( 'Copy AI instructions', 'tv-gsap' ); ?></button> <span class="tv-copy-status" data-copy-ai-status aria-live="polite"></span></p>
					<textarea class="tv-ai-instructions" rows="28" readonly data-ai-instructions>You create single-timeline JSON import files for the WordPress plugin “Tinker Valley GSAP Animator” by Tinker Valley.

Return one valid JSON object and nothing else. Do not use Markdown fences, comments, JavaScript functions, undefined, trailing commas, or explanatory text. The root object must begin with a descriptive name field and contain a steps array.

If markup, a Bricks structure, or existing classes/attributes are supplied, choose the most stable trigger and target selectors. Prefer semantic gsap-* classes for animation hooks and data-* attributes for relationships or dynamic values. Avoid brittle selectors based on generated IDs, deep nth-child chains, or presentation-only structure. If suitable hooks do not exist, first provide a short selector plan identifying the semantic gsap-* classes or data-* attributes to add and the exact elements that receive them. After the user confirms the hooks—or if the user explicitly asks you to decide them—generate the import JSON using those selectors.

Use this root structure:
{
  "name": "Semantic timeline name",
  "enabled": true,
  "respectReducedMotion": true,
  "preventFouc": false,
  "foucSelector": "",
  "condition": "all",
  "trigger": {
    "type": "load",
    "selector": "",
    "separate": false,
    "reverseOnLeave": false,
    "reverseSelector": "",
    "clickOutsideReverse": false,
    "clickToggleReverse": false,
    "clickRestart": false,
    "continueLink": false,
    "hoverFallback": "none",
    "eventName": "tv-gsap:play",
    "eventOptions": {}
  },
  "timeline": {"paused": false, "delay": 0, "repeat": 0, "repeatDelay": 0, "yoyo": false, "defaults": {}},
  "scrollTrigger": {"start": "top 80%", "end": "bottom 20%", "toggleActions": "play none none reverse", "scrub": false, "pin": false, "markers": false},
  "steps": []
}

Allowed trigger.type values: load, scroll, hover, click, dblclick, focus, custom, manual.
Allowed condition values: all, desktop, aboveMobile, tablet, tabletDown, mobileLandscape, mobileDown, mobilePortrait.
Bricks breakpoints: desktop is 992px+, aboveMobile is 768px+, tablet is 768–991px, tabletDown is below 992px, mobileLandscape is 478–767px, mobileDown is below 768px, and mobilePortrait is below 478px.
Allowed hoverFallback values: none, mobileDown, tabletDown, touch.
Set trigger.separate true when repeated triggers need independent timelines or their attributes resolve different targets.
clickToggleReverse and clickRestart are mutually exclusive.
reverseSelector may use values from the main trigger, such as [data-menu-close="{trigger.menuOpen}"].
clickOutsideReverse reverses when clicking outside the resolved animated targets.
continueLink plays before following the activated link.
For scroll triggers, scrub may be false, true, or a number of seconds.

Every step must contain:
{
  "name": "Semantic animation name",
  "condition": "all",
  "method": "from",
  "position": 0,
  "targets": [{"scope": "document", "selector": ".gsap-example"}],
  "fromVars": {},
  "toVars": {"y": 24, "autoAlpha": 0, "duration": 0.8, "ease": "expo.out"},
  "splitText": {"enabled": false, "type": "words,chars", "target": "chars", "autoSplit": false, "mask": ""},
  "collapsed": false
}

Allowed methods: to, from, fromTo, set, flip.
For flip, use toVars for destination CSS (camelCase or kebab-case, include units) and duration, delay, ease, easeReverse. Flip animates layout position and size, not colors. Adjacent flip steps joined with < share the first step’s timing and one layout measurement. Example: trigger | & with gridColumn: span 7, then siblings | .product-type-card with gridColumn: span 3 at <.
For to, place destination properties in toVars.
For from, place the starting properties and timing in toVars; leave fromVars empty because the plugin passes toVars to GSAP .from().
For fromTo, place starting properties in fromVars and destination/timing properties in toVars.
For set, place immediate values in toVars and omit duration.
Position may be a JSON number or a GSAP position string such as ">", "&lt;", "+=0.2", "-=0.2", "&lt;0.1", or a label.

Allowed target scopes: document, trigger, eventTarget, children, directChildren, parent, closest, siblings.
Use &gt;&gt; inside an animation target selector to search descendants of each match. Example: {"scope":"siblings","selector":".product-type-card &gt;&gt; span, h3"}. Exclusions apply to final matches. Do not use this in trigger or reverse selectors.
Use selector "&amp;" with trigger or eventTarget to animate that scope element itself.
Multiple target objects form one flexible GSAP target array.
An optional exclude property removes matching elements from that target definition.

Dynamic selector examples:
- data-menu-open="products" becomes {trigger.menuOpen}.
- document target: [data-menu="{trigger.menuOpen}"]
- reverse selector: [data-menu-close="{trigger.menuOpen}"]
- raw attribute: {trigger.attr:aria-controls}
- event receiver: {eventTarget.cardId} or {eventTarget.attr:aria-controls}
Use trigger.separate true when each main trigger must resolve its own dynamic values.

Use GSAP camelCase property names, including backgroundColor, clipPath, transformOrigin, xPercent, autoAlpha, and aspectRatio. Direct CSS values are strings, for example "display": "none", "right": "-100%", and "aspectRatio": "1 / 1". Numbers and booleans must remain JSON numbers and booleans. Stagger may be a number or an object. Put easeReverse in toVars when reverse playback needs its own ease. Do not create callback functions because JSON cannot contain executable JavaScript.

SplitText type is a comma-separated combination of chars, words, and lines. target is chars, words, or lines. mask is an empty string, chars, words, or lines. Include the selected target and non-empty mask in type. Use autoSplit true when responsive re-splitting is needed.

Recommended eases: none; power1, power2, power3, or power4 with .in, .out, or .inOut; back; bounce; circ; elastic; expo; and sine with .in, .out, or .inOut. Valid custom GSAP ease strings are also allowed.

Before returning the result, verify that it is strict JSON, the root contains a steps array, every selector is a string, all enum values are allowed, and there are no comments, functions, trailing commas, undefined, NaN, or Markdown fences. Return only the final JSON object unless a selector plan was specifically requested.</textarea>
				</div>
			</details>
		</div>
		<?php
	}

	public function workspace_request() {
		check_ajax_referer( 'tv_gsap_workspace', 'nonce' );
		$type = get_post_type_object( self::POST_TYPE );
		if ( ! current_user_can( $type->cap->edit_posts ) ) wp_send_json_error( 'Access denied.', 403 );
		$mode = sanitize_key( $_POST['mode'] ?? '' );
		$id = absint( $_POST['id'] ?? 0 );
		if ( 'list' === $mode ) {
			$posts = get_posts( array( 'post_type' => self::POST_TYPE, 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) );
			$items = array();
			foreach ( $posts as $post ) {
				if ( current_user_can( 'edit_post', $post->ID ) ) $items[] = array( 'id' => $post->ID, 'title' => $post->post_title, 'status' => $post->post_status );
			}
			wp_send_json_success( $items );
		}
		$post = $id ? get_post( $id ) : null;
		if ( $id && ( ! $post || self::POST_TYPE !== $post->post_type || ! current_user_can( 'edit_post', $id ) ) ) wp_send_json_error( 'Timeline unavailable.', 403 );
		if ( 'trash' === $mode && $post ) {
			if ( ! current_user_can( 'delete_post', $id ) || ! EMPTY_TRASH_DAYS ) wp_send_json_error( 'Trash is unavailable for this timeline.', 403 );
			if ( ! wp_trash_post( $id ) ) wp_send_json_error( 'Could not move the timeline to Trash.', 500 );
			wp_send_json_success();
		}
		if ( 'save' === $mode ) {
			if ( ! $post && ! current_user_can( $type->cap->create_posts ) ) wp_send_json_error( 'You cannot create timelines.', 403 );
			if ( $post && 'trash' === $post->post_status ) wp_send_json_error( 'This timeline is in Trash.', 409 );
			$config = json_decode( wp_unslash( $_POST['config'] ?? '' ), true );
			if ( ! is_array( $config ) || ! is_array( $config['steps'] ?? null ) ) wp_send_json_error( 'Invalid timeline settings.', 400 );
			unset( $config['name'], $config['id'] );
			$data = array( 'post_type' => self::POST_TYPE, 'post_title' => sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) ), 'meta_input' => array( self::META_KEY => $this->sanitize_config( $this->restore_config_keys( $config ) ) ) );
			if ( $post ) $data['ID'] = $id;
			else $data['post_status'] = 'draft';
			if ( ! empty( $_POST['publish'] ) ) {
				if ( ! current_user_can( $type->cap->publish_posts ) ) wp_send_json_error( 'You cannot publish timelines.', 403 );
				$data['post_status'] = 'publish';
			}
			$id = wp_insert_post( wp_slash( $data ), true );
			if ( is_wp_error( $id ) || ! $id ) wp_send_json_error( 'Could not save the timeline.', 500 );
			$post = get_post( $id );
		}
		if ( ! $post && 'new' !== $mode ) wp_send_json_error( 'Timeline unavailable.', 404 );
		$config = $this->default_config();
		if ( $post ) {
			$stored = get_post_meta( $post->ID, self::META_KEY, true );
			if ( is_array( $stored ) ) $config = wp_parse_args( $this->restore_config_keys( $stored ), $config );
		}
		wp_send_json_success( array( 'id' => $post ? $post->ID : 0, 'title' => $post ? $post->post_title : '', 'status' => $post ? $post->post_status : 'draft', 'config' => $config ) );
	}

	public function save_timeline( $post_id ) {
		if ( ! isset( $_POST['tv_gsap_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['tv_gsap_nonce'] ) ), 'tv_gsap_save' ) ) return;
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
		if ( ! current_user_can( 'edit_post', $post_id ) || ! isset( $_POST['tv_gsap_config'] ) ) return;

		$decoded = json_decode( wp_unslash( $_POST['tv_gsap_config'] ), true );
		if ( is_array( $decoded ) ) {
			unset( $decoded['name'] );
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
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_script( 'tv-gsap-visual', TV_GSAP_URL . 'assets/visual-editor.js', array( 'tv-gsap-admin' ), TV_GSAP_VERSION, true );
		}
		if ( false !== strpos( $hook, 'tv-gsap-import' ) ) {
			wp_enqueue_script( 'tv-gsap-import', TV_GSAP_URL . 'assets/import.js', array(), TV_GSAP_VERSION, true );
			$terms  = get_terms( array( 'taxonomy' => 'tv_gsap_folder', 'hide_empty' => false, 'orderby' => 'name' ) );
			$labels = array();
			if ( ! is_wp_error( $terms ) ) {
				foreach ( $terms as $term ) {
					$color    = $this->label_color( $term->term_id );
					$labels[] = array(
						'id'        => (int) $term->term_id,
						'name'      => $term->name,
						'color'     => $color,
						'textColor' => $this->label_text_color( $color ),
					);
				}
			}
			wp_localize_script( 'tv-gsap-import', 'TVGSAP_IMPORT', array( 'labels' => $labels ) );
		}
	}

	private function is_visual_preview() {
		return isset( $_GET['tv_gsap_preview'] ) && is_string( $_GET['tv_gsap_preview'] )
			&& current_user_can( 'edit_posts' )
			&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['tv_gsap_preview'] ) ), 'tv_gsap_visual_preview' );
	}

	public function frontend_assets() {
		if ( is_admin() ) return;
		$preview = $this->is_visual_preview();
		$posts = $preview ? array() : get_posts( array( 'post_type' => self::POST_TYPE, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'menu_order date', 'order' => 'ASC' ) );
		$configs = array();
		foreach ( $posts as $post ) {
			$config = get_post_meta( $post->ID, self::META_KEY, true );
			$config = is_array( $config ) ? $this->restore_config_keys( $config ) : $config;
			if ( is_array( $config ) && ! empty( $config['enabled'] ) ) { $config['id'] = $post->ID; $config['name'] = $post->post_title; $configs[] = $config; }
		}
		if ( ! $configs && ! $preview ) return;

		$base = TV_GSAP_URL . 'vendor/gsap/';
		wp_enqueue_script( 'gsap', $base . 'gsap.min.js', array(), '3.15.0', true );
		wp_enqueue_script( 'gsap-scrolltrigger', $base . 'ScrollTrigger.min.js', array( 'gsap' ), '3.15.0', true );
		wp_enqueue_script( 'gsap-splittext', $base . 'SplitText.min.js', array( 'gsap' ), '3.15.0', true );
		wp_enqueue_script( 'gsap-flip', $base . 'Flip.min.js', array( 'gsap' ), '3.15.0', true );
		wp_enqueue_script( 'tv-gsap-runtime', TV_GSAP_URL . 'assets/runtime.js', array( 'gsap', 'gsap-scrolltrigger', 'gsap-splittext', 'gsap-flip' ), TV_GSAP_VERSION, true );
		wp_add_inline_script( 'tv-gsap-runtime', 'window.TVGSAP_CONFIG=' . wp_json_encode( $configs ) . ';', 'before' );
		if ( $preview ) wp_add_inline_script( 'tv-gsap-runtime', 'window.TVGSAP_VISUAL_PREVIEW=true;', 'before' );
	}

	public function fouc_guard() {
		if ( is_admin() || $this->is_visual_preview() ) return;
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

new TV_GSAP_GitHub_Release_Updater( array(
	'plugin_file' => TV_GSAP_FILE,
	'version'     => TV_GSAP_VERSION,
	'repository'  => 'tinkervalley/tinker-valley-gsap',
	'tag_prefix'  => 'gsap-v',
	'asset_name'  => 'tinker-valley-gsap.zip',
	'name'        => 'Tinker Valley GSAP Animator',
	'description' => 'Visual GSAP timelines for WordPress and Bricks.',
) );

register_activation_hook( __FILE__, function() { ( new TV_GSAP_Animator() )->register_post_type(); flush_rewrite_rules(); } );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
