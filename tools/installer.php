<?php
/* NZM installer: writes the theme, converts Enfold pages, seeds doctors, builds menus + home. Runs once per version. */
if ( ! defined( 'NZM_INSTALL_VERSION' ) ) {
define( 'NZM_INSTALL_VERSION', '__VERSION__' );

if ( ! class_exists( 'NZM_Installer' ) ) :
class NZM_Installer {
	public $log = array();
	public $theme_dir;
	public $depts = array(); // slug => [name, url, group, desc]

	static function files() { return __FILES__; }

	function say( $m ) {
		$this->log[] = $m;
		$st = get_option( 'nzm_install_state', array() );
		$st['log'][] = $m;
		update_option( 'nzm_install_state', $st, false );
	}
	function state() { return get_option( 'nzm_install_state', array() ); }
	function set_state( $k, $v ) { $st = $this->state(); $st[ $k ] = $v; update_option( 'nzm_install_state', $st, false ); }

	/* Runs in short steps; each admin page load continues where the last one stopped. */
	function run() {
		@set_time_limit( 120 );
		$t0 = microtime( true );
		$this->theme_dir = WP_CONTENT_DIR . '/themes/nizamiye';
		if ( isset( $_GET['nzm_deploy'] ) && 'doctors' === $_GET['nzm_deploy'] ) {
			$this->theme_dir = WP_CONTENT_DIR . '/themes/nizamiye';
			$this->load_depts(); $this->register_types();
			$this->apply_doctor_profiles();
			if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
			return;
		}
		if ( isset( $_GET['nzm_deploy'] ) && 'pages' === $_GET['nzm_deploy'] ) {
			$this->write_theme();
			$this->load_depts(); $this->register_types();
			$nav = get_posts( array( 'post_type' => 'wp_navigation', 'name' => 'nzm-primary', 'post_status' => 'any', 'numberposts' => 1 ) );
			if ( $nav ) { $this->patch_header( $nav[0]->ID ); }
			$this->special_pages( $this->cf7_shortcode() );
			if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
			return;
		}
		if ( isset( $_GET['nzm_deploy'] ) && 'theme' === $_GET['nzm_deploy'] ) {
			$this->write_theme();
			$nav = get_posts( array( 'post_type' => 'wp_navigation', 'name' => 'nzm-primary', 'post_status' => 'any', 'numberposts' => 1 ) );
			if ( $nav ) { $this->patch_header( $nav[0]->ID ); }
			if ( function_exists( 'nzm_refresh_doctor_summary' ) ) {
				foreach ( get_posts( array( 'post_type' => 'doctor', 'numberposts' => -1, 'post_status' => 'any', 'fields' => 'ids' ) ) as $did ) { nzm_refresh_doctor_summary( $did ); }
			}
			if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
			return;
		}
		$st = $this->state();
		if ( empty( $st['version'] ) || $st['version'] !== NZM_INSTALL_VERSION ) {
			$st = array( 'version' => NZM_INSTALL_VERSION, 'step' => 'theme', 'offset' => 0, 'log' => array() );
			update_option( 'nzm_install_state', $st, false );
			delete_option( 'nzm_install_doctors' );
		}
		while ( microtime( true ) - $t0 < 18 ) {
			$st   = $this->state();
			$step = $st['step'];
			$this->set_state( 'current', $step . ' @' . $st['offset'] );
			if ( 'theme' === $step ) {
				$this->write_theme();
				$this->set_state( 'step', 'nav' );
			} elseif ( 'nav' === $step ) {
				$this->load_depts(); $this->register_types();
				$this->patch_header( $this->build_navigation() );
				$this->set_state( 'step', 'convert' );
			} elseif ( 'convert' === $step ) {
				$this->load_depts(); $this->register_types();
				$done = $this->convert_batch( $this->cf7_shortcode(), (int) $st['offset'], 8 );
				if ( $done ) { $this->set_state( 'step', 'doctors' ); } else { $this->set_state( 'offset', (int) $st['offset'] + 8 ); }
			} elseif ( 'doctors' === $step ) {
				$this->load_depts(); $this->register_types();
				$this->seed_doctors( get_option( 'nzm_install_doctors', array() ) );
				$this->set_state( 'step', 'special' );
			} elseif ( 'special' === $step ) {
				$this->load_depts(); $this->register_types();
				$this->special_pages( $this->cf7_shortcode() );
				$this->set_state( 'step', 'finish' );
			} elseif ( 'finish' === $step ) {
				$this->finish();
				$this->set_state( 'step', 'done' );
			} else {
				break;
			}
		}
	}

	function finish() {
		if ( 'nizamiye' !== get_stylesheet() ) {
			switch_theme( 'nizamiye' );
			$this->say( 'Theme switched to Nizamiye Hospital (Enfold is still installed).' );
		}
		foreach ( get_posts( array( 'post_type' => array( 'wp_template_part', 'wp_template' ), 'numberposts' => -1, 'post_status' => 'any', 'tax_query' => array( array( 'taxonomy' => 'wp_theme', 'field' => 'name', 'terms' => 'nizamiye' ) ) ) ) as $p ) {
			wp_delete_post( $p->ID, true );
		}
		foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'draft', 'numberposts' => 20, 's' => 'NZMPAY' ) ) as $p ) {
			if ( 0 === strpos( $p->post_title, 'NZMPAY' ) ) { wp_trash_post( $p->ID ); }
		}
		$this->register_types();
		flush_rewrite_rules();
		if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
		if ( function_exists( 'wp_cache_flush' ) ) { wp_cache_flush(); }
		$this->say( 'Finished.' );
	}

	/* ---------- theme files ---------- */
	function write_theme() {
		$n = 0;
		foreach ( self::files() as $rel => $b64 ) {
			$path = $this->theme_dir . '/' . $rel;
			wp_mkdir_p( dirname( $path ) );
			if ( false !== file_put_contents( $path, base64_decode( $b64 ) ) ) { $n++; } else { $this->say( "ERROR writing $rel" ); }
		}
		$this->say( "Theme files written: $n" );
		wp_clean_themes_cache();
	}

	function load_depts() {
		$data = include $this->theme_dir . '/inc/departments.php';
		foreach ( $data as $group => $items ) {
			foreach ( $items as $d ) { $this->depts[ $d[0] ] = array( 'name' => $d[1], 'url' => $d[2], 'group' => $group, 'desc' => $d[4] ); }
		}
	}

	function register_types() {
		if ( ! post_type_exists( 'doctor' ) ) {
			register_post_type( 'doctor', array( 'public' => true, 'show_in_rest' => true, 'label' => 'Doctors', 'rewrite' => array( 'slug' => 'doctor', 'with_front' => false ), 'supports' => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ) ) );
		}
		if ( ! taxonomy_exists( 'doctor_department' ) ) {
			register_taxonomy( 'doctor_department', 'doctor', array( 'public' => false, 'show_ui' => true, 'show_in_rest' => true, 'hierarchical' => true, 'label' => 'Departments' ) );
		}
	}

	function page_by_url( $url ) {
		$path = trim( $url, '/' );
		return $path ? get_page_by_path( $path, OBJECT, 'page' ) : null;
	}

	/* ---------- navigation ---------- */
	function nl( $label, $url ) {
		return '<!-- wp:navigation-link ' . wp_json_encode( array( 'label' => $label, 'url' => $url, 'kind' => 'custom', 'isTopLevelLink' => true ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . " /-->\n";
	}
	function sub( $label, $url, $inner ) {
		return '<!-- wp:navigation-submenu ' . wp_json_encode( array( 'label' => $label, 'url' => $url, 'kind' => 'custom' ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . " -->\n" . $inner . "<!-- /wp:navigation-submenu -->\n";
	}
	function build_navigation() {
		$about = '';
		foreach ( array( 'About Us' => '/about-us/', 'Why Nizamiye' => '/why-nizamiye-hospital/', 'From the Medical Director' => '/from-the-medical-director/', 'Mission & Vision' => '/mission-vision/', 'Quality Policy' => '/our-quality-policy/', 'Community Health' => '/community-health/', 'Partners' => '/partners/', 'Press' => '/about-us-2/' ) as $l => $u ) {
			if ( $this->page_by_url( $u ) ) { $about .= $this->nl( $l, $u ); }
		}
		$depts  = $this->nl( 'All Departments', '/all-departments/' );
		$groups = array();
		foreach ( $this->depts as $slug => $d ) { $groups[ $d['group'] ][] = $d; }
		foreach ( $groups as $g => $items ) {
			$inner = '';
			foreach ( $items as $d ) { if ( $this->page_by_url( $d['url'] ) ) { $inner .= $this->nl( $d['name'], $d['url'] ); } }
			if ( $inner ) { $depts .= $this->sub( $g, '/all-departments/', $inner ); }
		}
		$pat = '';
		foreach ( array( 'Check-up Packages' => '/checkup/', 'Telemedicine' => '/telemedicine/', 'International Patients' => '/nizamiye-international/', 'Rooms & Suites' => '/rooms-and-suits/', 'Accommodation' => '/accommodation/', 'Visiting Hours' => '/visiting-hours/', 'Patient Rights' => '/patients-right/', 'Patient Liaisons' => '/patient-liaisons-hostess/', 'Vaccination' => '/vaccination/', 'FAQ' => '/faq/', 'Feedback' => '/feedback/' ) as $l => $u ) {
			if ( $this->page_by_url( $u ) ) { $pat .= $this->nl( $l, $u ); }
		}
		$content = $this->sub( 'About', '/about-us/', $about )
			. $this->sub( 'Departments', '/all-departments/', $depts )
			. $this->nl( 'Doctors', '/doctors/' )
			. $this->sub( 'Patients & Visitors', '/checkup/', $pat )
			. $this->nl( 'Contact', '/contact/' );
		$existing = get_posts( array( 'post_type' => 'wp_navigation', 'name' => 'nzm-primary', 'post_status' => 'any', 'numberposts' => 1 ) );
		$arr      = array( 'post_type' => 'wp_navigation', 'post_title' => 'Main menu', 'post_name' => 'nzm-primary', 'post_status' => 'publish', 'post_content' => wp_slash( $content ) );
		if ( $existing ) { $arr['ID'] = $existing[0]->ID; $id = wp_update_post( $arr ); } else { $id = wp_insert_post( $arr ); }
		$this->say( 'Main menu saved (Appearance → Editor → Navigation, ID ' . $id . ')' );
		return (int) $id;
	}
	function patch_header( $nav ) {
		$f = $this->theme_dir . '/parts/header.html';
		file_put_contents( $f, str_replace( '{{NAV_ID}}', (string) $nav, file_get_contents( $f ) ) );
	}

	function cf7_shortcode() {
		if ( ! post_type_exists( 'wpcf7_contact_form' ) ) { return ''; }
		$f = get_posts( array( 'post_type' => 'wpcf7_contact_form', 'numberposts' => 1, 'orderby' => 'ID', 'order' => 'ASC' ) );
		if ( ! $f ) { return ''; }
		$hash = get_post_meta( $f[0]->ID, '_hash', true );
		$id   = $hash ? substr( $hash, 0, 7 ) : $f[0]->ID;
		return '[contact-form-7 id="' . $id . '" title="' . esc_attr( $f[0]->post_title ) . '"]';
	}

	/* ---------- content conversion ---------- */
	function source_for( $p ) {
		$b = get_post_meta( $p->ID, '_nzm_enfold_backup', true );
		if ( '' !== $b ) { return $b; }
		$src   = $p->post_content;
		$clean = get_post_meta( $p->ID, '_aviaLayoutBuilderCleanData', true );
		if ( is_string( $clean ) && false !== strpos( $clean, '[av_' ) && false === strpos( $src, '[av_' ) ) { $src = $clean; }
		add_post_meta( $p->ID, '_nzm_enfold_backup', wp_slash( $src ), true );
		return $src;
	}

	function dept_slug_for( $p ) {
		$path = trim( str_replace( home_url(), '', get_permalink( $p ) ), '/' );
		foreach ( $this->depts as $slug => $d ) {
			if ( trim( $d['url'], '/' ) === $path ) { return $slug; }
		}
		return '';
	}

	function convert_batch( $form, $offset, $limit ) {
		$pages   = get_posts( array( 'post_type' => array( 'page', 'post' ), 'post_status' => array( 'publish', 'draft', 'private', 'pending', 'future' ), 'numberposts' => $limit, 'offset' => $offset, 'orderby' => 'ID', 'order' => 'ASC' ) );
		if ( ! $pages ) { return true; }
		$doctors = get_option( 'nzm_install_doctors', array() );
		$count   = 0; $unknown = array();
		if ( ! defined( 'WP_POST_REVISIONS' ) ) { /* keep revisions: they are the restore point */ }
		$front   = (int) get_option( 'page_on_front' );
		foreach ( $pages as $p ) {
			if ( 0 === strpos( $p->post_title, 'NZMPAY' ) ) { continue; }
			$dslug = 'page' === $p->post_type ? $this->dept_slug_for( $p ) : '';
			$src   = $this->source_for( $p );
			$c     = new NZM_Enfold_Converter();
			$c->is_department  = (bool) $dslug;
			$c->form_shortcode = $form;
			$new = false !== strpos( $src, '[av_' ) ? $c->convert( $src ) : $src;
			if ( $p->ID === $front && preg_match( '/\[trustindex[^\]]*\]/', $src, $tm ) ) { update_option( 'nzm_install_reviews', $tm[0], false ); }
			if ( $new !== $p->post_content ) {
				wp_update_post( array( 'ID' => $p->ID, 'post_content' => wp_slash( $new ) ) );
				$count++;
			}
			update_post_meta( $p->ID, '_aviaLayoutBuilder_active', '' );
			foreach ( $c->unknown as $t => $x ) { $unknown[ $t ][] = $p->post_name; }
			if ( $dslug ) {
				update_post_meta( $p->ID, '_wp_page_template', 'department' );
				$s = $c->slides ? $c->slides[0] : null;
				if ( $s && $s['id'] && ! has_post_thumbnail( $p->ID ) ) { set_post_thumbnail( $p->ID, $s['id'] ); }
				if ( ! has_post_thumbnail( $p->ID ) ) {
					$def = attachment_url_to_postid( home_url( '/wp-content/uploads/2026/04/Main-Slider-3.avif' ) );
					if ( $def ) { set_post_thumbnail( $p->ID, $def ); }
				}
				$tag = '';
				foreach ( $c->slides as $sl ) { if ( $sl['title'] ) { $tag = $sl['title']; break; } if ( $sl['text'] ) { $tag = $sl['text']; break; } }
				update_post_meta( $p->ID, 'nzm_tagline', $tag ?: $this->depts[ $dslug ]['desc'] );
			}
			foreach ( $c->doctors as $d ) { $d['dept'] = $dslug; $d['page'] = $p->post_name; $doctors[] = $d; }
		}
		update_option( 'nzm_install_doctors', $doctors, false );
		$this->say( "Converted $count of " . count( $pages ) . " pages (from #" . ( $offset + 1 ) . ")" );
		if ( $unknown ) {
			$u = array();
			foreach ( $unknown as $t => $ps ) { $u[] = $t . ' (' . implode( ', ', array_slice( array_unique( $ps ), 0, 4 ) ) . ')'; }
			$this->say( 'Enfold elements converted generically: ' . implode( '; ', $u ) );
		}
		return false;
	}

	/* ---------- doctors ---------- */
	static function name_key( $n ) {
		$n = strtolower( remove_accents( wp_strip_all_tags( $n ) ) );
		$n = preg_replace( '/\b(prof|assoc|asst|dr|op|uzm|mr|mrs|ms|consultant)\b\.?/', ' ', $n );
		return trim( preg_replace( '/[^a-z]+/', ' ', $n ) );
	}
	function seed_doctors( $list ) {
		$by = array();
		foreach ( $list as $d ) {
			$k = self::name_key( $d['name'] );
			if ( strlen( $k ) < 3 ) { continue; }
			if ( ! isset( $by[ $k ] ) ) { $by[ $k ] = $d; $by[ $k ]['depts'] = array(); }
			if ( $d['dept'] ) { $by[ $k ]['depts'][ $d['dept'] ] = true; }
			foreach ( array( 'job', 'img', 'bio' ) as $f ) { if ( empty( $by[ $k ][ $f ] ) && ! empty( $d[ $f ] ) ) { $by[ $k ][ $f ] = $d[ $f ]; } }
			if ( empty( $by[ $k ]['img_id'] ) && ! empty( $d['img_id'] ) ) { $by[ $k ]['img_id'] = $d['img_id']; }
		}
		$existing = array();
		foreach ( get_posts( array( 'post_type' => 'doctor', 'numberposts' => -1, 'post_status' => 'any' ) ) as $p ) { $existing[ self::name_key( $p->post_title ) ] = $p; }
		$order = 0; $made = 0; $upd = 0;
		foreach ( $by as $k => $d ) {
			$order++;
			$c   = new NZM_Enfold_Converter();
			$bio = trim( $d['bio'] ) ? $c->html_to_blocks( $d['bio'] ) : '';
			$arr = array( 'post_type' => 'doctor', 'post_title' => $d['name'], 'post_status' => 'publish', 'menu_order' => $order );
			if ( isset( $existing[ $k ] ) ) {
				$id = $existing[ $k ]->ID; $arr['ID'] = $id;
				if ( '' === trim( $existing[ $k ]->post_content ) && $bio ) { $arr['post_content'] = wp_slash( $bio ); }
				wp_update_post( $arr ); $upd++;
			} else {
				$arr['post_content'] = wp_slash( $bio );
				$id = wp_insert_post( $arr ); $made++;
			}
			if ( ! $id || is_wp_error( $id ) ) { continue; }
			if ( ! get_post_meta( $id, 'nzm_job', true ) && $d['job'] ) { update_post_meta( $id, 'nzm_job', $d['job'] ); }
			$img_id = ! empty( $d['img_id'] ) ? (int) $d['img_id'] : ( $d['img'] ? attachment_url_to_postid( preg_replace( '/-\d+x\d+(\.[a-z0-9]+)$/i', '$1', $d['img'] ) ) : 0 );
			if ( $img_id && ! has_post_thumbnail( $id ) ) { set_post_thumbnail( $id, $img_id ); }
			if ( $d['img'] ) { update_post_meta( $id, 'nzm_photo', $d['img'] ); }
			$terms = array();
			foreach ( array_keys( $d['depts'] ) as $slug ) {
				$t = term_exists( $slug, 'doctor_department' );
				if ( ! $t ) { $t = wp_insert_term( $this->depts[ $slug ]['name'], 'doctor_department', array( 'slug' => $slug ) ); }
				if ( ! is_wp_error( $t ) ) { $terms[] = (int) $t['term_id']; }
			}
			if ( $terms ) { wp_set_object_terms( $id, $terms, 'doctor_department', true ); }
		}
		$this->say( "Doctors: $made created, $upd updated (Doctors menu in the dashboard)" );
	}

	/* ---------- doctor profiles from the team's form ---------- */
	function term_for( $slug ) {
		$extra = json_decode( base64_decode( '__DOCEXTRA__' ), true );
		$t = term_exists( $slug, 'doctor_department' );
		if ( $t ) { return (int) $t['term_id']; }
		$name = isset( $this->depts[ $slug ] ) ? $this->depts[ $slug ]['name'] : ( isset( $extra[ $slug ] ) ? $extra[ $slug ] : ucwords( str_replace( '-', ' ', $slug ) ) );
		$t = wp_insert_term( $name, 'doctor_department', array( 'slug' => $slug ) );
		return is_wp_error( $t ) ? 0 : (int) $t['term_id'];
	}
	static function profile_content( $d ) {
		$B = 'NZM_Enfold_Converter';
		$e = function ( $t ) { return esc_html( $t ); };
		$facts = '';
		if ( ! empty( $d['years'] ) ) { $facts .= '<div><b>' . $e( preg_replace( '/^([0-9.]+\+?)/', '$1 years', $d['years'], 1 ) ) . '</b><span>Experience</span></div>'; }
		if ( ! empty( $d['proc'] ) ) { $facts .= '<div><b>' . $e( $d['proc'] ) . '</b><span>Procedures performed</span></div>'; }
		$out = $facts ? $B::html_block( '<div class="nzm-docfacts">' . $facts . '</div>' ) : '';
		$about = trim( ( ! empty( $d['about'] ) ? $d['about'] : '' ) . ' ' . ( ! empty( $d['extra'] ) ? $d['extra'] : '' ) );
		if ( $about ) { $out .= $B::heading( 'About', 2 ) . $B::para( $e( $about ) ); }
		if ( ! empty( $d['expertise'] ) ) {
			$items = '';
			foreach ( $d['expertise'] as $x ) { $items .= $B::block( 'list-item', null, '<li>' . $e( $x ) . '</li>' ); }
			$out .= $B::heading( 'Areas of expertise', 2 ) . $B::block( 'list', array( 'className' => 'nzm-checks' ), "<ul class=\"wp-block-list nzm-checks\">\n" . $items . '</ul>' );
		}
		if ( ! empty( $d['quals'] ) ) {
			$items = '';
			foreach ( $d['quals'] as $x ) { $items .= $B::block( 'list-item', null, '<li>' . $e( $x ) . '</li>' ); }
			$out .= $B::heading( 'Qualifications', 2 ) . $B::block( 'list', null, "<ul class=\"wp-block-list\">\n" . $items . '</ul>' );
		}
		if ( ! empty( $d['exp'] ) ) {
			$items = '';
			foreach ( $d['exp'] as $x ) { $items .= $B::block( 'list-item', null, '<li>' . $e( $x ) . '</li>' ); }
			$out .= $B::heading( 'Experience', 2 ) . $B::block( 'list', null, "<ul class=\"wp-block-list\">\n" . $items . '</ul>' );
		}
		if ( ! empty( $d['member'] ) ) {
			$items = '';
			foreach ( $d['member'] as $x ) { $items .= $B::block( 'list-item', null, '<li>' . $e( $x ) . '</li>' ); }
			$out .= $B::heading( 'Memberships', 2 ) . $B::block( 'list', null, "<ul class=\"wp-block-list\">\n" . $items . '</ul>' );
		}
		if ( ! empty( $d['langs'] ) ) { $out .= $B::para( '<strong>Languages:</strong> ' . $e( $d['langs'] ), 'nzm-muted' ); }
		if ( ! empty( $d['statement'] ) ) {
			$out .= $B::heading( 'In their own words', 2 ) . $B::block( 'quote', array( 'className' => 'nzm-docquote' ), '<blockquote class="wp-block-quote nzm-docquote">' . "\n" . $B::para( $e( $d['statement'] ) ) . '</blockquote>' );
		}
		return $out;
	}
	function apply_doctor_profiles() {
		$data = json_decode( base64_decode( '__DOCDATA__' ), true );
		$made = 0; $upd = 0;
		foreach ( $data['D'] as $d ) {
			$arr = array( 'post_type' => 'doctor', 'post_status' => 'publish', 'post_title' => $d['name'], 'post_content' => wp_slash( self::profile_content( $d ) ) );
			$id  = 0;
			if ( $d['id'] && get_post( $d['id'] ) ) { $id = (int) $d['id']; }
			foreach ( array_merge( array( $d['name'] ), isset( $d['lookup'] ) ? $d['lookup'] : array() ) as $nm ) {
				if ( $id ) { break; }
				$ex = get_posts( array( 'post_type' => 'doctor', 'title' => $nm, 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ) );
				if ( $ex ) { $id = (int) $ex[0]; }
			}
			if ( $id ) { $arr['ID'] = $id; wp_update_post( $arr ); $upd++; } else { $arr['menu_order'] = 100 + $made; $id = wp_insert_post( $arr ); $made++; }
			if ( ! $id || is_wp_error( $id ) ) { continue; }
			update_post_meta( $id, 'nzm_job', $d['job'] );
			$terms = array_filter( array_map( array( $this, 'term_for' ), $d['dept'] ) );
			if ( $terms ) { wp_set_object_terms( $id, $terms, 'doctor_department', false ); }
			if ( function_exists( 'nzm_refresh_doctor_summary' ) ) { nzm_refresh_doctor_summary( $id ); }
		}
		foreach ( $data['TRASH'] as $tid ) { if ( get_post( $tid ) && 'trash' !== get_post_status( $tid ) ) { wp_trash_post( $tid ); } }
		foreach ( $data['FIX'] as $fid => $f ) {
			if ( ! get_post( $fid ) ) { continue; }
			if ( ! empty( $f['name'] ) ) { wp_update_post( array( 'ID' => (int) $fid, 'post_title' => $f['name'] ) ); }
			if ( ! empty( $f['job'] ) ) { update_post_meta( (int) $fid, 'nzm_job', $f['job'] ); }
			if ( ! empty( $f['dept'] ) ) { wp_set_object_terms( (int) $fid, array_filter( array_map( array( $this, 'term_for' ), $f['dept'] ) ), 'doctor_department', false ); }
			if ( function_exists( 'nzm_refresh_doctor_summary' ) ) { nzm_refresh_doctor_summary( (int) $fid ); }
		}
		$this->say( "Doctor profiles: $upd updated, $made added, " . count( $data['TRASH'] ) . ' duplicates moved to Trash' );
	}

	/* ---------- special pages ---------- */
	function set_page( $url, $content, $template = '', $title = '' ) {
		$p = is_numeric( $url ) ? get_post( (int) $url ) : $this->page_by_url( $url );
		if ( ! $p ) { $this->say( "Page not found: $url" ); return 0; }
		$this->source_for( $p );
		$arr = array( 'ID' => $p->ID, 'post_content' => wp_slash( $content ) );
		if ( $title ) { $arr['post_title'] = $title; }
		wp_update_post( $arr );
		if ( $template ) { update_post_meta( $p->ID, '_wp_page_template', $template ); }
		return $p->ID;
	}

	function special_pages( $form ) {
		$B = 'NZM_Enfold_Converter';
		// Home
		$front = (int) get_option( 'page_on_front' );
		if ( $front ) {
			$reviews = '';
			$reviews = get_option( 'nzm_install_reviews', '' );
			if ( ! $reviews && preg_match( '/\[trustindex[^\]]*\]/', get_post_meta( $front, '_nzm_enfold_backup', true ), $m ) ) { $reviews = $m[0]; }
			$this->set_page( $front, nzm_home_markup( $reviews ), '' );
			$this->say( 'Home page rebuilt (page ID ' . $front . ')' . ( $reviews ? ' with Google reviews' : '' ) );
		}
		// All departments
		$this->set_page( '/all-departments/',
			$B::para( 'Nizamiye Hospital brings more than twenty medical specialties together under one roof, supported by modern diagnostics, operating theatres and 24/7 emergency care. Choose a department to learn more and meet its specialists.', 'nzm-lead' )
			. $B::block( 'shortcode', null, '[nzm_departments grouped="1"]' ), '' );
		$ad = $this->page_by_url( '/all-departments/' );
		if ( $ad ) { update_post_meta( $ad->ID, 'nzm_tagline', 'Specialist care for every stage of life.' ); }
		// Doctors
		$intro = $B::para( 'Search our specialists by name or filter by department. To book an appointment with any of our doctors, message us on <a href="https://api.whatsapp.com/send?phone=2348056339444">WhatsApp</a> or call <a href="tel:+2348056339444">+234 805 633 9444</a>.', 'nzm-lead' );
		$d = $this->set_page( '/doctors/', $intro, 'doctors', 'Our Doctors' );
		if ( $d ) { update_post_meta( $d, 'nzm_tagline', 'Experienced consultants and specialists across every department.' ); }
		$m = $this->set_page( '/5132-2/', $intro, 'doctors' );
		// Contact
		$c = $this->set_page( '/contact/', nzm_contact_markup( $form ), '' );
		if ( $c ) { update_post_meta( $c, 'nzm_tagline', 'We are here for you 24 hours a day, 7 days a week.' ); }
		$s = $this->page_by_url( '/stay-healthy/' );
		if ( $s ) { update_post_meta( $s->ID, 'nzm_tagline', 'Health tips, news and advice from our specialists.' ); }
		foreach ( array( '/about-us/' => 'Caring for Abuja and beyond with compassion and expertise.', '/why-nizamiye-hospital/' => 'What makes care at Nizamiye different.', '/checkup/' => 'Preventive health check-ups for every age and need.', '/telemedicine/' => 'See a specialist from wherever you are.', '/nizamiye-international/' => 'Support for patients travelling to Nizamiye Hospital.', '/faq/' => 'Answers to the questions patients ask most.' ) as $u => $t ) {
			$p = $this->page_by_url( $u );
			if ( $p && ! get_post_meta( $p->ID, 'nzm_tagline', true ) ) { update_post_meta( $p->ID, 'nzm_tagline', $t ); }
		}
	}
}
endif;

/* ---------------- home + contact markup ---------------- */
if ( ! function_exists( 'nzm_home_markup' ) ) :
function nzm_icon( $name ) {
	$i = array(
		'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
		'doctor'   => '<circle cx="12" cy="7" r="4"/><path d="M5.5 21a6.5 6.5 0 0 1 13 0"/><path d="M12 13v4M10 15h4"/>',
		'phone'    => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>',
		'clipboard'=> '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M9 14l2 2 4-4"/>',
		'heart'    => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>',
		'cpu'      => '<rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M9 1v3M15 1v3M9 20v3M15 20v3M20 9h3M20 14h3M1 9h3M1 14h3"/>',
		'users'    => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
		'globe'    => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
		'video'    => '<rect x="2" y="6" width="14" height="12" rx="2"/><path d="M22 8l-6 4 6 4z"/>',
		'bed'      => '<path d="M2 4v16M2 8h18a2 2 0 0 1 2 2v10M2 17h20M6 8v9"/>',
		'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/>',
		'check'    => '<path d="M5 12l5 5L20 7"/>',
		'pin'      => '<path d="M12 21s-7-5.6-7-11a7 7 0 0 1 14 0c0 5.4-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
		'mail'     => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
		'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'chat'     => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
		'syringe'  => '<path d="M18 2l4 4M17 7l3-3M19 9L8.7 19.3a1 1 0 0 1-1.4 0l-2.6-2.6a1 1 0 0 1 0-1.4L15 5M9 11l4 4M5 19l-3 3M14 4l6 6"/>',
	);
	return '<svg viewBox="0 0 24 24" aria-hidden="true">' . ( isset( $i[ $name ] ) ? $i[ $name ] : '' ) . '</svg>';
}

function nzm_home_markup( $reviews = '' ) {
	$wa  = 'https://api.whatsapp.com/send?phone=2348056339444';
	$up  = '/wp-content/uploads/';
	$hero = $up . '2026/04/nizamiye.avif';
	$ic   = 'nzm_icon';
	$maps  = 'https://www.google.com/maps/search/?api=1&amp;query=Nizamiye%20Hospital%20Life%20Camp%20Abuja';
	$quick = '<div class="nzm-quick__grid">'
		. '<a class="nzm-quick__item nzm-quick__item--em" href="tel:+2348056339444"><span class="nzm-quick__icon">' . $ic( 'phone' ) . '</span><span><strong>Emergency 24/7</strong><small>+234 805 633 9444</small></span></a>'
		. '<a class="nzm-quick__item" href="' . $maps . '"><span class="nzm-quick__icon">' . $ic( 'pin' ) . '</span><span><strong>Get directions</strong><small>Sector S, Life Camp, Abuja</small></span></a>'
		. '<a class="nzm-quick__item" href="/telemedicine/"><span class="nzm-quick__icon">' . $ic( 'video' ) . '</span><span><strong>Online consultation</strong><small>See a specialist by video</small></span></a>'
		. '<a class="nzm-quick__item" href="/nizamiye-international/"><span class="nzm-quick__icon">' . $ic( 'globe' ) . '</span><span><strong>International patients</strong><small>Travel and treatment support</small></span></a>'
		. '</div>';

	$card = function ( $icon, $title, $text, $link = '' ) use ( $ic ) {
		$h = '<div class="nzm-card"><span class="nzm-ico">' . $ic( $icon ) . '</span><h3>' . $title . '</h3><p>' . $text . '</p>' . ( $link ? '<p style="margin-top:1rem"><a href="' . $link[1] . '" style="font-weight:600;text-decoration:none">' . $link[0] . ' →</a></p>' : '' ) . '</div>';
		return $h;
	};

	ob_start(); ?>
<!-- wp:cover {"url":"<?php echo $hero; ?>","dimRatio":100,"customGradient":"linear-gradient(95deg,rgba(17,31,69,0.94) 0%,rgba(17,31,69,0.82) 42%,rgba(17,31,69,0.25) 100%)","minHeight":660,"contentPosition":"center left","isDark":true,"align":"full","className":"nzm-hero","style":{"spacing":{"padding":{"top":"6rem","bottom":"8rem"}}},"layout":{"type":"default"}} -->
<div class="wp-block-cover alignfull is-dark has-custom-content-position is-position-center-left nzm-hero" style="padding-top:6rem;padding-bottom:8rem;min-height:660px"><img class="wp-block-cover__image-background" alt="Surgeons at work in a Nizamiye Hospital operating theatre" src="<?php echo $hero; ?>" style="object-position:70% 50%" data-object-fit="cover" data-object-position="70% 50%"/><span aria-hidden="true" class="wp-block-cover__background has-background-dim-100 has-background-dim wp-block-cover__gradient-background has-background-gradient" style="background:linear-gradient(95deg,rgba(17,31,69,0.94) 0%,rgba(17,31,69,0.82) 42%,rgba(17,31,69,0.25) 100%)"></span><div class="wp-block-cover__inner-container"><!-- wp:paragraph {"className":"nzm-eyebrow"} -->
<p class="nzm-eyebrow">Nizamiye Hospital · Abuja</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">World-class care, close to home.</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"nzm-lead"} -->
<p class="nzm-lead">Experienced specialists, modern technology and a team that treats you like family – across more than twenty medical specialties, with emergency care around the clock.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"2rem"},"blockGap":"0.75rem"}}} -->
<div class="wp-block-buttons" style="margin-top:2rem"><!-- wp:button {"className":"is-style-nzm-light"} -->
<div class="wp-block-button is-style-nzm-light"><a class="wp-block-button__link wp-element-button" href="<?php echo $wa; ?>">Book an Appointment</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-nzm-ghost-light"} -->
<div class="wp-block-button is-style-nzm-ghost-light"><a class="wp-block-button__link wp-element-button" href="/doctors/">Find a Doctor</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->

