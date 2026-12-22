<?php
/**
 * Nizamiye Beauty Clinic theme functions (Asokoro, Abuja). Based on the Nizamiye theme, with its own look.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'NZM_HOTLINE', '+234 912 333 3376' );
define( 'NZM_WHATSAPP', 'https://wa.me/2349123333376' ); // WhatsApp: the default for booking and messages

/* -------------------------------------------------------------------------
 * Setup, assets
 * ---------------------------------------------------------------------- */
add_action( 'after_setup_theme', function () {
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_editor_style( array( 'style.css', 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500;1,600&family=Montserrat:wght@400;500;600;700&display=swap' ) );
	add_image_size( 'nzm-doctor', 600, 750, true );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'nzm-fonts', 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500;1,600&family=Montserrat:wght@400;500;600;700&display=swap', array(), null );
	wp_enqueue_style( 'nzm-style', get_stylesheet_uri(), array(), (string) filemtime( get_stylesheet_directory() . '/style.css' ) );
	wp_register_script( 'nzm-site', false, array(), wp_get_theme()->get( 'Version' ), true );
	wp_enqueue_script( 'nzm-site' );
	wp_add_inline_script( 'nzm-site', 'window.nzmSearch=' . wp_json_encode( array(
		'api'   => esc_url_raw( rest_url( 'wp/v2/search' ) ),
		'home'  => esc_url_raw( home_url( '/' ) ),
		'depts' => array_values( array_map( function ( $d ) { return untrailingslashit( $d[2] ); }, nzm_department_flat() ) ),
	) ) . ';', 'before' );
	wp_add_inline_script( 'nzm-site', nzm_inline_js() );
} );

add_action( 'wp_head', function () {
	if ( ! has_site_icon() ) {
		echo '<link rel="icon" href="' . esc_url( get_theme_file_uri( 'assets/icon.svg' ) ) . '" type="image/svg+xml">' . "\n";
	}
	echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
}, 2 );

add_action( 'after_switch_theme', function () {
	nzm_register_content_types();
	flush_rewrite_rules();
} );

function nzm_inline_js() {
	return <<<'JS'
(function(){
  var h=document.querySelector('.nzm-site-header');
  if(h){var f=function(){h.classList.toggle('is-scrolled',window.scrollY>8)};f();window.addEventListener('scroll',f,{passive:true});}
  document.querySelectorAll('[data-nzm-doctors]').forEach(function(wrap){
    var cards=[].slice.call(wrap.querySelectorAll('.nzm-doc')),chips=[].slice.call(wrap.querySelectorAll('.nzm-chip')),
        search=wrap.querySelector('.nzm-doc-search'),empty=wrap.querySelector('.nzm-doc-empty'),dept='';
    function apply(){var q=(search&&search.value||'').toLowerCase().trim(),n=0;
      cards.forEach(function(c){var ok=(!dept||(' '+c.dataset.dept+' ').indexOf(' '+dept+' ')>-1)&&(!q||c.dataset.search.indexOf(q)>-1);c.hidden=!ok;if(ok)n++;});
      if(empty)empty.hidden=n>0;}
    chips.forEach(function(ch){ch.addEventListener('click',function(){dept=ch.dataset.dept;chips.forEach(function(x){x.classList.toggle('is-active',x===ch)});apply();});});
    if(search)search.addEventListener('input',apply);
    var p=new URLSearchParams(location.search).get('department');if(p){var t=wrap.querySelector('.nzm-chip[data-dept="'+p+'"]');if(t)t.click();}
  });
})();
(function(){
  var cfg=window.nzmSearch||{},box=document.getElementById('nzm-search');
  if(!box)return;
  var input=box.querySelector('input[name=s]'),list=box.querySelector('.nzm-search__results'),
      hint=box.querySelector('.nzm-search__hint'),last=null,timer=null,opener=null,ctrl=null;
  function open(e){if(e)e.preventDefault();opener=document.activeElement;box.hidden=false;document.documentElement.classList.add('nzm-search-on');setTimeout(function(){input.focus();input.select();},20);}
  function close(){box.hidden=true;document.documentElement.classList.remove('nzm-search-on');if(opener&&opener.focus)opener.focus();}
  function esc(t){var d=document.createElement('div');d.textContent=t==null?'':String(t);return d.innerHTML;}
  function label(r){
    if(r.subtype==='doctor')return 'Doctor';
    if(r.subtype==='post')return 'Article';
    try{var p=new URL(r.url).pathname.replace(/\/$/,'');if((cfg.depts||[]).indexOf(p)>-1)return 'Department';}catch(e){}
    return 'Page';
  }
  function render(items,q){
    if(!items.length){list.innerHTML='<li class="nzm-search__empty">No results for “'+esc(q)+'”. Try another word, or <a href="'+esc(cfg.home)+'contact/">contact us</a>.</li>';return;}
    var words=q.toLowerCase().split(/\s+/).filter(Boolean).map(function(w){return w.length>5?w.slice(0,Math.max(4,w.length-3)):w;});
    var weight={Department:20,Doctor:25,Page:10,Article:0};
    function score(r){var t=String(r.title||'').toLowerCase(),s=weight[label(r)],tw=t.split(/[^a-z0-9\u00c0-\u024f]+/);
      words.forEach(function(w){if(tw.some(function(x){return x.indexOf(w)===0;}))s+=(label(r)==='Department'?120:100);else if(t.indexOf(w)>-1)s+=60;});return s;}
    items.forEach(function(r,i){r._s=score(r)-i*0.01;});
    items.sort(function(a,b){return b._s-a._s;});
    list.innerHTML=items.map(function(r){var l=label(r);return '<li><a href="'+esc(r.url)+'"><span class="nzm-search__type nzm-search__type--'+l.toLowerCase()+'">'+l+'</span><span class="nzm-search__title">'+esc(r.title)+'</span></a></li>';}).join('')+
      '<li class="nzm-search__all"><a href="'+esc(cfg.home)+'?s='+encodeURIComponent(q)+'">See all results for “'+esc(q)+'” →</a></li>';
  }
  function run(){
    var q=input.value.trim();
    if(q.length<2){list.innerHTML='';hint.hidden=false;return;}
    hint.hidden=true;if(q===last)return;last=q;
    if(ctrl&&ctrl.abort)ctrl.abort();ctrl=window.AbortController?new AbortController():null;
    list.innerHTML='<li class="nzm-search__empty">Searching…</li>';
    var sq=q.split(/\s+/).map(function(w){return w.length>6?w.slice(0,w.length-3):w;}).join(' ');
    fetch(cfg.api+'?per_page=14&search='+encodeURIComponent(sq)+'&_fields=id,title,url,subtype',ctrl?{signal:ctrl.signal}:{})
      .then(function(r){if(!r.ok)throw 0;return r.json();})
      .then(function(d){if(q===input.value.trim())render(d,q);})
      .catch(function(e){if(e&&e.name==='AbortError')return;list.innerHTML='<li class="nzm-search__empty">Press Enter to search.</li>';});
  }
  input.addEventListener('input',function(){clearTimeout(timer);timer=setTimeout(run,220);});
  document.addEventListener('click',function(e){
    if(e.target.closest('[data-nzm-search-open]'))open(e);
    else if(e.target.closest('[data-nzm-search-close]')||e.target===box)close();
  });
  document.addEventListener('keydown',function(e){
    var typing=/input|textarea|select/i.test((e.target.tagName||''))||e.target.isContentEditable;
    if((e.key==='k'||e.key==='K')&&(e.ctrlKey||e.metaKey)){e.preventDefault();box.hidden?open():close();}
    else if(e.key==='/'&&!typing&&box.hidden){open(e);}
    else if(e.key==='Escape'&&!box.hidden){close();}
  });
})();
JS;
}

/* Search overlay, printed once at the end of every page */
add_action( 'wp_footer', function () {
	$links = array( 'All treatments' => '/treatments/', 'Laser hair removal' => '/treatments/laser-hair-removal/', 'Hydra Beauty Facial' => '/treatments/hydra-facial/', 'Before & after your treatment' => '/your-visit/', 'Contact us' => '/contact/' );
	echo '<div id="nzm-search" class="nzm-search" role="dialog" aria-modal="true" aria-label="Search" hidden><div class="nzm-search__panel">';
	echo '<form class="nzm-search__form" role="search" action="' . esc_url( home_url( '/' ) ) . '" method="get">';
	echo '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>';
	echo '<input type="search" name="s" autocomplete="off" placeholder="Search doctors, departments, services…" aria-label="Search the website">';
	echo '<button type="button" class="nzm-search__close" data-nzm-search-close aria-label="Close search">Close</button></form>';
	echo '<div class="nzm-search__hint"><p>Popular</p><ul>';
	foreach ( $links as $l => $u ) { echo '<li><a href="' . esc_url( home_url( $u ) ) . '">' . esc_html( $l ) . '</a></li>'; }
	echo '</ul></div><ul class="nzm-search__results" aria-live="polite"></ul></div></div>';
}, 5 );

/* Search results: include doctors and pages, newest posts last */
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() && $q->is_main_query() && $q->is_search() ) {
		$q->set( 'post_type', array( 'page', 'doctor', 'post' ) );
		$q->set( 'posts_per_page', 18 );
	}
} );

