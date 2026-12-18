<?php
// Moves the pharmacy photos (aso-pharm-3/4, uploaded to ~/aso-pharm.zip) into uploads and makes aso-pharm-3
// (the pharmacy counter) the Pharmacy page's header image. Asokoro staging only.
if ( home_url() !== 'https://staging.asokoro.nizamiye.ng' ) { exit( "not staging\n" ); }
require_once ABSPATH . 'wp-admin/includes/image.php';
$dir = wp_upload_dir( '2026/12' )['path'];
$zip = new ZipArchive();
if ( $zip->open( getenv( 'HOME' ) . '/aso-pharm.zip' ) !== true ) { exit( "no zip\n" ); }
$zip->extractTo( $dir ); $zip->close();
$file = "$dir/aso-pharm-3-1600.webp";
$att = wp_insert_attachment( array( 'post_mime_type' => 'image/webp', 'post_title' => 'Pharmacy counter, Nizamiye Exclusive Clinics', 'post_status' => 'inherit' ), $file );
wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $file ) );
update_post_meta( $att, '_wp_attachment_image_alt', 'The pharmacy counter at Nizamiye Exclusive Clinics, Asokoro' );
$p = get_page_by_path( 'pharmacy' );
$old = get_post_thumbnail_id( $p->ID );
add_post_meta( $p->ID, '_nzm_prev_thumbnail', $old );
set_post_thumbnail( $p->ID, $att );
echo "pharmacy {$p->ID}: header $old -> $att\n";