<!-- wp:html -->
<div class="nzm-hero__badges"><span><?php echo $ic( 'check' ); ?>24/7 emergency care</span><span><?php echo $ic( 'check' ); ?>20+ specialties</span><span><?php echo $ic( 'check' ); ?>International patient support</span></div>
<!-- /wp:html --></div></div>
<!-- /wp:cover -->

<!-- wp:group {"align":"full","className":"nzm-quick","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull nzm-quick"><!-- wp:html -->
<?php echo $quick; ?>

<!-- /wp:html --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"nzm-section","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull nzm-section"><!-- wp:columns {"verticalAlignment":"center","style":{"spacing":{"blockGap":{"left":"clamp(2rem,6vw,5rem)"}}}} -->
<div class="wp-block-columns are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"46%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:46%"><!-- wp:image {"sizeSlug":"large","className":"nzm-img-rounded nzm-img-tall"} -->
<figure class="wp-block-image size-large nzm-img-rounded nzm-img-tall"><img src="<?php echo $up; ?>2026/06/Community-Health.avif" alt="The Nizamiye Hospital care team"/></figure>
<!-- /wp:image --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center"} -->
<div class="wp-block-column is-vertically-aligned-center"><!-- wp:paragraph {"className":"nzm-eyebrow"} -->
<p class="nzm-eyebrow">About Nizamiye Hospital</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Compassionate care, backed by modern medicine</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"nzm-lead"} -->
<p class="nzm-lead">Nizamiye Hospital is a multi-specialty hospital in Life Camp, Abuja. Our consultants, nurses and support teams work side by side to give every patient accurate diagnosis, effective treatment and genuine care.</p>
<!-- /wp:paragraph -->