/* -------------------------------------------------------------------------
 * Departments data (single source for menus, grids and sidebars)
 * ---------------------------------------------------------------------- */
function nzm_departments() {
	static $d = null;
	if ( null === $d ) { $d = include __DIR__ . '/inc/departments.php'; }
	return $d;
}

function nzm_department_flat( $with_icons_only = false ) {
	$out = array();
	foreach ( nzm_departments() as $group => $items ) {
		foreach ( $items as $d ) {
			if ( $with_icons_only && ! $d[3] ) { continue; }
			$d[] = $group;
			$out[ $d[0] ] = $d;
		}
	}
	return $out;
}

/* [nzm_departments limit="12" group="" style="grid"] */
add_shortcode( 'nzm_departments', function ( $atts ) {
	$a     = shortcode_atts( array( 'limit' => 0, 'group' => '', 'grouped' => '0' ), $atts );
	$arrow = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
	$card  = function ( $d ) use ( $arrow ) {
		$icon = $d[3] ? '<img src="' . esc_url( $d[3] ) . '" alt="" width="56" height="56" loading="lazy">' : '<span class="nzm-dept__mono">' . esc_html( mb_substr( $d[1], 0, 1 ) ) . '</span>';
		return '<a class="nzm-dept" href="' . esc_url( home_url( $d[2] ) ) . '"><span class="nzm-dept__icon">' . $icon . '</span><span class="nzm-dept__body"><strong>' . esc_html( $d[1] ) . '</strong><small>' . esc_html( $d[4] ) . '</small></span>' . $arrow . '</a>';
	};
	if ( '1' === $a['grouped'] ) {
		$html = '';
		foreach ( nzm_departments() as $group => $items ) {
			$html .= '<div class="nzm-dept-group"><h2 class="nzm-dept-group__title">' . esc_html( $group ) . '</h2><div class="nzm-depts">';
			foreach ( $items as $d ) { $html .= $card( $d ); }
			$html .= '</div></div>';
		}
		return $html;
	}
	$items = nzm_department_flat( true );
	if ( $a['limit'] ) { $items = array_slice( $items, 0, (int) $a['limit'] ); }
	$html = '<div class="nzm-depts">';
	foreach ( $items as $d ) { $html .= $card( $d ); }
	return $html . '</div>';
} );

