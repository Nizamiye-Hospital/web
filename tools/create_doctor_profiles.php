<?php
// Creates doctor profiles that were missing on staging and sets their studio portraits (Dr. Eze's photo too).
// Photos come from ~/nzm-new-profiles/ (uploaded zip, not kept in the public repo). Skips a profile whose slug exists.
// Bios are placeholders until the real details are added before go-live. Staging only.
if ( strpos( home_url(), 'staging.nizamiye.ng' ) === false ) { exit( "not staging\n" ); }
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
$dir = getenv( 'HOME' ) . '/nzm-new-profiles';
function nzm_term( $slug, $name ) {
	$t = get_term_by( 'slug', $slug, 'doctor_department' );
	if ( $t ) { return (int) $t->term_id; }
	$r = wp_insert_term( $name, 'doctor_department', array( 'slug' => $slug ) );
	echo "new department: $name\n";
	return (int) $r['term_id'];
}
function nzm_photo_set( $id, $file, $title ) {
	$tmp = wp_tempnam( $file ); copy( $file, $tmp );
	$att = media_handle_sideload( array( 'name' => basename( $file ), 'tmp_name' => $tmp ), $id, $title );
	if ( is_wp_error( $att ) ) { echo "FAIL photo $title\n"; return; }
	update_post_meta( $att, '_wp_attachment_image_alt', $title );
	$cur = get_post_thumbnail_id( $id );
	if ( $cur ) { update_post_meta( $id, '_nzm_prev_thumbnail', $cur ); }
	set_post_thumbnail( $id, $att );
}
$gopd = nzm_term( 'general-outpatient', 'General Outpatient (GOPD)' );
$diet = nzm_term( 'nutrition-dietetics', 'Nutrition & Dietetics' );
$em   = nzm_term( 'emergency-services', 'Emergency Services' );
$people = array(
	array( 'dr-zena-mussa-samali', 'Dr. Zena Mussa Samali', 'Emergency Physician', $em, 'cares for patients in the Emergency Department, where urgent cases are seen 24 hours a day.' ),
	array( 'dr-odafe', 'Dr. Odafe', 'Medical Officer', $gopd, 'sees adults and children in the General Outpatient Department and refers them to specialists when needed.' ),
	array( 'dr-hauwa-muhammed-kabir', 'Dr. Hauwa Muhammed Kabir', 'Medical Officer', $gopd, 'sees adults and children in the General Outpatient Department and refers them to specialists when needed.' ),
	array( 'dr-jimoh-kamal', 'Dr. Jimoh Kamal', 'Medical Officer', $gopd, 'sees adults and children in the General Outpatient Department and refers them to specialists when needed.' ),
	array( 'dr-lydia-maina', 'Dr. Lydia Maina', 'Medical Officer', $gopd, 'sees adults and children in the General Outpatient Department and refers them to specialists when needed.' ),
	array( 'dr-uzochukwu-onyeka', 'Dr. Uzochukwu Onyeka', 'Medical Officer', $gopd, 'sees adults and children in the General Outpatient Department and refers them to specialists when needed.' ),
	array( 'adedeji-oreoluwa-onyindunni', 'Adedeji Oreoluwa Onyindunni', 'Dietitian', $diet, 'plans diets for inpatients and outpatients, including people managing diabetes, heart and kidney conditions or weight.' ),
	array( 'ben-okoro-olaedo-uchechi', 'Ben-Okoro Olaedo Uchechi', 'Dietitian', $diet, 'plans diets for inpatients and outpatients, including people managing diabetes, heart and kidney conditions or weight.' ),
	array( 'linus-ojeka-upelle', 'Linus Ojeka Upelle', 'Dietitian', $diet, 'plans diets for inpatients and outpatients, including people managing diabetes, heart and kidney conditions or weight.' ),
);
foreach ( $people as $p ) {
	list( $slug, $name, $job, $term, $about ) = $p;
	if ( get_page_by_path( $slug, OBJECT, 'doctor' ) ) { echo "exists $slug\n"; continue; }
	$content = "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">About</h2>\n<!-- /wp:heading -->\n\n<!-- wp:paragraph -->\n<p>$name $about</p>\n<!-- /wp:paragraph -->";
	$id = wp_insert_post( array( 'post_type' => 'doctor', 'post_status' => 'publish', 'post_title' => $name, 'post_name' => $slug, 'post_content' => $content ), true );
	if ( is_wp_error( $id ) ) { echo "FAIL $slug\n"; continue; }
	update_post_meta( $id, 'nzm_job', $job );
	update_post_meta( $id, '_nzm_created_by_claude', gmdate( 'c' ) );
	wp_set_object_terms( $id, array( $term ), 'doctor_department' );
	nzm_photo_set( $id, "$dir/nzm-photo-$slug.webp", $name );
	echo "created $id $name\n";
}
$eze = get_page_by_path( 'dr-eze-kenechukwu', OBJECT, 'doctor' ) ?: get_post( 7925 );
if ( $eze && 'doctor' === $eze->post_type ) { delete_post_meta( $eze->ID, 'nzm_photo' ); nzm_photo_set( $eze->ID, "$dir/nzm-photo-dr-eze-kenechukwu.webp", $eze->post_title ); echo "photo {$eze->post_title}\n"; }
if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
echo "finished\n";
