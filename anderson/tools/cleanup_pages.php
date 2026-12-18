<?php
// Anderson's staging clean-up: moves leftover pages and departments the hospital doesn't have to draft.
// Nothing is deleted; previous status is kept in _nzm_prev_status so each page can be published again.
if ( strpos( home_url(), 'staging.andersonshospital.com' ) === false ) { exit( "not Anderson's staging\n" ); }
$ts = gmdate( 'Ymd-His' );
$to_draft = array(
	// demo, empty or duplicate pages
	'sample-page', 'tables', 'contact-form', 'linktr', 'cooperate', 'privacy-policy-2', '5132-2', 'checkup_promotion', 'stay-healthy', 'andersons-cares',
	// departments copied from Nizamiye's site that Anderson's doesn't list (children before their empty group pages)
	'cardiovascular-surgery', 'dermatology', 'gastroenterology', 'pulmonology', 'physiotherapy',
	'internal-branches/hematology-oncology', 'internal-branches/oncology', 'internal-branches/dietitian-services', 'surgical-departments/pediatric-surgery',
	'internal-branches', 'surgical-departments',
);
foreach ( $to_draft as $s ) {
	$p = get_page_by_path( $s );
	if ( ! $p || 'publish' !== $p->post_status ) { echo "skip $s\n"; continue; }
	update_post_meta( $p->ID, '_nzm_prev_status', 'publish' );
	update_post_meta( $p->ID, '_nzm_drafted', $ts );
	wp_update_post( array( 'ID' => $p->ID, 'post_status' => 'draft' ) );
	echo 'draft  ' . html_entity_decode( $p->post_title ) . " (/$s/)\n";
}
if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