/* Sidebar department navigation */
add_shortcode( 'nzm_dept_nav', function () {
	$current = untrailingslashit( wp_parse_url( get_permalink(), PHP_URL_PATH ) ?: '' );
	$html    = '<nav class="nzm-deptnav" aria-label="Treatments">';
	foreach ( nzm_departments() as $group => $items ) {
		if ( nzm_is_flat_group( $group ) ) {   // Radiology, Pharmacy, Check-up: their own rows, not a fold-out group
			foreach ( $items as $d ) {
				$is   = untrailingslashit( $d[2] ) === $current;
				$html .= '<a class="nzm-deptnav__link" href="' . esc_url( home_url( $d[2] ) ) . '"' . ( $is ? ' aria-current="page"' : '' ) . '>' . esc_html( $d[1] ) . '</a>';
			}
			continue;
		}
		$html .= '<details' . ( nzm_group_has( $items, $current ) ? ' open' : '' ) . '><summary>' . esc_html( $group ) . '</summary><ul>';
		foreach ( $items as $d ) {
			$is   = untrailingslashit( $d[2] ) === $current;
			$html .= '<li><a href="' . esc_url( home_url( $d[2] ) ) . '"' . ( $is ? ' aria-current="page"' : '' ) . '>' . esc_html( $d[1] ) . '</a></li>';
		}
		$html .= '</ul></details>';
	}
	return $html . '<a class="nzm-deptnav__all" href="' . esc_url( home_url( '/treatments/' ) ) . '">All treatments →</a></nav>';
} );
function nzm_is_flat_group( $group ) { return 'Diagnostics & Services' === $group; }
function nzm_group_has( $items, $current ) {
	foreach ( $items as $d ) { if ( untrailingslashit( $d[2] ) === $current ) { return true; } }
	return false;
}

