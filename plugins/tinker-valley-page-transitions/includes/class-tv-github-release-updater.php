<?php
/**
 * GitHub Releases updater for private or public WordPress plugins.
 *
 * @package TinkerValley
 */

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'TV_GitHub_Release_Updater' ) ) {
	final class TV_GitHub_Release_Updater {
		private $plugin_file;
		private $plugin_basename;
		private $slug;
		private $version;
		private $repository;
		private $tag_prefix;
		private $asset_name;
		private $name;
		private $cache_key;
		private $action_prefix;
		private $auto_update_option;

		public function __construct( $args ) {
			$this->plugin_file     = $args['plugin_file'];
			$this->plugin_basename = plugin_basename( $this->plugin_file );
			$this->slug            = dirname( $this->plugin_basename );
			$this->version         = $args['version'];
			$this->repository      = $args['repository'];
			$this->tag_prefix      = $args['tag_prefix'];
			$this->asset_name      = $args['asset_name'];
			$this->name            = $args['name'];
			$this->cache_key       = 'tv_gh_release_' . md5( $this->repository . '|' . $this->tag_prefix );
			$this->action_prefix   = str_replace( '-', '_', $this->slug );
			$this->auto_update_option = 'tv_gh_auto_updates_' . md5( $this->plugin_basename );

			add_filter( 'update_plugins_github.com', array( $this, 'check_for_update' ), 10, 4 );
			add_filter( 'plugins_api', array( $this, 'plugin_information' ), 20, 3 );
			add_filter( 'http_request_args', array( $this, 'authorize_asset_download' ), 10, 2 );
			add_filter( 'auto_update_plugin', array( $this, 'allow_auto_update' ), 10, 2 );
			add_filter( 'plugin_action_links_' . $this->plugin_basename, array( $this, 'plugin_action_links' ) );
			add_action( 'admin_action_' . $this->action_prefix . '_toggle_auto_updates', array( $this, 'toggle_auto_updates' ) );
			add_action( 'admin_action_' . $this->action_prefix . '_check_updates', array( $this, 'check_updates_now' ) );
			add_action( 'delete_site_transient_update_plugins', array( $this, 'clear_release_cache' ) );
		}

		private function token() {
			$token = defined( 'TV_GITHUB_TOKEN' ) ? TV_GITHUB_TOKEN : '';
			return trim( (string) apply_filters( 'tv_github_updater_token', $token, $this->slug ) );
		}

		private function request_headers( $download = false ) {
			$headers = array(
				'Accept'               => $download ? 'application/octet-stream' : 'application/vnd.github+json',
				'X-GitHub-Api-Version' => '2022-11-28',
				'User-Agent'           => 'Tinker-Valley-WordPress-Updater',
			);
			$token = $this->token();
			if ( $token ) $headers['Authorization'] = 'Bearer ' . $token;
			return $headers;
		}

		private function release() {
			$cached = get_site_transient( $this->cache_key );
			if ( is_array( $cached ) ) return $cached;

			$url = 'https://api.github.com/repos/' . $this->repository . '/releases?per_page=50';
			$response = wp_remote_get( $url, array( 'timeout' => 15, 'headers' => $this->request_headers() ) );
			if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
				set_site_transient( $this->cache_key, array(), 2 * MINUTE_IN_SECONDS );
				return null;
			}

			$releases = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( ! is_array( $releases ) ) return null;

			$latest = null;
			foreach ( $releases as $release ) {
				$tag = isset( $release['tag_name'] ) ? (string) $release['tag_name'] : '';
				if ( ! empty( $release['draft'] ) || ! empty( $release['prerelease'] ) || 0 !== strpos( $tag, $this->tag_prefix ) ) continue;
				$release['tv_version'] = substr( $tag, strlen( $this->tag_prefix ) );
				if ( '' === $release['tv_version'] ) continue;
				if ( null === $latest || version_compare( $release['tv_version'], $latest['tv_version'], '>' ) ) $latest = $release;
			}
			if ( $latest ) set_site_transient( $this->cache_key, $latest, 10 * MINUTE_IN_SECONDS );
			return $latest;
		}

		private function asset( $release ) {
			foreach ( isset( $release['assets'] ) && is_array( $release['assets'] ) ? $release['assets'] : array() as $asset ) {
				if ( isset( $asset['name'] ) && $this->asset_name === $asset['name'] ) return $asset;
			}
			return null;
		}

		public function check_for_update( $update, $plugin_data, $plugin_file, $locales ) {
			if ( $this->plugin_basename !== $plugin_file ) return $update;
			if ( empty( $plugin_data['UpdateURI'] ) || 'https://github.com/' . $this->repository !== untrailingslashit( $plugin_data['UpdateURI'] ) ) return $update;
			$release = $this->release();
			$asset = $release ? $this->asset( $release ) : null;
			if ( ! $release || ! $asset || empty( $release['tv_version'] ) || version_compare( $release['tv_version'], $this->version, '<=' ) ) return false;

			return array(
				'id'           => 'https://github.com/' . $this->repository,
				'slug'         => $this->slug,
				'plugin'       => $plugin_file,
				'version'      => $release['tv_version'],
				'url'          => $release['html_url'],
				'package'      => $asset['url'],
				'requires_php' => '7.4',
				'requires'     => '6.2',
				'tested'       => get_bloginfo( 'version' ),
			);
		}

		public function plugin_action_links( $links ) {
			if ( ! current_user_can( 'update_plugins' ) ) return $links;
			$enabled = (bool) get_site_option( $this->auto_update_option, false );
			$toggle_action = $this->action_prefix . '_toggle_auto_updates';
			$toggle_url = wp_nonce_url(
				add_query_arg(
					array( 'action' => $toggle_action, 'enabled' => $enabled ? 0 : 1 ),
					admin_url( 'admin.php' )
				),
				$toggle_action
			);
			$links[ $this->action_prefix . '_auto_updates' ] = '<a href="' . esc_url( $toggle_url ) . '">' . esc_html( $enabled ? 'Disable automatic updates' : 'Enable automatic updates' ) . '</a>';
			$action = $this->action_prefix . '_check_updates';
			$url = wp_nonce_url( add_query_arg( 'action', $action, admin_url( 'admin.php' ) ), $action );
			$links[ $this->action_prefix . '_check_updates' ] = '<a href="' . esc_url( $url ) . '">Check for updates</a>';
			return $links;
		}

		public function allow_auto_update( $update, $item ) {
			$item_plugin = isset( $item->plugin ) ? $item->plugin : '';
			$item_slug = isset( $item->slug ) ? $item->slug : '';
			if ( $this->plugin_basename === $item_plugin || $this->slug === $item_slug ) {
				return (bool) get_site_option( $this->auto_update_option, false );
			}
			return $update;
		}

		public function toggle_auto_updates() {
			if ( ! current_user_can( 'update_plugins' ) ) wp_die( 'You do not have permission to change automatic updates.', 403 );
			$action = $this->action_prefix . '_toggle_auto_updates';
			check_admin_referer( $action );
			$enabled = isset( $_GET['enabled'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['enabled'] ) );
			update_site_option( $this->auto_update_option, $enabled );
			wp_safe_redirect( admin_url( 'plugins.php' ) );
			exit;
		}

		public function check_updates_now() {
			if ( ! current_user_can( 'update_plugins' ) ) wp_die( 'You do not have permission to check for updates.', 403 );
			$action = $this->action_prefix . '_check_updates';
			check_admin_referer( $action );
			$this->clear_release_cache();
			delete_site_transient( 'update_plugins' );
			wp_update_plugins();
			wp_safe_redirect( admin_url( 'plugins.php' ) );
			exit;
		}

		public function clear_release_cache() {
			delete_site_transient( $this->cache_key );
		}

		public function plugin_information( $result, $action, $args ) {
			if ( 'plugin_information' !== $action || empty( $args->slug ) || $this->slug !== $args->slug ) return $result;
			$release = $this->release();
			if ( ! $release ) return $result;

			return (object) array(
				'name'          => $this->name,
				'slug'          => $this->slug,
				'version'       => $release['tv_version'],
				'author'        => '<a href="https://github.com/tinkervalley">Tinker Valley</a>',
				'homepage'      => $release['html_url'],
				'download_link' => ( $asset = $this->asset( $release ) ) ? $asset['url'] : '',
				'sections'      => array(
					'description' => 'GSAP-powered page exit and entry animations for Tinker Valley GSAP Animator.',
					'changelog'   => ! empty( $release['body'] ) ? wpautop( wp_kses_post( $release['body'] ) ) : 'See the GitHub release for details.',
				),
			);
		}

		public function authorize_asset_download( $args, $url ) {
			$asset_api = 'https://api.github.com/repos/' . $this->repository . '/releases/assets/';
			if ( 0 !== strpos( $url, $asset_api ) ) return $args;
			$args['headers'] = array_merge( isset( $args['headers'] ) && is_array( $args['headers'] ) ? $args['headers'] : array(), $this->request_headers( true ) );
			return $args;
		}
	}
}