<!-- wp:list {"className":"nzm-checks"} -->
<ul class="wp-block-list nzm-checks"><!-- wp:list-item -->
<li>Experienced consultants across surgery, internal medicine, women’s and children’s health</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>On-site laboratory, radiology, cath lab, pharmacy and modern operating theatres</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>Telemedicine and dedicated support for international patients</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"1.75rem"}}}} -->
<div class="wp-block-buttons" style="margin-top:1.75rem"><!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="/about-us/">More about us</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:html -->
<div class="nzm-stats" style="margin-top:clamp(2.5rem,6vw,4.5rem)"><div class="nzm-stat"><b>24/7</b><span>Emergency care and pharmacy</span></div><div class="nzm-stat"><b>20+</b><span>Medical specialties under one roof</span></div><div class="nzm-stat"><b>6</b><span>Hospitals and clinics in our group</span></div><div class="nzm-stat"><b>3</b><span>Countries: Nigeria, Uganda and Kenya</span></div></div>
<!-- /wp:html --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"nzm-section","style":{"color":{"background":"#F6F9FE"}},"layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull nzm-section has-background" style="background-color:#F6F9FE"><!-- wp:group {"className":"nzm-head","layout":{"type":"default"}} -->
<div class="wp-block-group nzm-head"><!-- wp:paragraph {"className":"nzm-eyebrow"} -->
<p class="nzm-eyebrow">Departments</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Specialist care for every stage of life</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"nzm-lead"} -->
<p class="nzm-lead">From heart surgery to newborn care, our departments work together so you get complete care in one place.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:shortcode -->
[nzm_departments limit="12"]
<!-- /wp:shortcode -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"},"style":{"spacing":{"margin":{"top":"2.5rem"}}}} -->
<div class="wp-block-buttons" style="margin-top:2.5rem"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/all-departments/">View all departments</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"nzm-band nzm-section","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull nzm-band nzm-section"><!-- wp:columns {"verticalAlignment":"center","style":{"spacing":{"blockGap":{"left":"clamp(2rem,6vw,5rem)"}}}} -->
<div class="wp-block-columns are-vertically-aligned-center"><!-- wp:column {"verticalAlignment":"center","width":"40%"} -->
<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:40%"><!-- wp:paragraph {"className":"nzm-eyebrow"} -->
<p class="nzm-eyebrow">Why Nizamiye</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">The care you deserve, the way it should be</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>We combine international standards with a warm, personal approach – so you always know what is happening and why.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"1.75rem"}}}} -->
<div class="wp-block-buttons" style="margin-top:1.75rem"><!-- wp:button {"className":"is-style-nzm-light"} -->
<div class="wp-block-button is-style-nzm-light"><a class="wp-block-button__link wp-element-button" href="/why-nizamiye-hospital/">Why choose us</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:column -->