/* Hero tagline stored per page (taken from the old slideshow captions) */
add_shortcode( 'nzm_tagline', function () {
	$id = get_queried_object_id();
	$t  = $id ? get_post_meta( $id, 'nzm_tagline', true ) : '';
	if ( ! $t && is_singular( 'doctor' ) ) { $t = get_post_meta( $id, 'nzm_job', true ); }
	return $t ? '<p class="nzm-pagehero__tag">' . esc_html( $t ) . '</p>' : '';
} );

/* Breadcrumb-style eyebrow above page titles */
add_shortcode( 'nzm_eyebrow', function () {
	if ( is_singular( 'doctor' ) ) { return '<p class="nzm-eyebrow"><a href="' . esc_url( home_url( '/doctors/' ) ) . '">Our Doctors</a></p>'; }
	if ( is_singular( 'post' ) ) { return '<p class="nzm-eyebrow"><a href="' . esc_url( home_url( '/stay-healthy/' ) ) . '">Stay Healthy</a></p>'; }
	$id   = get_queried_object_id();
	$tpl  = $id ? get_page_template_slug( $id ) : '';
	$path = $id ? untrailingslashit( wp_parse_url( get_permalink( $id ), PHP_URL_PATH ) ) : '';
	foreach ( nzm_departments() as $group => $items ) {
		foreach ( $items as $d ) {
			if ( untrailingslashit( $d[2] ) === $path ) {
				return '<p class="nzm-eyebrow"><a href="' . esc_url( home_url( '/treatments/' ) ) . '">Treatments</a>' . ( nzm_is_flat_group( $group ) ? '' : ' <span>/</span> ' . esc_html( $group ) ) . '</p>';
			}
		}
	}
	if ( 'department' === $tpl ) { return '<p class="nzm-eyebrow">Treatments</p>'; }
	return '<p class="nzm-eyebrow">Nizamiye Beauty</p>';
} );

/* -------------------------------------------------------------------------
 * Doctors: post type, taxonomy, fields, shortcodes
 * ---------------------------------------------------------------------- */
