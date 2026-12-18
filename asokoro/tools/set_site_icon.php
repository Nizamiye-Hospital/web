<?php
// Sets the Asokoro site icon (browser tab / phone home-screen icon) from asokoro/assets/aso-site-icon.png,
// with WordPress's own site-icon sizes (32, 180, 192, 270). Staging only.
if ( home_url() !== 'https://staging.asokoro.nizamiye.ng' ) { exit( "not staging\n" ); }
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-site-icon.php';
$si = new WP_Site_Icon();
add_filter( 'intermediate_image_sizes_advanced', array( $si, 'additional_sizes' ) );
$tmp = wp_tempnam( 'aso-site-icon.png' );
copy( dirname( __DIR__ ) . '/assets/aso-site-icon.png', $tmp );
$id = media_handle_sideload( array( 'name' => 'aso-site-icon.png', 'tmp_name' => $tmp ), 0, 'Nizamiye Exclusive site icon' );
if ( is_wp_error( $id ) ) { exit( $id->get_error_message() . "\n" ); }
update_post_meta( $id, '_wp_attachment_context', 'site-icon' );
$old = (int) get_option( 'site_icon' );
update_option( 'site_icon', $id );
echo "site_icon $old -> $id\n";
foreach ( array( 32, 180, 192, 270 ) as $s ) { echo get_site_icon_url( $s ), "\n"; }
