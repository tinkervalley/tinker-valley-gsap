<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) exit;

// Data is preserved by default. Define TV_GSAP_REMOVE_DATA as true before uninstalling to remove it.
if ( defined( 'TV_GSAP_REMOVE_DATA' ) && TV_GSAP_REMOVE_DATA ) {
	$posts = get_posts( array( 'post_type' => 'tv_gsap_timeline', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) );
	foreach ( $posts as $post_id ) wp_delete_post( $post_id, true );
}