function nzm_register_content_types() {
	register_post_type( 'doctor', array(
		'labels'        => array(
			'name' => 'Doctors', 'singular_name' => 'Doctor', 'add_new_item' => 'Add New Doctor',
			'edit_item' => 'Edit Doctor', 'all_items' => 'All Doctors', 'menu_name' => 'Doctors',
		),
		'public'        => true,
		'show_in_rest'  => true,
		'menu_icon'     => 'dashicons-groups',
		'menu_position' => 21,
		'has_archive'   => false,
		'rewrite'       => array( 'slug' => 'doctor', 'with_front' => false ),
		'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ),
	) );
	register_taxonomy( 'doctor_department', 'doctor', array(
		'labels'            => array( 'name' => 'Departments', 'singular_name' => 'Department', 'menu_name' => 'Departments' ),
		'public'            => false,
		'show_ui'           => true,
		'show_in_rest'      => true,
		'show_admin_column' => true,
		'hierarchical'      => true,
	) );
	register_post_meta( 'doctor', 'nzm_job', array( 'type' => 'string', 'single' => true, 'show_in_rest' => true ) );
	register_post_meta( 'doctor', 'nzm_photo', array( 'type' => 'string', 'single' => true, 'show_in_rest' => true ) );
}
add_action( 'init', 'nzm_register_content_types' );

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'nzm_doctor_details', 'Doctor details', function ( $post ) {
		wp_nonce_field( 'nzm_doc', 'nzm_doc_nonce' );
		echo '<p><label for="nzm_job"><strong>Title / specialty</strong> (for example "Consultant Cardiologist")</label><br>';
		echo '<input type="text" id="nzm_job" name="nzm_job" class="widefat" value="' . esc_attr( get_post_meta( $post->ID, 'nzm_job', true ) ) . '"></p>';
		echo '<p class="description">Photo: use “Featured image”. Department: tick it in the Departments box. Biography: write it in the main editor.</p>';
	}, 'doctor', 'normal', 'high' );
} );
add_action( 'save_post_doctor', function ( $post_id ) {
	if ( ! isset( $_POST['nzm_doc_nonce'] ) || ! wp_verify_nonce( $_POST['nzm_doc_nonce'], 'nzm_doc' ) ) { return; }
	if ( isset( $_POST['nzm_job'] ) ) { update_post_meta( $post_id, 'nzm_job', sanitize_text_field( wp_unslash( $_POST['nzm_job'] ) ) ); }
} );

/* Keep a short summary (specialty + department) in each doctor's excerpt so site search finds doctors by specialty */
function nzm_doctor_summary( $id ) {
	$terms = get_the_terms( $id, 'doctor_department' );
	$parts = array_filter( array( get_post_meta( $id, 'nzm_job', true ), ( $terms && ! is_wp_error( $terms ) ) ? implode( ', ', wp_list_pluck( $terms, 'name' ) ) : '' ) );
	return implode( ' – ', $parts );
}
function nzm_refresh_doctor_summary( $id ) {
	$sum = nzm_doctor_summary( $id );
	if ( get_post_field( 'post_excerpt', $id ) !== $sum ) {
		remove_action( 'save_post_doctor', 'nzm_doctor_summary_on_save', 30 );
		wp_update_post( array( 'ID' => $id, 'post_excerpt' => $sum ) );
		add_action( 'save_post_doctor', 'nzm_doctor_summary_on_save', 30 );
	}
}
function nzm_doctor_summary_on_save( $id ) {
	if ( wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) ) { return; }
	nzm_refresh_doctor_summary( $id );
}
add_action( 'save_post_doctor', 'nzm_doctor_summary_on_save', 30 );