<!-- wp:column {"verticalAlignment":"center"} -->
<div class="wp-block-column is-vertically-aligned-center"><!-- wp:html -->
<div class="nzm-why" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:1rem"><?php
	echo str_replace( 'nzm-ico"', 'nzm-ico nzm-ico--dark"', $card( 'users', 'Experienced specialists', 'Consultants and specialists with years of experience across a wide range of fields.' ) );
	echo str_replace( 'nzm-ico"', 'nzm-ico nzm-ico--dark"', $card( 'cpu', 'Modern technology', 'Advanced imaging, laboratory and cath lab equipment for fast, accurate diagnosis.' ) );
	echo str_replace( 'nzm-ico"', 'nzm-ico nzm-ico--dark"', $card( 'heart', 'Patient-centred care', 'Clear explanations, respect and comfort at every step of your treatment.' ) );
	echo str_replace( 'nzm-ico"', 'nzm-ico nzm-ico--dark"', $card( 'shield', 'Quality and safety', 'Clinical protocols and a quality policy that put patient safety first.' ) );
?></div>
<!-- /wp:html --></div>
<!-- /wp:column --></div>
<!-- /wp:columns --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"nzm-section","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull nzm-section"><!-- wp:group {"className":"nzm-head","layout":{"type":"default"}} -->
<div class="wp-block-group nzm-head"><!-- wp:paragraph {"className":"nzm-eyebrow"} -->
<p class="nzm-eyebrow">Our doctors</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Meet some of our specialists</h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:shortcode -->
[nzm_doctors limit="8"]
<!-- /wp:shortcode -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"},"style":{"spacing":{"margin":{"top":"2.5rem"}}}} -->
<div class="wp-block-buttons" style="margin-top:2.5rem"><!-- wp:button {"className":"is-style-outline"} -->
<div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="/doctors/">See all doctors</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"nzm-section","style":{"color":{"background":"#F6F9FE"}},"layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull nzm-section has-background" style="background-color:#F6F9FE"><!-- wp:group {"className":"nzm-head","layout":{"type":"default"}} -->
<div class="wp-block-group nzm-head"><!-- wp:paragraph {"className":"nzm-eyebrow"} -->
<p class="nzm-eyebrow">Patient services</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Everything you need for your visit</h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:html -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:1.25rem"><?php
	echo $card( 'clipboard', 'Check-up packages', 'Preventive screening packages that find problems early, when they are easiest to treat.', array( 'View packages', '/checkup/' ) );
	echo $card( 'bed', 'Rooms & suites', 'Comfortable private rooms and suites for a calm, restful stay.', array( 'See rooms', '/rooms-and-suits/' ) );
	echo $card( 'syringe', 'Vaccination', 'Vaccines for babies, children, adults and travellers.', array( 'Vaccination', '/vaccination/' ) );
	echo $card( 'clock', 'Visiting hours', 'Plan your visit to family and friends staying with us.', array( 'Visiting hours', '/visiting-hours/' ) );
