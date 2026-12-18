<?php
// Applies anderson/pages/<slug>.html to the page with that slug, keeping a backup. Staging only.
// Usage: wp eval-file apply_page.php <slug> [tagline]
if ( home_url() !== 'https://staging.andersonshospital.com' ) { exit( "not staging\n" ); }
$slug = $args[0];
$page = get_page_by_path( $slug );
if ( ! $page ) { exit( "no page $slug\n" ); }
add_post_meta( $page->ID, '_nzm_prev_content_' . gmdate( 'Ymd_His' ), wp_slash( $page->post_content ) );
wp_update_post( array( 'ID' => $page->ID, 'post_content' => wp_slash( file_get_contents( dirname( __DIR__ ) . "/pages/$slug.html" ) ), 'page_template' => 'designed' ) );
if ( ! empty( $args[1] ) ) { update_post_meta( $page->ID, 'nzm_tagline', $args[1] ); }
echo "updated {$page->ID}\n";