function nzm_doctor_photo( $id, $size = 'nzm-doctor' ) {
	$url = get_post_meta( $id, 'nzm_photo', true );
	if ( $url && ! has_post_thumbnail( $id ) ) {
		return '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( get_the_title( $id ) ) . '" loading="lazy" onerror="this.remove()">';
	}
	if ( has_post_thumbnail( $id ) ) {
		return get_the_post_thumbnail( $id, $size, array( 'loading' => 'lazy', 'alt' => get_the_title( $id ) ) );
	}
	$url = get_post_meta( $id, 'nzm_photo', true );
	if ( $url ) { return '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( get_the_title( $id ) ) . '" loading="lazy">'; }
	return '<span class="nzm-doc__placeholder" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span>';
}

function nzm_doctor_card( $p ) {
	$terms = get_the_terms( $p->ID, 'doctor_department' );
	$slugs = $terms && ! is_wp_error( $terms ) ? wp_list_pluck( $terms, 'slug' ) : array();
	$names = $terms && ! is_wp_error( $terms ) ? wp_list_pluck( $terms, 'name' ) : array();
	$job   = get_post_meta( $p->ID, 'nzm_job', true );
	$s     = strtolower( $p->post_title . ' ' . $job . ' ' . implode( ' ', $names ) );
	return '<a class="nzm-doc" href="' . esc_url( get_permalink( $p ) ) . '" data-dept="' . esc_attr( implode( ' ', $slugs ) ) . '" data-search="' . esc_attr( $s ) . '">'
		. '<span class="nzm-doc__photo">' . nzm_doctor_photo( $p->ID ) . '</span>'
		. '<span class="nzm-doc__body"><strong>' . esc_html( $p->post_title ) . '</strong>'
		. ( $job ? '<span class="nzm-doc__job">' . esc_html( $job ) . '</span>' : '' )
		. ( $names ? '<span class="nzm-doc__dept">' . esc_html( implode( ', ', $names ) ) . '</span>' : '' )
		. '</span></a>';
}

/* [nzm_doctors department="auto|slug" limit="0" filter="0" heading="1"] */
add_shortcode( 'nzm_doctors', function ( $atts ) {
	$a = shortcode_atts( array( 'department' => '', 'limit' => 0, 'filter' => '0', 'heading' => '0' ), $atts );
	$args = array( 'post_type' => 'doctor', 'post_status' => 'publish', 'posts_per_page' => $a['limit'] ? (int) $a['limit'] : -1, 'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC' ) );
	$dept = $a['department'];
	if ( 'auto' === $dept ) {
		$obj  = get_queried_object();
		$dept = ( $obj instanceof WP_Post ) ? $obj->post_name : '';
		if ( ! $dept || ! term_exists( $dept, 'doctor_department' ) ) { return ''; }
	}
	if ( $dept ) {
		$args['tax_query'] = array( array( 'taxonomy' => 'doctor_department', 'field' => 'slug', 'terms' => $dept ) );
	}
	$docs = get_posts( $args );
	if ( ! $docs ) {
		return '1' === $a['filter'] ? '<p class="nzm-doc-empty-all">Our doctor profiles are being updated. Please call <a href="tel:+2349123333376">' . NZM_HOTLINE . '</a> to book with a specialist.</p>' : '';
	}
	$html = '<div class="nzm-doctors" data-nzm-doctors>';
	if ( '1' === $a['heading'] ) {
		$t = get_term_by( 'slug', $dept, 'doctor_department' );
		$html .= '<h2 class="nzm-doctors__title">Meet our ' . esc_html( $t ? $t->name : '' ) . ' specialists</h2>';
	}
	if ( '1' === $a['filter'] ) {
		$terms = get_terms( array( 'taxonomy' => 'doctor_department', 'hide_empty' => true ) );
		$html .= '<div class="nzm-doc-tools"><input class="nzm-doc-search" type="search" placeholder="Search by name or specialty…" aria-label="Search doctors"><div class="nzm-chips"><button type="button" class="nzm-chip is-active" data-dept="">All</button>';
		foreach ( $terms as $t ) {
			$html .= '<button type="button" class="nzm-chip" data-dept="' . esc_attr( $t->slug ) . '">' . esc_html( $t->name ) . '</button>';
		}
		$html .= '</div></div>';
	}
	$html .= '<div class="nzm-doc-grid">';
	foreach ( $docs as $p ) { $html .= nzm_doctor_card( $p ); }
	$html .= '</div><p class="nzm-doc-empty" hidden>No doctors match your search.</p></div>';
	return $html;
} );

