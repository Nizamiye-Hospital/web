<?php
// Switches visible British spellings to American on Anderson's staging. Leaves page addresses (slugs, links) alone.
if ( home_url() !== 'https://staging.andersonshospital.com' ) { exit( "not staging\n" ); }
$map = array( 'Paediatrician' => 'Pediatrician', 'Paediatrics' => 'Pediatrics', 'paediatric' => 'pediatric', 'Paediatric' => 'Pediatric',
	'Orthopaedics' => 'Orthopedics', 'Orthopaedic' => 'Orthopedic', 'orthopaedic' => 'orthopedic',
	'Anaesthesiology' => 'Anesthesiology', 'anaesthesiology' => 'anesthesiology', 'Anaesthesia' => 'Anesthesia', 'anaesthesia' => 'anesthesia', 'Anaesthetic' => 'Anesthetic', 'anaesthetic' => 'anesthetic', 'Anaesthetist' => 'Anesthetist', 'anaesthetist' => 'anesthetist',
	'Gynaecology' => 'Gynecology', 'gynaecology' => 'gynecology', 'Gynaecological' => 'Gynecological', 'gynaecological' => 'gynecological', 'Gynaecologist' => 'Gynecologist', 'gynaecologist' => 'gynecologist',
	'Labour' => 'Labor', 'labour' => 'labor' );
$fix = function ( $text ) use ( $map ) {
	foreach ( $map as $from => $to ) {
		// skip words that are part of a link or address (next to / or -, or inside href/src)
		$text = preg_replace( '/(?<![\/\-\w])' . preg_quote( $from, '/' ) . '(?![\-\w]*\/)/u', $to, $text );
	}
	return $text;
};
global $wpdb;
$ids = $wpdb->get_col( "SELECT ID FROM $wpdb->posts WHERE post_status='publish' AND post_type IN ('page','doctor','wp_navigation') AND (post_title REGEXP 'aediatr|rthopaed|naesth|ynaec|abour' OR post_content REGEXP 'aediatr|rthopaed|naesth|ynaec|abour')" );
foreach ( $ids as $id ) {
	$p = get_post( $id );
	$t = $fix( $p->post_title ); $c = $fix( $p->post_content );
	if ( $t === $p->post_title && $c === $p->post_content ) { continue; }
	add_post_meta( $id, '_nzm_prev_content_spelling', wp_slash( $p->post_content ), true );
	$wpdb->update( $wpdb->posts, array( 'post_title' => $t, 'post_content' => $c ), array( 'ID' => $id ) );
	clean_post_cache( $id );
	echo "$id {$p->post_type}: $t\n";
}
foreach ( $wpdb->get_results( "SELECT post_id, meta_value FROM $wpdb->postmeta WHERE meta_key IN ('nzm_tagline','nzm_job') AND meta_value REGEXP 'aediatr|rthopaed|naesth|ynaec|abour'" ) as $m ) {
	$k = get_post_meta( $m->post_id, 'nzm_tagline', true ) === $m->meta_value ? 'nzm_tagline' : 'nzm_job';
	update_post_meta( $m->post_id, $k, $fix( $m->meta_value ) ); echo "meta {$m->post_id}\n";
}
foreach ( get_terms( array( 'taxonomy' => 'doctor_department', 'hide_empty' => false ) ) as $term ) {
	$n = $fix( $term->name ); if ( $n !== $term->name ) { wp_update_term( $term->term_id, 'doctor_department', array( 'name' => $n ) ); echo "term $n\n"; }
}
echo "left: " . $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->posts WHERE post_status='publish' AND post_type IN ('page','doctor') AND (post_title REGEXP 'aediatr|rthopaed|naesth|ynaec|abour')" ) . " titles\n";