?></div>
<!-- /wp:html --></div>
<!-- /wp:group -->
<?php if ( $reviews ) : ?>

<!-- wp:group {"align":"full","className":"nzm-section","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull nzm-section"><!-- wp:group {"className":"nzm-head nzm-head--center","layout":{"type":"default"}} -->
<div class="wp-block-group nzm-head nzm-head--center"><!-- wp:paragraph {"className":"nzm-eyebrow"} -->
<p class="nzm-eyebrow">Patient reviews</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">What our patients say</h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:shortcode -->
<?php echo $reviews; ?>

<!-- /wp:shortcode --></div>
<!-- /wp:group -->
<?php endif; ?>

<!-- wp:group {"align":"full","className":"nzm-section","layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull nzm-section"><!-- wp:group {"className":"nzm-head","layout":{"type":"default"}} -->
<div class="wp-block-group nzm-head"><!-- wp:paragraph {"className":"nzm-eyebrow"} -->
<p class="nzm-eyebrow">Nizamiye Group of Hospitals</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">Our hospitals and clinics</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"nzm-lead"} -->
<p class="nzm-lead">Six hospitals and clinics in Nigeria, Uganda and Kenya, sharing one standard of care.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:html -->
<div class="nzm-facs"><a class="nzm-fac" href="/about-us/"><span class="nzm-fac__media"><img src="<?php echo $up; ?>2026/12/nizamiye-hospital-abuja-1600.webp" alt="Nizamiye Hospital building in Abuja" loading="lazy"><em>Nigeria</em></span><div><strong>Nizamiye Hospital</strong><small>Main hospital · Sector S, Life Camp, Abuja · +234 805 633 9444</small></div></a><a class="nzm-fac" href="https://asokoro.nizamiye.ng/"><span class="nzm-fac__media"><img src="<?php echo $up; ?>2026/12/nizamiye-exclusive-clinics-asokoro-1600.webp" alt="Nizamiye Exclusive Clinics building in Asokoro" loading="lazy"><em>Nigeria</em></span><div><strong>Nizamiye Exclusive Clinics</strong><small>129 Yakubu Gowon Crescent, Asokoro, Abuja · +234 813 147 5461</small></div></a><a class="nzm-fac" href="https://beauty.nizamiye.ng/"><span class="nzm-fac__media"><img src="<?php echo $up; ?>2025/10/main_beauty-1000x430-1.avif" alt="Nizamiye Beauty Clinic" loading="lazy"><em>Nigeria</em></span><div><strong>Nizamiye Beauty Clinic</strong><small>Aesthetic and dermatology care, Asokoro, Abuja · +234 912 333 3376</small></div></a><a class="nzm-fac" href="https://andersonshospital.com/"><span class="nzm-fac__media"><img src="<?php echo $up; ?>2026/12/andersons-hospital-port-harcourt-1600.webp" alt="Anderson’s Hospital building in Port Harcourt" loading="lazy"><em>Nigeria</em></span><div><strong>Anderson’s Hospital</strong><small>3-5 Amaji Street, New GRA, Port Harcourt · +234 813 182 1516</small></div></a><a class="nzm-fac" href="https://nih.co.ug/"><span class="nzm-fac__media"><img src="<?php echo $up; ?>2026/12/nile-international-hospital-1600.webp" alt="Nile International Hospital building in Jinja" loading="lazy"><em>Uganda</em></span><div><strong>Nile International Hospital</strong><small>Jinja, Eastern Uganda</small></div></a><div class="nzm-fac"><span class="nzm-fac__media"><img src="<?php echo $up; ?>2026/12/afya-international-hospital-1600.webp" alt="AFYA International Hospital building in Malindi" loading="lazy"><em>Kenya</em></span><div><strong>AFYA International Hospital</strong><small>Malindi, Kenya</small></div></div></div>
<!-- /wp:html --></div>
<!-- /wp:group -->

<!-- wp:group {"align":"full","className":"nzm-section","style":{"spacing":{"padding":{"top":"0"}}},"layout":{"type":"constrained","contentSize":"1200px"}} -->
<div class="wp-block-group alignfull nzm-section" style="padding-top:0"><!-- wp:group {"className":"nzm-head","layout":{"type":"default"}} -->
<div class="wp-block-group nzm-head"><!-- wp:paragraph {"className":"nzm-eyebrow"} -->
<p class="nzm-eyebrow">Stay healthy</p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading">News and health tips</h2>
<!-- /wp:heading --></div>
<!-- /wp:group -->

<!-- wp:query {"queryId":7,"query":{"perPage":3,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","inherit":false},"className":"nzm-posts"} -->
<div class="wp-block-query nzm-posts"><!-- wp:post-template {"layout":{"type":"grid","columnCount":3,"minimumColumnWidth":"260px"}} -->
<!-- wp:post-featured-image {"isLink":true} /-->

<!-- wp:group {"className":"nzm-post-body","layout":{"type":"default"}} -->
<div class="wp-block-group nzm-post-body"><!-- wp:post-date /-->

<!-- wp:post-title {"level":3,"isLink":true} /-->

<!-- wp:post-excerpt {"moreText":"Read more →","excerptLength":22} /--></div>
<!-- /wp:group -->
<!-- /wp:post-template --></div>
<!-- /wp:query -->

<!-- wp:group {"className":"nzm-cta","style":{"spacing":{"margin":{"top":"var:preset|spacing|60"}}},"layout":{"type":"constrained","contentSize":"760px","justifyContent":"left"}} -->
<div class="wp-block-group nzm-cta" style="margin-top:var(--wp--preset--spacing--60)"><!-- wp:heading -->
<h2 class="wp-block-heading">Need to see a specialist?</h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>Our patient team will help you choose the right doctor and book a time that suits you.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"style":{"spacing":{"margin":{"top":"1.75rem"},"blockGap":"0.75rem"}}} -->
<div class="wp-block-buttons" style="margin-top:1.75rem"><!-- wp:button {"className":"is-style-nzm-light"} -->
<div class="wp-block-button is-style-nzm-light"><a class="wp-block-button__link wp-element-button" href="<?php echo $wa; ?>">Book on WhatsApp</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"is-style-nzm-ghost-light"} -->
<div class="wp-block-button is-style-nzm-ghost-light"><a class="wp-block-button__link wp-element-button" href="tel:+2348056339444">Call +234 805 633 9444</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
<?php
	return ob_get_clean();
}

function nzm_contact_markup( $form ) {
	$ic = 'nzm_icon';
	$li = function ( $icon, $title, $body ) use ( $ic ) { return '<li><span class="nzm-ico">' . $ic( $icon ) . '</span><span><strong>' . $title . '</strong>' . $body . '</span></li>'; };
	$list = '<ul class="nzm-contact-list">'
		. $li( 'pin', 'Address', '<span>Sector S, Cadastral Zone, Life Camp, Abuja, Nigeria</span>' )
		. $li( 'phone', 'Phone &amp; emergency (24/7)', '<a href="tel:+2348056339444">+234 805 633 9444</a>' )
		. $li( 'chat', 'WhatsApp', '<a href="https://api.whatsapp.com/send?phone=2348056339444">Chat with our patient team</a>' )
		. $li( 'mail', 'Email', '<a href="mailto:info@nizamiye.ng">info@nizamiye.ng</a>' )
		. $li( 'clock', 'Opening hours', '<span>Emergency, pharmacy and admissions: 24 hours, 7 days a week</span>' )
		. '</ul>';
	ob_start(); ?>
<!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"left":"clamp(2rem,5vw,4rem)","top":"2rem"}}}} -->
<div class="wp-block-columns alignwide"><!-- wp:column {"width":"42%"} -->
<div class="wp-block-column" style="flex-basis:42%"><!-- wp:heading -->
<h2 class="wp-block-heading">Get in touch</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"nzm-muted"} -->
<p class="nzm-muted">Call, message or visit us – our team will be glad to help with appointments, questions and directions.</p>
<!-- /wp:paragraph -->