/* Doctor details on single doctor pages */
add_shortcode( 'nzm_doctor_meta', function () {
	$id = get_the_ID();
	if ( ! $id ) { return ''; }
	$terms = get_the_terms( $id, 'doctor_department' );
	$html  = '<div class="nzm-docmeta"><div class="nzm-docmeta__photo">' . nzm_doctor_photo( $id ) . '</div><div class="nzm-docmeta__info">';
	if ( $terms && ! is_wp_error( $terms ) ) {
		$flat = nzm_department_flat();
		foreach ( $terms as $t ) {
			$url   = isset( $flat[ $t->slug ] ) ? home_url( $flat[ $t->slug ][2] ) : home_url( '/all-departments/' );
			$html .= '<a class="nzm-pill" href="' . esc_url( $url ) . '">' . esc_html( $t->name ) . '</a> ';
		}
	}
	$html .= '<div class="nzm-docmeta__cta"><a class="nzm-btn" href="' . esc_url( NZM_WHATSAPP ) . '">Book an appointment</a><a class="nzm-btn nzm-btn--ghost" href="tel:+2349123333376">Call ' . NZM_HOTLINE . '</a></div></div></div>';
	return $html;
} );

/* Doctor page pieces: photo column, and department pills + booking buttons */
add_shortcode( 'nzm_doctor_photo', function () {
	$id = get_the_ID();
	return $id ? '<div class="nzm-docmeta__photo">' . nzm_doctor_photo( $id ) . '</div>' : '';
} );
add_shortcode( 'nzm_doctor_actions', function () {
	$id = get_the_ID();
	if ( ! $id ) { return ''; }
	$terms = get_the_terms( $id, 'doctor_department' );
	$html  = '<div class="nzm-docactions">';
	if ( $terms && ! is_wp_error( $terms ) ) {
		$flat = nzm_department_flat();
		$html .= '<div class="nzm-docactions__pills">';
		foreach ( $terms as $t ) {
			$url   = isset( $flat[ $t->slug ] ) ? home_url( $flat[ $t->slug ][2] ) : home_url( '/doctors/?department=' . $t->slug );
			$html .= '<a class="nzm-pill" href="' . esc_url( $url ) . '">' . esc_html( $t->name ) . '</a>';
		}
		$html .= '</div>';
	}
	$html .= '<div class="nzm-docmeta__cta"><a class="nzm-btn" href="' . esc_url( NZM_WHATSAPP ) . '">Book an appointment</a><a class="nzm-btn nzm-btn--ghost" href="tel:+2349123333376">Call ' . NZM_HOTLINE . '</a></div></div>';
	return $html;
} );

/* Small helper: current year */
add_shortcode( 'nzm_year', function () { return gmdate( 'Y' ); } );

/* Make sure shortcodes inside template-part HTML blocks are processed */
add_filter( 'render_block_core/html', 'do_shortcode' );
require_once __DIR__ . '/inc/dept-directory.php';

/* Sticky helpers: share the sticky header's height (and a table head's height) with CSS */
add_action( 'wp_footer', function () {
	echo '<script>(function(){var r=document.documentElement;function m(){var h=document.querySelector(".wp-site-blocks > header");if(h){r.style.setProperty("--and-head-h",h.getBoundingClientRect().height+"px");}var t=document.querySelector(".and-cu__table thead");if(t){r.style.setProperty("--and-thead-h",t.getBoundingClientRect().height+"px");}}m();window.addEventListener("load",m);window.addEventListener("resize",m);})();</script>';
}, 99 );

