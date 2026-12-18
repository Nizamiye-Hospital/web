<?php
// Staging clean-up: moves leftover pages to draft (nothing deleted; previous status kept in _nzm_prev_status),
// removes the menu link to the empty Press page, and gives the two article pages a single, non-repeating list.
// Every changed page or menu is backed up to ~/nzm-backups first. Staging only.
if ( strpos( home_url(), 'staging.nizamiye.ng' ) === false ) { exit( "not staging\n" ); }
$bak = getenv( 'HOME' ) . '/nzm-backups'; if ( ! is_dir( $bak ) ) { mkdir( $bak, 0700 ); }
$ts = gmdate( 'Ymd-His' );
$to_draft = array( 'sample-page', 'tables', 'contact-form', 'footer', 'home-francais', 'home-yoruba', 'linktr', 'privacy-policy-2', '5132-2', 'checkup_promotion', 'cooperate', 'about-us-2' );
foreach ( $to_draft as $s ) {
	$p = get_page_by_path( $s );
	if ( ! $p || 'publish' !== $p->post_status ) { echo "skip $s\n"; continue; }
	update_post_meta( $p->ID, '_nzm_prev_status', 'publish' );
	update_post_meta( $p->ID, '_nzm_drafted', $ts );
	wp_update_post( array( 'ID' => $p->ID, 'post_status' => 'draft' ) );
	echo 'draft  ' . html_entity_decode( $p->post_title ) . " (/$s/)\n";
}
$nav = get_post( 7718 );
if ( $nav && false !== strpos( $nav->post_content, 'about-us-2' ) ) {
	file_put_contents( "$bak/nav-7718-$ts.html", $nav->post_content );
	$c = preg_replace( '#<!-- wp:navigation-link \{[^}]*"url":"/about-us-2/"[^}]*\} /-->\s*#', '', $nav->post_content );
	wp_update_post( array( 'ID' => 7718, 'post_content' => wp_slash( $c ) ) );
	echo "menu   removed Press link\n";
}
$list = function ( $heading, $intro ) {
	return '<!-- wp:paragraph {"className":"nzm-lead"} -->' . "\n" . '<p class="nzm-lead">' . $intro . '</p>' . "\n" . '<!-- /wp:paragraph -->' . "\n\n"
		. '<!-- wp:latest-posts {"postsToShow":12,"displayPostDate":true,"displayFeaturedImage":true,"featuredImageSizeSlug":"large","postLayout":"grid","columns":3,"displayPostContent":true,"excerptLength":22} /-->';
};
$pages = array(
	'stay-healthy'   => $list( 'Stay Healthy', 'Health tips and articles from our doctors to help you and your family stay well.' ),
	'nizamiye-cares' => $list( 'Nizamiye Cares', 'News and stories from Nizamiye Hospital and the communities we serve.' ),
);
foreach ( $pages as $s => $c ) {
	$p = get_page_by_path( $s ); if ( ! $p ) { continue; }
	file_put_contents( "$bak/page-$s-$ts.html", $p->post_content );
	wp_update_post( array( 'ID' => $p->ID, 'post_content' => wp_slash( $c ) ) );
	echo "fixed  /$s/ (one article list instead of repeated ones)\n";
}
if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
