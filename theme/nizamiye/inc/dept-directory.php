<?php
/* [nzm_dept_directory] – searchable, grouped department directory for the All Departments page. */
function nzm_dept_icon( $slug ) {
	$i = array(
		'general-surgery'          => '<path d="M4 20l9-9"/><path d="M13 11l6.5-6.5a1.5 1.5 0 0 1 2 2L15 13z"/><path d="M4 20h5"/>',
		'neurosurgery'             => '<path d="M9 4a3 3 0 0 0-3 3 3 3 0 0 0-2 5 3 3 0 0 0 2 5 3 3 0 0 0 6 1V5a2 2 0 0 0-3-1z"/><path d="M15 4a3 3 0 0 1 3 3 3 3 0 0 1 2 5 3 3 0 0 1-2 5 3 3 0 0 1-6 1"/><path d="M16 21v-3"/>',
		'orthopaedics-traumatology'=> '<path d="M7 4a2 2 0 0 0-3 2.5A2 2 0 0 0 6.5 9L15 17.5a2 2 0 0 0 2.5 2.5A2 2 0 0 0 20 17a2 2 0 0 0-2.5-2.5L9 6.5A2 2 0 0 0 7 4z"/>',
		'urology'                  => '<path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11z"/><path d="M9.5 14.5a2.5 2.5 0 0 0 2.5 2.5"/>',
		'anaesthesiology'          => '<path d="M18 3l3 3M19.5 4.5L9 15M8 10l6 6M5 19l3-3M10.5 7.5l6 6"/><path d="M3 21l2-2"/>',
		'internal-medicine'        => '<path d="M6 3v6a5 5 0 0 0 10 0V3"/><path d="M11 14v2a4 4 0 0 0 8 0v-2"/><circle cx="19" cy="12" r="2"/><path d="M5 3h2M15 3h2"/>',
		'cardiology'               => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/><path d="M3.5 12h4l1.5-3 3 6 1.5-3h7"/>',
		'nephrology'               => '<path d="M9 4C5.5 4 4 7.5 4 11s1.5 9 5 9c2.5 0 3-2 2-4s-1-3 0-4.5S13 8 12 6s-1.5-2-3-2z"/><path d="M15 4c3.5 0 5 3.5 5 7s-1.5 9-5 9"/>',
		'neurology'                => '<path d="M9 4a3 3 0 0 0-3 3 3 3 0 0 0-2 5 3 3 0 0 0 2 5 3 3 0 0 0 6 1V5a2 2 0 0 0-3-1z"/><path d="M15 4a3 3 0 0 1 3 3 3 3 0 0 1 2 5 3 3 0 0 1-2 5 3 3 0 0 1-6 1V5"/>',
		'obstetrics-gynaecology'   => '<circle cx="12" cy="5" r="2.5"/><path d="M9 21v-5l-1-4a4 4 0 0 1 8 0c0 2-1 3-3 3.5"/><path d="M15 21v-4"/>',
		'pediatrics'               => '<circle cx="12" cy="12" r="8"/><path d="M9 10h.01M15 10h.01"/><path d="M9 14.5a4 4 0 0 0 6 0"/><path d="M12 4c-1 1.5 0 2.5 1 2"/>',
		'ophthalmology-eye-clinic' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
		'ent'                      => '<path d="M7 9a5 5 0 0 1 10 0c0 3-2.5 4-3 6s-1 4-3.5 4A2.5 2.5 0 0 1 8 16.5"/><path d="M10 9a2 2 0 0 1 4 0c0 1.5-2 2-2 3.5"/>',
		'dentistry'                => '<path d="M7 3c-2.5 0-4 2-3.5 5 .5 2.5 1.5 3.5 2 6s1 7 2.5 7 1.5-3 2-5 1-2 2-2 1.5 0 2 2 .5 5 2 5 2-4.5 2.5-7 1.5-3.5 2-6C20.5 5 19 3 16.5 3 14.5 3 13.5 4 12 4S9.5 3 7 3z"/>',
		'emergency-services'       => '<rect x="3" y="3" width="18" height="18" rx="4"/><path d="M12 8v8M8 12h8"/>',
		'cath-lab-2'               => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/><path d="M6.5 10h3l1.5-2.5 2 5 1.5-2.5h3"/>',
		'radiology'                => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M12 7v10M9 9h6M8.5 12h7M9 15h6"/>',
		'labor-delivery-rooms'     => '<path d="M3 18V8M3 14h18v4M21 14v-2a3 3 0 0 0-3-3h-7v5"/><circle cx="7" cy="11" r="2"/>',
		'laboratory'               => '<path d="M9 3h6M10 3v6l-5 9a2 2 0 0 0 1.8 3h10.4a2 2 0 0 0 1.8-3l-5-9V3"/><path d="M7.5 15h9"/>',
		'operating-theatres'       => '<path d="M4 9a8 4 0 0 1 16 0z"/><path d="M12 5V2"/><path d="M8 13l-1 3M12 13v4M16 13l1 3"/>',
		'pharmacy'                 => '<rect x="3" y="8" width="18" height="8" rx="4" transform="rotate(-45 12 12)"/><path d="M9.2 9.2l5.6 5.6"/>',
		'cardiovascular-surgery'   => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/><path d="M8 13l8-6M14 7h2v2"/>',
		'pediatric-surgery'        => '<circle cx="12" cy="7" r="3"/><path d="M7 21v-4a5 5 0 0 1 10 0v4"/><path d="M12 13v3M10.5 14.5h3"/>',
		'gastroenterology'         => '<path d="M9 3v3a3 3 0 0 0 3 3h2a4 4 0 0 1 0 8h-3a3 3 0 0 0-3 3v1"/><path d="M14 9a4 4 0 0 1 4 4"/>',
		'pulmonology'              => '<path d="M12 3v8M12 8l-3 3M12 8l3 3"/><path d="M8.5 9C5 10 4 14 4 17c0 2 1 3 2.5 3S9 19 9 17v-6"/><path d="M15.5 9C19 10 20 14 20 17c0 2-1 3-2.5 3S15 19 15 17v-6"/>',
		'hematology-oncology'      => '<path d="M12 3s6 6.5 6 11a6 6 0 0 1-12 0c0-4.5 6-11 6-11z"/><path d="M12 11v6M9 14h6"/>',
		'oncology'                 => '<path d="M12 21c-3-3-6-7.5-3-12 1-1.5 2-2 3-2s2 .5 3 2c3 4.5 0 9-3 12z"/><path d="M9 9l6 9M15 9l-6 9"/>',
		'dermatology'              => '<path d="M12 3c4 4 7 7.5 7 11a7 7 0 0 1-14 0c0-3.5 3-7 7-11z"/><circle cx="10" cy="13" r="1"/><circle cx="14" cy="16" r="1"/><circle cx="13" cy="11" r=".6"/>',
		'dietitian-services'       => '<path d="M12 7c-1-3-4-4-6-3 0 2 1 4 4 4"/><path d="M12 8c-4-2-8 1-8 6s3 7 5 7c1 0 2-.5 3-.5s2 .5 3 .5c2 0 5-2 5-7s-4-8-8-6z"/>',
		'physiotherapy'            => '<circle cx="13" cy="4" r="2"/><path d="M7 21l3-6 3 2v4M13 11l3 3 3-1M10 15l1-6 4 2"/>',
		'checkup'                  => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M9 12l2 2 4-4M9 17h6"/>',
	);
	$p = $i[ $slug ] ?? '<circle cx="12" cy="12" r="8"/><path d="M12 8v8M8 12h8"/>';
	return '<svg viewBox="0 0 24 24" aria-hidden="true">' . $p . '</svg>';
}
add_shortcode( 'nzm_dept_directory', function ( $atts ) {
	$atts   = shortcode_atts( array( 'group' => '', 'base' => '' ), $atts );
	$groups = nzm_departments();
	$arrow  = '<svg class="nzm-dcard__arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
	$kw     = array( 'pediatrics' => 'baby child kids', 'obstetrics-gynaecology' => 'baby pregnant pregnancy maternity antenatal', 'labor-delivery-rooms' => 'baby birth maternity', 'cardiology' => 'heart chest blood pressure', 'cath-lab-2' => 'heart angio stent', 'nephrology' => 'kidney dialysis', 'urology' => 'kidney prostate bladder', 'orthopaedics-traumatology' => 'bone joint knee back fracture', 'ophthalmology-eye-clinic' => 'eye vision cataract glasses', 'ent' => 'ear nose throat hearing', 'dentistry' => 'teeth tooth dental', 'neurology' => 'brain headache stroke epilepsy', 'neurosurgery' => 'brain spine', 'radiology' => 'x-ray scan ultrasound ct mri', 'laboratory' => 'blood test lab', 'emergency-services' => 'accident ambulance urgent', 'pharmacy' => 'medicine drugs', 'internal-medicine' => 'diabetes fever general', 'gastroenterology' => 'stomach liver endoscopy colonoscopy ulcer', 'pulmonology' => 'lung breathing asthma cough chest', 'dermatology' => 'skin acne hair', 'oncology' => 'cancer chemotherapy', 'hematology-oncology' => 'blood cancer anemia', 'dietitian-services' => 'diet nutrition weight food', 'physiotherapy' => 'rehab pain back exercise', 'checkup' => 'check-up screening package', 'pediatric-surgery' => 'baby child surgery', 'cardiovascular-surgery' => 'heart bypass valve' );
	$active = isset( $_GET['group'] ) ? sanitize_title( wp_unslash( $_GET['group'] ) ) : sanitize_title( $atts['group'] );
	$slugs  = array_map( 'sanitize_title', array_keys( $groups ) );
	if ( ! in_array( $active, $slugs, true ) ) { $active = ''; }
	$total  = 0;
	foreach ( $groups as $items ) { $total += count( $items ); }
	$h  = '<div class="nzm-dir">';
	$h .= '<div class="nzm-dir__tools"><label class="nzm-dir__search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><span class="screen-reader-text">Search departments</span><input type="search" placeholder="Search ' . (int) $total . ' departments and units, e.g. heart, eye, baby" data-nzm-dir-search></label>';
	$base = $atts['base'] ? home_url( $atts['base'] ) : get_permalink();
	$h .= '<nav class="nzm-dir__chips" aria-label="Filter by group">';
	$h .= '<a href="' . esc_url( $base ) . '" data-nzm-dir-group=""' . ( '' === $active ? ' aria-current="true"' : '' ) . '>All<span>' . (int) $total . '</span></a>';
	foreach ( $groups as $g => $items ) { $gs = sanitize_title( $g ); $h .= '<a href="' . esc_url( add_query_arg( 'group', $gs, $base ) ) . '" data-nzm-dir-group="' . esc_attr( $gs ) . '"' . ( $gs === $active ? ' aria-current="true"' : '' ) . '>' . esc_html( $g ) . '<span>' . count( $items ) . '</span></a>'; }
	$h .= '</nav></div>';
	foreach ( $groups as $g => $items ) {
		$h .= '<section class="nzm-dir__group" id="' . esc_attr( sanitize_title( $g ) ) . '"' . ( $active && sanitize_title( $g ) !== $active ? ' hidden' : '' ) . '><header><h2>' . esc_html( $g ) . '</h2><span>' . count( $items ) . ' ' . ( 1 === count( $items ) ? 'service' : 'services' ) . '</span></header><div class="nzm-dir__grid">';
		foreach ( $items as $d ) {
			$h .= '<a class="nzm-dcard" href="' . esc_url( home_url( $d[2] ) ) . '" data-nzm-dir-item="' . esc_attr( strtolower( $d[1] . ' ' . $d[4] . ' ' . $g . ' ' . ( $kw[ $d[0] ] ?? '' ) ) ) . '"><span class="nzm-dcard__ico">' . nzm_dept_icon( $d[0] ) . '</span><span class="nzm-dcard__body"><strong>' . esc_html( $d[1] ) . '</strong><small>' . esc_html( $d[4] ) . '</small></span>' . $arrow . '</a>';
		}
		$h .= '</div></section>';
	}
	$h .= '<p class="nzm-dir__none" hidden>No department matches your search. Call us on <a href="tel:+2348056339444">0805 633 9444</a> or <a href="https://api.whatsapp.com/send?phone=2348056339444">message us on WhatsApp</a> and we will guide you.</p></div>';
	$h .= '<script>(function(){var i=document.querySelector("[data-nzm-dir-search]");if(!i)return;var cards=[].slice.call(document.querySelectorAll("[data-nzm-dir-item]")),groups=[].slice.call(document.querySelectorAll(".nzm-dir__group")),chips=[].slice.call(document.querySelectorAll("[data-nzm-dir-group]")),none=document.querySelector(".nzm-dir__none"),active=(document.querySelector("[data-nzm-dir-group][aria-current]")||{}).getAttribute?document.querySelector("[data-nzm-dir-group][aria-current]").getAttribute("data-nzm-dir-group"):"";function run(){var q=i.value.trim().toLowerCase(),any=false;groups.forEach(function(g){var inG=!active||g.id===active,vis=false;[].forEach.call(g.querySelectorAll("[data-nzm-dir-item]"),function(c){var m=inG&&(!q||c.getAttribute("data-nzm-dir-item").indexOf(q)>-1);c.hidden=!m;if(m)vis=true;});g.hidden=!vis;if(vis)any=true;});none.hidden=any;}chips.forEach(function(c){c.addEventListener("click",function(e){e.preventDefault();active=c.getAttribute("data-nzm-dir-group");chips.forEach(function(x){x.removeAttribute("aria-current");});c.setAttribute("aria-current","true");if(history.replaceState)history.replaceState(null,"",c.href);run();});});i.addEventListener("input",run);run();var ac=document.querySelector("[data-nzm-dir-group][aria-current]");if(ac&&ac.parentNode)ac.parentNode.scrollLeft=ac.offsetLeft-ac.parentNode.offsetLeft-12;})();</script>';
	return $h;
} );