/* FAQ search: filters questions on any page with [data-and-faq-search] */
add_action( 'wp_footer', function () {
	echo '<script>(function(){var i=document.querySelector("[data-and-faq-search]");if(!i)return;var items=[].slice.call(document.querySelectorAll("[data-and-faq-item]")),groups=[].slice.call(document.querySelectorAll("[data-and-faq-group]")),none=document.querySelector("[data-and-faq-none]");i.addEventListener("input",function(){var q=i.value.trim().toLowerCase(),any=false;items.forEach(function(d){var m=!q||d.textContent.toLowerCase().indexOf(q)>-1;d.hidden=!m;if(q&&m)d.open=true;if(!q)d.open=false;if(m)any=true;});groups.forEach(function(g){g.hidden=!g.querySelector("[data-and-faq-item]:not([hidden])");});if(none)none.hidden=any;});})();</script>';
}, 99 );

/* Feedback page: highlight the shift manager on duty (Lagos time) and send the form by email */
add_action( 'wp_footer', function () {
	echo '<script>(function(){var s=document.querySelectorAll("[data-and-shift]");if(s.length){var h=parseInt(new Intl.DateTimeFormat("en-GB",{hour:"2-digit",hour12:false,timeZone:"Africa/Lagos"}).format(new Date()),10);var k=(h>=8&&h<17)?"day":"night";s.forEach(function(e){if(e.getAttribute("data-and-shift")===k)e.classList.add("is-now");});}var f=document.querySelector("[data-and-feedback]");if(!f)return;f.addEventListener("submit",function(e){e.preventDefault();var d=new FormData(f),t=(f.querySelector("input[name=type]:checked")||{}).nextElementSibling;var type=t?t.textContent:"Feedback";var body="Type: "+type+"\nName: "+(d.get("name")||"")+"\nPhone or email: "+(d.get("contact")||"")+"\nDepartment or service: "+(d.get("dept")||"")+"\nDate of visit: "+(d.get("date")||"")+"\n\n"+(d.get("message")||"");window.open(f.getAttribute("data-wa")+"?text="+encodeURIComponent(type+" from the website\n\n"+body),"_blank","noopener");});})();</script>';
}, 99 );

/* Department pages: "Show all" for the list of treatments */
add_action( 'wp_footer', function () {
	echo '<script>(function(){document.querySelectorAll("[data-nzm-more-btn]").forEach(function(b){var l=b.closest("p").previousElementSibling;var t=b.textContent;b.addEventListener("click",function(){var o=l.classList.toggle("is-open");b.textContent=o?"Show fewer":t;});});})();</script>';
}, 99 );

/* Insurance page: search the insurer list */
add_action( 'wp_footer', function () {
	if ( ! is_page( 'insurance' ) ) { return; }
	echo '<script>(function(){var i=document.querySelector("[data-nzm-ins-search]");if(!i)return;var it=[].slice.call(document.querySelectorAll("[data-nzm-ins-item]")),n=document.querySelector(".nzm-ins__none");i.addEventListener("input",function(){var q=i.value.trim().toLowerCase(),a=0;it.forEach(function(x){var m=!q||x.getAttribute("data-nzm-ins-item").indexOf(q)>-1;x.hidden=!m;if(m)a++;});n.hidden=a>0;});})();</script>';
} );

/* Insurance page: search the insurer list */
add_action( 'wp_footer', function () {
	if ( ! is_page( 'insurance' ) ) { return; }
	echo '<script>(function(){var i=document.querySelector("[data-aso-ins-search]");if(!i)return;var it=[].slice.call(document.querySelectorAll("[data-aso-ins-item]")),n=document.querySelector(".aso-ins__none");i.addEventListener("input",function(){var q=i.value.trim().toLowerCase(),a=0;it.forEach(function(x){var m=!q||x.getAttribute("data-aso-ins-item").indexOf(q)>-1;x.hidden=!m;if(m)a++;});n.hidden=a>0;});})();</script>';
} );

// The CoolSculpting page was renamed Cold Lipolysis: send old links to the new address.
add_action( 'template_redirect', function () {
	$path = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	if ( 'treatments/coolsculpting' === $path || 'coolsculpting' === $path ) {
		wp_safe_redirect( home_url( '/treatments/cold-lipolysis/' ), 301 );
		exit;
	}
}, 1 );