<!-- wp:html -->
<?php echo $list; ?>

<!-- /wp:html --></div>
<!-- /wp:column -->

<!-- wp:column -->
<div class="wp-block-column"><!-- wp:group {"className":"nzm-card nzm-card--sky","layout":{"type":"default"}} -->
<div class="wp-block-group nzm-card nzm-card--sky"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">Send us a message</h3>
<!-- /wp:heading -->
<?php if ( $form ) : ?>

<!-- wp:shortcode -->
<?php echo $form; ?>

<!-- /wp:shortcode -->
<?php else : ?>

<!-- wp:paragraph -->
<p>Email us at <a href="mailto:info@nizamiye.ng">info@nizamiye.ng</a> and we will reply as soon as possible.</p>
<!-- /wp:paragraph -->
<?php endif; ?></div>
<!-- /wp:group --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->

<!-- wp:html -->
<div class="nzm-map alignwide" style="margin-top:3rem"><iframe loading="lazy" title="Map to Nizamiye Hospital" src="https://maps.google.com/maps?q=Nizamiye%20Hospital%2C%20Life%20Camp%2C%20Abuja&amp;z=15&amp;output=embed" allowfullscreen></iframe></div>
<!-- /wp:html -->

<!-- wp:heading {"style":{"spacing":{"margin":{"top":"3.5rem"}}}} -->
<h2 class="wp-block-heading" style="margin-top:3.5rem">Our other locations</h2>
<!-- /wp:heading -->

