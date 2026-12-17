<?php
// Makes the site icon from the "A+" mark of the Anderson's logo and sets it. Staging only.
if ( home_url() !== 'https://staging.andersonshospital.com' ) { exit( "not staging\n" ); }
$src = ABSPATH . 'wp-content/uploads/2025/06/Andersons-Hospital-Logo.png';
$logo = imagecreatefrompng( $src );
$S = 512; $r = 96; $pad = 56;
$im = imagecreatetruecolor( $S, $S );
imagesavealpha( $im, true ); imagealphablending( $im, false );
imagefill( $im, 0, 0, imagecolorallocatealpha( $im, 0, 0, 0, 127 ) );
imagealphablending( $im, true );
$white = imagecolorallocate( $im, 255, 255, 255 );
imagefilledrectangle( $im, $r, 0, $S - $r - 1, $S - 1, $white );
imagefilledrectangle( $im, 0, $r, $S - 1, $S - $r - 1, $white );
foreach ( array( array( $r, $r ), array( $S - $r - 1, $r ), array( $r, $S - $r - 1 ), array( $S - $r - 1, $S - $r - 1 ) ) as $c ) {
	imagefilledellipse( $im, $c[0], $c[1], 2 * $r, 2 * $r, $white );
}
$w = 314; $h = 243; $sc = ( $S - 2 * $pad ) / max( $w, $h );
$dw = (int) round( $w * $sc ); $dh = (int) round( $h * $sc );
imagecopyresampled( $im, $logo, (int) ( ( $S - $dw ) / 2 ), (int) ( ( $S - $dh ) / 2 ), 0, 38, $dw, $dh, $w, $h );
$up = wp_upload_dir();
$file = $up['path'] . '/andersons-site-icon.png';
imagepng( $im, $file );
require_once ABSPATH . 'wp-admin/includes/image.php';
$id = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => "Anderson's site icon", 'post_status' => 'inherit' ), $file );
wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
update_option( 'site_icon', $id );
echo "icon $id " . get_site_icon_url( 512 ) . "\n";
