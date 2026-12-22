<?php
/* [and_dept_directory] – searchable, grouped department directory for the All Departments page. */
function and_dept_icon( $slug ) {
	$i = array(
		'ultherapy' => '<path d="M4 16c2.7-2.7 5.3-2.7 8 0s5.3 2.7 8 0"/><path d="M12 3v9M8.5 6.5L12 3l3.5 3.5"/>',
		'morpheus8' => '<rect x="4" y="4" width="16" height="16" rx="4"/><path d="M8.5 8.5h.01M12 8.5h.01M15.5 8.5h.01M8.5 12h.01M12 12h.01M15.5 12h.01M8.5 15.5h.01M12 15.5h.01M15.5 15.5h.01"/>',
		'anti-wrinkle-injections' => '<path d="M18 2l4 4M15 5l4 4M17 7L7.5 16.5l-3 .5.5-3L14.5 4.5M2 22l3.5-3.5M10 10l2 2M12.5 7.5l2 2"/>',
		'dermal-fillers' => '<path d="M12 3c3.2 4.2 6 7.4 6 11a6 6 0 0 1-12 0c0-3.6 2.8-6.8 6-11z"/><path d="M9.5 14.5a2.5 2.5 0 0 0 2.5 2.5"/>',
		'hydra-facial' => '<path d="M12 3a7 8 0 0 0-7 8c0 4.6 3.1 9 7 10 3.9-1 7-5.4 7-10a7 8 0 0 0-7-8z"/><path d="M9.5 10.5h.01M14.5 10.5h.01M9.5 14.5c1.5 1.2 3.5 1.2 5 0"/>',
		'medical-facials-peels' => '<path d="M5 21c0-9 5-15 15-16-1 10-7 15-15 16z"/><path d="M5 21l8-8"/>',
		'microneedling' => '<path d="M5 19l2.5-.5L18 8l-2-2L5.5 16.5z"/><path d="M14.5 4.5l5 5M19 2l3 3M3.5 20.5l1.5-1.5"/>',
		'mesotherapy' => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M5.6 5.6l2.8 2.8M15.6 15.6l2.8 2.8M5.6 18.4l2.8-2.8M15.6 8.4l2.8-2.8"/>',
		'evolvex' => '<circle cx="12" cy="4.5" r="2"/><path d="M7.5 9h9l-1.5 5.5h-6zM9.5 14.5L8.5 21M14.5 14.5l1 6.5"/>',
		'cold-lipolysis' => '<path d="M12 2v20M3.3 7l17.4 10M3.3 17L20.7 7"/><path d="M9 3.5l3 2 3-2M9 20.5l3-2 3 2"/>',
		'velashape' => '<path d="M3 7c3-2 6 2 9 0s6-2 9 0M3 12c3-2 6 2 9 0s6-2 9 0M3 17c3-2 6 2 9 0s6-2 9 0"/>',
		'pressotherapy' => '<path d="M9 3h6v7l1.5 11h-4l-.5-6-.5 6h-4L9 10z"/><path d="M8 7h8M8 12h8"/>',
		'g5-massage' => '<circle cx="12" cy="12" r="3.5"/><path d="M4 12a8 8 0 0 1 2.3-5.7M17.7 6.3A8 8 0 0 1 20 12M20 12a8 8 0 0 1-2.3 5.7M6.3 17.7A8 8 0 0 1 4 12"/>',
		'laser-hair-removal' => '<path d="M4 20l9.5-9.5"/><path d="M13.5 10.5l1.5-6.5 2 2 2 2-6.5 1.5"/><path d="M5 9l2 1M9 4l1 2M3 14h3"/>',
		'lumecca' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
		'cosmetic-surgery' => '<path d="M4 20l9-9"/><path d="M13 11l6.5-6.5a1.5 1.5 0 0 1 2 2L15 13z"/><path d="M4 20h5"/>',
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
		'dermatology' => '<path d="M12 3c4 4 7 7.5 7 11a7 7 0 0 1-14 0c0-3.5 3-7 7-11z"/><circle cx="10" cy="13" r="1"/><circle cx="14" cy="16" r="1"/><circle cx="13" cy="11" r=".6"/>',
		'dietitian-services' => '<path d="M12 7c-1-3-4-4-6-3 0 2 1 4 4 4"/><path d="M12 8c-4-2-8 1-8 6s3 7 5 7c1 0 2-.5 3-.5s2 .5 3 .5c2 0 5-2 5-7s-4-8-8-6z"/>',
		'physiotherapy' => '<circle cx="13" cy="4" r="2"/><path d="M7 21l3-6 3 2v4M13 11l3 3 3-1M10 15l1-6 4 2"/>',
		'checkup' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M9 12l2 2 4-4M9 17h6"/>',
		'dental-clinic' => '<path d="M7 3c-2.5 0-4 2-3.5 5 .5 2.5 1.5 3.5 2 6s1 7 2.5 7 1.5-3 2-5 1-2 2-2 1.5 0 2 2 .5 5 2 5 2-4.5 2.5-7 1.5-3.5 2-6C20.5 5 19 3 16.5 3 14.5 3 13.5 4 12 4S9.5 3 7 3z"/>',
	);
	$p = $i[ $slug ] ?? '<circle cx="12" cy="12" r="8"/><path d="M12 8v8M8 12h8"/>';
	return '<svg viewBox="0 0 24 24" aria-hidden="true">' . $p . '</svg>';
}
add_shortcode( 'and_dept_directory', function () {
	$groups = nzm_departments();
	$arrow  = '<svg class="and-dcard__arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
	$kw     = array( 'ultherapy' => 'lift sagging jowls neck brow tighten ultrasound', 'morpheus8' => 'acne scars pores tighten radiofrequency rf microneedling', 'anti-wrinkle-injections' => 'botox wrinkles lines frown forehead crow', 'dermal-fillers' => 'lips cheeks volume hyaluronic', 'hydra-facial' => 'facial glow cleanse blackheads hydration', 'medical-facials-peels' => 'peel pigmentation dark spots dull acne', 'microneedling' => 'dermapen scars pores collagen', 'mesotherapy' => 'hair loss glow vitamins', 'evolvex' => 'tummy belly arms thighs tone muscle tighten', 'cold-lipolysis' => 'coolsculpting cryolipolysis fat freeze belly love handles', 'velashape' => 'cellulite thighs bum', 'pressotherapy' => 'legs swelling lymphatic drainage', 'g5-massage' => 'massage cellulite relax', 'laser-hair-removal' => 'hair removal laser underarm legs bikini beard', 'lumecca' => 'ipl pigmentation sun spots redness veins vasculaze', 'cosmetic-surgery' => 'surgery nose rhinoplasty tummy tuck liposuction breast facelift eyelid bbl' );
	$active = isset( $_GET['group'] ) ? sanitize_title( wp_unslash( $_GET['group'] ) ) : '';
	$slugs  = array_map( 'sanitize_title', array_keys( $groups ) );
	if ( ! in_array( $active, $slugs, true ) ) { $active = ''; }
	$total  = 0;
	foreach ( $groups as $items ) { $total += count( $items ); }
	$h  = '<div class="and-dir">';
	$h .= '<div class="and-dir__tools"><label class="and-dir__search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg><span class="screen-reader-text">Search treatments</span><input type="search" placeholder="Search ' . (int) $total . ' treatments, e.g. wrinkles, acne, hair, cellulite" data-and-dir-search></label>';
	$base = get_permalink();
	$h .= '<nav class="and-dir__chips" aria-label="Filter by group">';
	$h .= '<a href="' . esc_url( $base ) . '" data-and-dir-group=""' . ( '' === $active ? ' aria-current="true"' : '' ) . '>All<span>' . (int) $total . '</span></a>';
	foreach ( $groups as $g => $items ) { $gs = sanitize_title( $g ); $h .= '<a href="' . esc_url( add_query_arg( 'group', $gs, $base ) ) . '" data-and-dir-group="' . esc_attr( $gs ) . '"' . ( $gs === $active ? ' aria-current="true"' : '' ) . '>' . esc_html( $g ) . '<span>' . count( $items ) . '</span></a>'; }
	$h .= '</nav></div>';
	foreach ( $groups as $g => $items ) {
		$h .= '<section class="and-dir__group" id="' . esc_attr( sanitize_title( $g ) ) . '"' . ( $active && sanitize_title( $g ) !== $active ? ' hidden' : '' ) . '><header><h2>' . esc_html( $g ) . '</h2><span>' . count( $items ) . ' ' . ( 1 === count( $items ) ? 'treatment' : 'treatments' ) . '</span></header><div class="and-dir__grid">';
		foreach ( $items as $d ) {
			$h .= '<a class="and-dcard" href="' . esc_url( home_url( $d[2] ) ) . '" data-and-dir-item="' . esc_attr( strtolower( $d[1] . ' ' . $d[4] . ' ' . $g . ' ' . ( $kw[ $d[0] ] ?? '' ) ) ) . '"><span class="and-dcard__ico">' . and_dept_icon( $d[0] ) . '</span><span class="and-dcard__body"><strong>' . esc_html( $d[1] ) . '</strong><small>' . esc_html( $d[4] ) . '</small></span>' . $arrow . '</a>';
		}
		$h .= '</div></section>';
	}
	$h .= '<p class="and-dir__none" hidden>No treatment matches your search. Message or call us on <a href="tel:+2349123333376">+234 912 333 3376</a> and we will guide you.</p></div>';
	$h .= '<script>(function(){var i=document.querySelector("[data-and-dir-search]");if(!i)return;var cards=[].slice.call(document.querySelectorAll("[data-and-dir-item]")),groups=[].slice.call(document.querySelectorAll(".and-dir__group")),chips=[].slice.call(document.querySelectorAll("[data-and-dir-group]")),none=document.querySelector(".and-dir__none"),active=(document.querySelector("[data-and-dir-group][aria-current]")||{}).getAttribute?document.querySelector("[data-and-dir-group][aria-current]").getAttribute("data-and-dir-group"):"";function run(){var q=i.value.trim().toLowerCase(),any=false;groups.forEach(function(g){var inG=!active||g.id===active,vis=false;[].forEach.call(g.querySelectorAll("[data-and-dir-item]"),function(c){var m=inG&&(!q||c.getAttribute("data-and-dir-item").indexOf(q)>-1);c.hidden=!m;if(m)vis=true;});g.hidden=!vis;if(vis)any=true;});none.hidden=any;}chips.forEach(function(c){c.addEventListener("click",function(e){e.preventDefault();active=c.getAttribute("data-and-dir-group");chips.forEach(function(x){x.removeAttribute("aria-current");});c.setAttribute("aria-current","true");if(history.replaceState)history.replaceState(null,"",c.href);run();});});i.addEventListener("input",run);run();var ac=document.querySelector("[data-and-dir-group][aria-current]");if(ac&&ac.parentNode)ac.parentNode.scrollLeft=ac.offsetLeft-ac.parentNode.offsetLeft-12;})();</script>';
	return $h;
} );