<!-- wp:html -->
<div class="alignwide" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:1rem"><div class="nzm-card"><h3>Nizamiye Exclusive Clinics</h3><p>129 Yakubu Gowon Crescent, Asokoro, Abuja<br><a href="tel:+2348131475461">+234 813 147 5461</a></p></div><div class="nzm-card"><h3>Nizamiye Beauty Clinic</h3><p>Abuja<br><a href="tel:+2349123333376">+234 912 333 3376</a></p></div><div class="nzm-card"><h3>Anderson’s Hospital</h3><p>3-5 Amaji Street, New GRA, Port Harcourt<br><a href="tel:+2348131821516">+234 813 182 1516</a></p></div></div>
<!-- /wp:html -->
<?php
	return ob_get_clean();
}
endif;

/* ---------------- trigger ---------------- */
register_shutdown_function( function () {
	$e = error_get_last();
	if ( $e && in_array( $e['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR ), true ) && function_exists( 'update_option' ) ) {
		$st = get_option( 'nzm_install_state', array() );
		$st['log'][] = 'FATAL: ' . $e['message'] . ' line ' . $e['line'];
		update_option( 'nzm_install_state', $st, false );
	}
} );
$nzm_go = function () {
	if ( ! is_admin() || wp_doing_ajax() || ! current_user_can( 'manage_options' ) ) { return; }
	$i = new NZM_Installer();
	try { $i->run(); } catch ( \Throwable $e ) { $i->say( 'ERROR: ' . $e->getMessage() . ' line ' . $e->getLine() ); }
};
if ( did_action( 'wp_loaded' ) ) { $nzm_go(); } else { add_action( 'wp_loaded', $nzm_go, 99 ); }
add_action( 'admin_notices', function () {
	$st = get_option( 'nzm_install_state', array() );
	if ( ! $st ) { return; }
	$log = isset( $st['log'] ) ? array_slice( $st['log'], -14 ) : array();
	echo '<div class="notice notice-info"><p id="nzm-report">NZMREPORT loaded=' . NZM_INSTALL_VERSION . ' state=' . esc_html( $st['version'] . ' step=' . $st['step'] . ' | ' . implode( ' | ', $log ) ) . '</p></div>';
} );
}
