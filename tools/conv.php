<?php
/* Enfold (Avia Layout Builder) shortcodes -> Gutenberg blocks. */
if ( ! class_exists( 'NZM_Enfold_Converter' ) ) :
class NZM_Enfold_Converter {

	public $doctors = array();   // collected av_team_member entries
	public $slides = array();    // collected slides (first slideshow)
	public $unknown = array();   // tags with no mapping
	public $is_department = false;
	public $form_shortcode = '';
	private $src = '';

	static $widths = array(
		'one_full' => 100, 'one_half' => 50, 'one_third' => 33.33, 'two_third' => 66.66,
		'one_fourth' => 25, 'three_fourth' => 75, 'one_fifth' => 20, 'two_fifth' => 40,
		'three_fifth' => 60, 'four_fifth' => 80,
	);

	/* ---------------- parsing ---------------- */
	static function parse_atts( $text ) {
		$atts    = array();
		$pattern = '/([\w-]+)\s*=\s*"([^"]*)"(?:\s|$)|([\w-]+)\s*=\s*\'([^\']*)\'(?:\s|$)|([\w-]+)\s*=\s*([^\s\'"]+)(?:\s|$)|"([^"]*)"(?:\s|$)|\'([^\']*)\'(?:\s|$)|(\S+)(?:\s|$)/';
		$text    = preg_replace( "/[\x{00a0}\x{200b}]+/u", ' ', $text );
		if ( preg_match_all( $pattern, $text, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $x ) {
				if ( ! empty( $x[1] ) ) { $atts[ strtolower( $x[1] ) ] = stripcslashes( $x[2] ); }
				elseif ( ! empty( $x[3] ) ) { $atts[ strtolower( $x[3] ) ] = stripcslashes( $x[4] ); }
				elseif ( ! empty( $x[5] ) ) { $atts[ strtolower( $x[5] ) ] = stripcslashes( $x[6] ); }
				elseif ( isset( $x[9] ) && strlen( $x[9] ) ) { $atts[] = $x[9]; }
			}
		}
		return $atts;
	}

	function parse( $src ) {
		$this->src = $src;
		$root      = array( 'tag' => '#root', 'atts' => array(), 'children' => array(), 'inner' => $src );
		$stack     = array( &$root );
		$re        = '/\[(\/?)(av(?:ia)?_[a-z0-9_]+)((?:[^\[\]"\']|"[^"]*"|\'[^\']*\')*)\]/i';
		preg_match_all( $re, $src, $mm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE );
		$pos = 0;
		foreach ( $mm as $m ) {
			$full = $m[0][0]; $at = $m[0][1]; $closing = '/' === $m[1][0]; $tag = strtolower( $m[2][0] );
			$top  = &$stack[ count( $stack ) - 1 ];
			if ( $at > $pos ) { $top['children'][] = array( 'text' => substr( $src, $pos, $at - $pos ) ); }
			$pos = $at + strlen( $full );
			unset( $top );
			if ( ! $closing ) {
				$node = array( 'tag' => $tag, 'atts' => self::parse_atts( $m[3][0] ), 'children' => array(), 'start' => $pos, 'inner' => '' );
				$top  = &$stack[ count( $stack ) - 1 ];
				$top['children'][] = $node;
				$idx = count( $top['children'] ) - 1;
				$stack[] = &$top['children'][ $idx ];
				unset( $top );
				if ( substr( rtrim( $m[3][0] ), -1 ) === '/' ) { $this->close_top( $stack, $at ); }
			} else {
				$found = false;
				for ( $i = count( $stack ) - 1; $i > 0; $i-- ) { if ( $stack[ $i ]['tag'] === $tag ) { $found = true; break; } }
				if ( ! $found ) { continue; }
				while ( count( $stack ) > 1 ) {
					$t = $stack[ count( $stack ) - 1 ]['tag'];
					if ( $t === $tag ) {
						$n = &$stack[ count( $stack ) - 1 ];
						$n['inner'] = substr( $src, $n['start'], $at - $n['start'] );
						$n['closed'] = true;
						unset( $n );
						array_pop( $stack );
						break;
					}
					$this->flatten_top( $stack );
				}
			}
		}
		$top = &$stack[ count( $stack ) - 1 ];
		if ( $pos < strlen( $src ) ) { $top['children'][] = array( 'text' => substr( $src, $pos ) ); }
		unset( $top );
		while ( count( $stack ) > 1 ) { $this->flatten_top( $stack ); }
		return $root;
	}
	private function close_top( &$stack, $at ) {
		$n = &$stack[ count( $stack ) - 1 ];
		$n['closed'] = true; unset( $n );
		array_pop( $stack );
	}
	/* an opening tag that never gets closed: treat as self-closing, move its children up */
	private function flatten_top( &$stack ) {
		$n        = &$stack[ count( $stack ) - 1 ];
		$children = $n['children'];
		$n['children'] = array();
		$n['inner'] = '';
		unset( $n );
		array_pop( $stack );
		$p = &$stack[ count( $stack ) - 1 ];
		foreach ( $children as $c ) { $p['children'][] = $c; }
		unset( $p );
	}

	/* ---------------- helpers ---------------- */
	static function e( $s ) { return htmlspecialchars( $s, ENT_QUOTES, 'UTF-8' ); }
	static function j( $a ) { return json_encode( $a, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); }
	static function dec( $s ) { return html_entity_decode( (string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8' ); }
	static function block( $name, $attrs, $html ) {
		$a = $attrs ? ' ' . self::j( $attrs ) : '';
		return "<!-- wp:$name$a -->\n$html\n<!-- /wp:$name -->\n\n";
	}
	static function para( $inner, $class = '' ) {
		$inner = trim( $inner );
		if ( '' === $inner ) { return ''; }
		return self::block( 'paragraph', $class ? array( 'className' => $class ) : null, '<p' . ( $class ? ' class="' . $class . '"' : '' ) . '>' . $inner . '</p>' );
	}
	static function heading( $text, $level = 2, $class = '' ) {
		$text  = trim( $text );
		if ( '' === $text ) { return ''; }
		$level = max( 2, min( 6, (int) $level ) );
		$attrs = array();
		if ( 2 !== $level ) { $attrs['level'] = $level; }
		if ( $class ) { $attrs['className'] = $class; }
		return self::block( 'heading', $attrs ?: null, "<h$level class=\"wp-block-heading" . ( $class ? " $class" : '' ) . "\">$text</h$level>" );
	}
	static function html_block( $html ) {
		$html = trim( $html );
		return '' === $html ? '' : self::block( 'html', null, $html );
	}
	static function image( $src, $alt = '', $id = 0, $caption = '', $class = '' ) {
		if ( ! $src ) { return ''; }
		$attrs = array();
		if ( $id ) { $attrs['id'] = (int) $id; }
		$attrs['sizeSlug'] = 'large';
		if ( $class ) { $attrs['className'] = $class; }
		$img = '<img src="' . self::e( $src ) . '" alt="' . self::e( $alt ) . '"' . ( $id ? ' class="wp-image-' . (int) $id . '"' : '' ) . '/>';
		$cap = $caption ? '<figcaption class="wp-element-caption">' . $caption . '</figcaption>' : '';
		return self::block( 'image', $attrs, '<figure class="wp-block-image size-large' . ( $class ? " $class" : '' ) . '">' . $img . $cap . '</figure>' );
	}
	static function group( $inner, $class ) {
		if ( '' === trim( $inner ) ) { return ''; }
		return self::block( 'group', array( 'className' => $class, 'layout' => array( 'type' => 'default' ) ), '<div class="wp-block-group ' . $class . '">' . "\n" . $inner . '</div>' );
	}
	static function details( $summary, $inner ) {
		if ( '' === trim( $inner ) ) { $inner = self::para( '&nbsp;' ); }
		return self::block( 'details', null, '<details class="wp-block-details"><summary>' . $summary . '</summary>' . "\n" . $inner . '</details>' );
	}
	static function button( $label, $url, $class = '' ) {
		$label = trim( $label ) ?: 'Learn more';
		$b     = self::block( 'button', $class ? array( 'className' => $class ) : null, '<div class="wp-block-button' . ( $class ? " $class" : '' ) . '"><a class="wp-block-button__link wp-element-button" href="' . self::e( $url ) . '">' . $label . '</a></div>' );
		return self::block( 'buttons', null, '<div class="wp-block-buttons">' . "\n" . $b . '</div>' );
	}
	static function link_from( $link ) {
		$link = trim( (string) $link );
		if ( '' === $link ) { return ''; }
		if ( preg_match( '/^manually,(.*)$/', $link, $m ) ) { return $m[1]; }
		if ( preg_match( '/^(page|post|portfolio),(\d+)/', $link, $m ) && function_exists( 'get_permalink' ) ) {
			$u = get_permalink( (int) $m[2] );
			if ( $u ) { return function_exists( 'wp_make_link_relative' ) ? wp_make_link_relative( $u ) : $u; }
		}
		if ( preg_match( '#^(https?:|mailto:|tel:|/|\#)#', $link ) ) { return $link; }
		return '';
	}
	static function img_url( $atts, $key_src = 'src', $key_id = 'attachment' ) {
		$id  = isset( $atts[ $key_id ] ) ? (int) $atts[ $key_id ] : 0;
		$src = isset( $atts[ $key_src ] ) ? $atts[ $key_src ] : '';
		if ( $id && function_exists( 'wp_get_attachment_image_url' ) ) {
			$u = wp_get_attachment_image_url( $id, 'large' );
			if ( $u ) { return array( $u, $id ); }
		}
		if ( $src && ! $id && function_exists( 'attachment_url_to_postid' ) ) {
			$id = attachment_url_to_postid( preg_replace( '/-\d+x\d+(\.[a-z0-9]+)$/i', '$1', $src ) );
		}
		return array( $src, $id );
	}
	function inner_text( $node ) { return isset( $node['inner'] ) ? $node['inner'] : ''; }

	/* ---------------- HTML fragment -> blocks ---------------- */
	function html_to_blocks( $html ) {
		$html = trim( preg_replace( '/\[\/?av(?:ia)?_[^\]]*\]/i', '', $html ) );
		if ( '' === $html ) { return ''; }
		$html = function_exists( 'wpautop' ) ? wpautop( $html ) : preg_replace( '/\n\s*\n/', "\n<br><br>\n", $html );
		if ( ! class_exists( 'DOMDocument' ) ) { return self::html_block( $html ); }
		$doc  = new DOMDocument();
		$prev = libxml_use_internal_errors( true );
		$doc->loadHTML( '<?xml encoding="utf-8"?><html><body><div>' . $html . '</div></body></html>' );
		libxml_clear_errors(); libxml_use_internal_errors( $prev );
		$root = $doc->getElementsByTagName( 'body' )->item( 0 )->firstChild;
		// strip inline styles / fonts (Enfold leftovers), keep iframes/images untouched
		$xp = new DOMXPath( $doc );
		foreach ( $xp->query( '//*[@style]', $root ) as $el ) {
			if ( ! in_array( strtolower( $el->nodeName ), array( 'iframe', 'img', 'td', 'th' ), true ) ) { $el->removeAttribute( 'style' ); }
		}
		foreach ( $xp->query( '//span[not(@*)] | //font', $root ) as $el ) {
			while ( $el->firstChild ) { $el->parentNode->insertBefore( $el->firstChild, $el ); }
			$el->parentNode->removeChild( $el );
		}
		return $this->nodes_to_blocks( $doc, $root );
	}

	private function inner_html( $doc, $el ) {
		$h = '';
		foreach ( $el->childNodes as $c ) { $h .= $doc->saveHTML( $c ); }
		return trim( $h );
	}

	private function nodes_to_blocks( $doc, $parent ) {
		$out    = '';
		$inline = '';
		$flush  = function () use ( &$inline, &$out ) {
			$t = trim( preg_replace( '/^(\s|&nbsp;|<br\s*\/?>)+|(\s|&nbsp;|<br\s*\/?>)+$/u', '', $inline ) );
			if ( '' !== $t ) { $out .= self::para( $t ); }
			$inline = '';
		};
		foreach ( $parent->childNodes as $n ) {
			if ( XML_TEXT_NODE === $n->nodeType ) { $inline .= self::e( $n->nodeValue ); continue; }
			if ( XML_ELEMENT_NODE !== $n->nodeType ) { continue; }
			$tag = strtolower( $n->nodeName );
			$inlineTags = array( 'a', 'strong', 'b', 'em', 'i', 'span', 'br', 'u', 'sup', 'sub', 'small', 'mark', 'abbr', 'code' );
			if ( in_array( $tag, $inlineTags, true ) ) { $inline .= $doc->saveHTML( $n ); continue; }
			$flush();
			switch ( $tag ) {
				case 'p':
					$inner = $this->inner_html( $doc, $n );
					$plain = trim( str_replace( "\xc2\xa0", ' ', strip_tags( $inner, '<img><iframe>' ) ) );
					if ( '' === $plain || '&nbsp;' === $plain ) { break; }
					if ( preg_match( '/^\s*(<a[^>]*>)?\s*<img[^>]*>\s*(<\/a>)?\s*$/i', $inner ) ) {
						$img = $n->getElementsByTagName( 'img' )->item( 0 );
						$out .= self::image( $img->getAttribute( 'src' ), $img->getAttribute( 'alt' ) );
						break;
					}
					if ( preg_match( '/^\s*\[[a-z0-9_-]+[^\]]*\](.*\[\/[a-z0-9_-]+\])?\s*$/is', trim( strip_tags( $inner ) ) ) && strip_tags( $inner ) === $inner ) {
						$out .= self::block( 'shortcode', null, trim( $inner ) );
						break;
					}
					if ( preg_match( '/<iframe/i', $inner ) ) { $out .= self::html_block( '<div class="nzm-video">' . $inner . '</div>' ); break; }
					$out .= self::para( $inner );
					break;
				case 'h1': case 'h2': case 'h3': case 'h4': case 'h5': case 'h6':
					$lvl = (int) substr( $tag, 1 );
					$out .= self::heading( strip_tags( $this->inner_html( $doc, $n ), '<a><strong><em><br>' ), max( 2, $lvl ) );
					break;
				case 'ul': case 'ol':
					$items = '';
					foreach ( $n->childNodes as $li ) {
						if ( XML_ELEMENT_NODE === $li->nodeType && 'li' === strtolower( $li->nodeName ) ) {
							$items .= self::block( 'list-item', null, '<li>' . $this->inner_html( $doc, $li ) . '</li>' );
						}
					}
					if ( $items ) {
						$attrs = 'ol' === $tag ? array( 'ordered' => true ) : null;
						$out  .= self::block( 'list', $attrs, "<$tag class=\"wp-block-list\">\n" . $items . "</$tag>" );
					}
					break;
				case 'table':
					$out .= self::block( 'table', null, '<figure class="wp-block-table">' . $doc->saveHTML( $n ) . '</figure>' );
					break;
				case 'img':
					$out .= self::image( $n->getAttribute( 'src' ), $n->getAttribute( 'alt' ) );
					break;
				case 'blockquote':
					$out .= self::block( 'quote', null, '<blockquote class="wp-block-quote">' . "\n" . $this->nodes_to_blocks( $doc, $n ) . '</blockquote>' );
					break;
				case 'hr':
					$out .= self::block( 'separator', null, '<hr class="wp-block-separator has-alpha-channel-opacity"/>' );
					break;
				case 'div': case 'section': case 'article':
					if ( $n->getElementsByTagName( 'iframe' )->length || $n->getElementsByTagName( 'script' )->length || $n->getElementsByTagName( 'form' )->length ) {
						$out .= self::html_block( $doc->saveHTML( $n ) );
					} else {
						$out .= $this->nodes_to_blocks( $doc, $n );
					}
					break;
				case 'iframe':
					$out .= self::html_block( '<div class="nzm-video">' . $doc->saveHTML( $n ) . '</div>' );
					break;
				case 'script': case 'style':
					break;
				default:
					$out .= self::html_block( $doc->saveHTML( $n ) );
			}
		}
		$flush();
		return $out;
	}

	/* ---------------- tree -> blocks ---------------- */
	function convert( $src ) {
		$tree = $this->parse( $src );
		$out  = $this->render_children( $tree['children'] );
		$out  = preg_replace( '/\[\/?av(?:ia)?_[^\]]*\]/i', '', $out );
		if ( $this->is_department ) { $out = preg_replace( '#<!-- wp:heading(?: \{[^}]*\})? -->\s*<h\d[^>]*>\s*(meet\s+(the|our)\s+(team|doctors?|specialists?)|our\s+(team|doctors|specialists))\s*</h\d>\s*<!-- /wp:heading -->\s*#i', '', $out ); }
		return preg_replace( "/\n{3,}/", "\n\n", trim( $out ) ) . "\n";
	}

	function col_width( $tag ) {
		$k = preg_replace( '/^av_(cell_)?/', '', $tag );
		return isset( self::$widths[ $k ] ) ? self::$widths[ $k ] : null;
	}

	function render_children( $children ) {
		$out = ''; $row = array(); $sum = 0;
		$flush = function () use ( &$row, &$sum, &$out ) {
			if ( ! $row ) { return; }
			$row = array_values( array_filter( $row, function ( $c ) {
				$t = preg_replace( '#<!-- wp:(heading|separator|spacer)[^>]*-->.*?<!-- /wp:\1 -->#s', '', $c['html'] );
				$t = preg_replace( '#<!-- wp:(separator|spacer)[^>]*/-->#', '', $t );
				return '' !== trim( $t );
			} ) );
			if ( ! $row ) { $sum = 0; return; }
			$filled = $row;
			if ( count( $row ) === 1 || count( $filled ) <= 1 ) {
				foreach ( $row as $c ) { $out .= $c['html']; }
			} else {
				$cols = '';
				foreach ( $row as $c ) {
					$w = rtrim( rtrim( number_format( $c['w'], 2, '.', '' ), '0' ), '.' ) . '%';
					$cols .= self::block( 'column', array( 'width' => $w ), '<div class="wp-block-column" style="flex-basis:' . $w . '">' . "\n" . $c['html'] . '</div>' );
				}
				$out .= self::block( 'columns', null, '<div class="wp-block-columns">' . "\n" . $cols . '</div>' );
			}
			$row = array(); $sum = 0;
		};
		foreach ( $children as $c ) {
			if ( isset( $c['text'] ) ) {
				if ( '' !== trim( strip_tags( $c['text'], '<img><iframe>' ) ) ) { $flush(); $out .= $this->html_to_blocks( $c['text'] ); }
				continue;
			}
			$w = $this->col_width( $c['tag'] );
			if ( null !== $w ) {
				$first = isset( $c['atts']['first'] ) || in_array( 'first', $c['atts'], true );
				if ( $row && ( $first || $sum + $w > 100.5 ) ) { $flush(); }
				$row[] = array( 'w' => $w, 'html' => $this->render_children( $c['children'] ) );
				$sum  += $w;
				if ( $sum >= 99.5 ) { $flush(); }
				continue;
			}
			$flush();
			$out .= $this->render_node( $c );
		}
		$flush();
		return $out;
	}

	function render_node( $n ) {
		$a   = $n['atts'];
		$tag = $n['tag'];
		$get = function ( $k, $d = '' ) use ( $a ) { return isset( $a[ $k ] ) ? $a[ $k ] : $d; };
		switch ( $tag ) {
			case 'av_textblock':
				return $this->html_to_blocks( $this->inner_text( $n ) );

			case 'av_heading':
				$h   = self::dec( $get( 'heading' ) );
				$lvl = (int) substr( $get( 'tag', 'h3' ), 1 ) ?: 3;
				$sub = trim( $this->inner_text( $n ) );
				$o   = self::heading( self::e( wp_strip( $h ) ), max( 2, $lvl ) );
				if ( $sub ) { $o .= self::para( strip_tags( $sub, '<a><strong><em><br>' ), 'nzm-muted' ); }
				return $o;

			case 'av_image':
				list( $u, $id ) = self::img_url( $a );
				$link = self::link_from( $get( 'link' ) );
				$cap  = trim( strip_tags( $this->inner_text( $n ) ) );
				$o    = self::image( $u, self::dec( $get( 'title', $get( 'alt' ) ) ), $id, $cap ? self::e( $cap ) : '', 'nzm-img-rounded' );
				return $o;

			case 'av_slideshow': case 'av_slideshow_full': case 'av_slideshow_accordion': case 'av_fullscreen': case 'av_feature_image_slider': case 'av_slideshow_big':
				$imgs = array();
				foreach ( $n['children'] as $s ) {
					if ( empty( $s['tag'] ) ) { continue; }
					$sa = $s['atts'];
					list( $u, $id ) = self::img_url( $sa, 'src', 'id' );
					if ( ! $u ) { continue; }
					$cap = trim( preg_replace( '/\s+/', ' ', strip_tags( self::dec( ( isset( $sa['title'] ) ? $sa['title'] . ' ' : '' ) ) ) ) );
					$txt = trim( preg_replace( '/\s+/', ' ', strip_tags( self::dec( $s['inner'] ) ) ) );
					$imgs[] = array( 'u' => $u, 'id' => $id, 'title' => $cap, 'text' => $txt );
				}
				if ( ! $this->slides ) { $this->slides = $imgs; if ( $this->is_department ) { return ''; } }
				return $this->gallery( $imgs );

			case 'av_gallery': case 'av_horizontal_gallery': case 'av_masonry_gallery':
				$imgs = array();
				foreach ( array_filter( array_map( 'intval', explode( ',', $get( 'ids' ) ) ) ) as $id ) {
					$u = function_exists( 'wp_get_attachment_image_url' ) ? wp_get_attachment_image_url( $id, 'large' ) : '';
					if ( $u ) { $imgs[] = array( 'u' => $u, 'id' => $id ); }
				}
				return $this->gallery( $imgs );

			case 'av_tab_section': case 'av_tab_container': case 'av_toggle_container': case 'av_tab_sub_section_wrap':
				return $this->render_children( $n['children'] );

			case 'av_tab_sub_section':
				$t     = self::dec( $get( 'tab_title' ) );
				$inner = $this->render_children( $n['children'] );
				return '' === trim( $inner ) ? '' : self::heading( self::e( $t ), 2 ) . $inner;

			case 'av_tab': case 'av_toggle':
				$t     = self::dec( $get( 'title' ) );
				$inner = $n['children'] && $this->has_tags( $n['children'] ) ? $this->render_children( $n['children'] ) : $this->html_to_blocks( $this->inner_text( $n ) );
				return '' === trim( $inner ) ? '' : self::details( self::e( $t ), $inner );

			case 'av_team_member':
				list( $u, $id ) = self::img_url( $a );
				$bio = trim( preg_replace( '/\[av_team_icon[^\]]*\](.*?\[\/av_team_icon\])?/is', '', $this->inner_text( $n ) ) );
				$doc = array(
					'name' => trim( self::dec( $get( 'name' ) ) ), 'job' => trim( self::dec( $get( 'job' ) ) ),
					'img' => $u, 'img_id' => $id, 'bio' => $bio,
				);
				if ( $doc['name'] ) { $this->doctors[] = $doc; }
				if ( $this->is_department ) { return ''; }
				$photo = $u ? '<img src="' . self::e( $u ) . '" alt="' . self::e( $doc['name'] ) . '" loading="lazy">' : '<span class="nzm-doc__placeholder"></span>';
				return self::html_block( '<div class="nzm-doc"><span class="nzm-doc__photo">' . $photo . '</span><span class="nzm-doc__body"><strong>' . self::e( $doc['name'] ) . '</strong>' . ( $doc['job'] ? '<span class="nzm-doc__job">' . self::e( $doc['job'] ) . '</span>' : '' ) . '</span></div>' );

			case 'av_table':
				$rows = '';
				$i    = 0;
				foreach ( $n['children'] as $r ) {
					if ( empty( $r['tag'] ) || 'av_row' !== $r['tag'] ) { continue; }
					$head = ( isset( $r['atts']['row_style'] ) && false !== strpos( $r['atts']['row_style'], 'heading' ) );
					$cells = '';
					foreach ( $r['children'] as $c ) {
						if ( empty( $c['tag'] ) || 'av_cell' !== $c['tag'] ) { continue; }
						$ct = trim( preg_replace( '/\[av_font_icon[^\]]*\](\s*\[\/av_font_icon\])?/i', '<span class="nzm-tick" aria-label="Included">✓</span>', $c['inner'] ) );
						$ct = preg_replace( '/^<p>(.*)<\/p>$/s', '$1', $ct );
						$t  = $head ? 'th' : 'td';
						$cells .= "<$t>$ct</$t>";
					}
					$rows .= ( $head && 0 === $i ? '<thead>' : '' ) . "<tr>$cells</tr>" . ( $head && 0 === $i ? '</thead><tbody>' : '' );
					if ( 0 === $i && ! $head ) { $rows = '<tbody>' . $rows; }
					$i++;
				}
				if ( ! $rows ) { return ''; }
				return self::block( 'table', null, '<figure class="wp-block-table"><table>' . $rows . '</tbody></table></figure>' );

			case 'av_iconlist':
				$items = '';
				foreach ( $n['children'] as $c ) {
					if ( empty( $c['tag'] ) ) { continue; }
					$t   = trim( self::dec( isset( $c['atts']['title'] ) ? $c['atts']['title'] : '' ) );
					$txt = trim( strip_tags( $c['inner'], '<a><strong><em><br>' ) );
					$li  = ( $t ? '<strong>' . self::e( $t ) . '</strong>' : '' ) . ( $t && $txt ? '<br>' : '' ) . $txt;
					if ( $li ) { $items .= self::block( 'list-item', null, '<li>' . $li . '</li>' ); }
				}
				return $items ? self::block( 'list', array( 'className' => 'nzm-checks' ), "<ul class=\"wp-block-list nzm-checks\">\n" . $items . '</ul>' ) : '';

			case 'av_icon_box': case 'av_icongrid_item': case 'av_icon_circles_item': case 'av_content_slide': case 'av_promobox': case 'av_notification': case 'av_catalogue_item': case 'av_timeline_item': case 'av_image_hotspot':
				$t = self::dec( $get( 'title', $get( 'heading', $get( 'custom_title' ) ) ) );
				$inner = $n['children'] && $this->has_tags( $n['children'] ) ? $this->render_children( $n['children'] ) : $this->html_to_blocks( $this->inner_text( $n ) );
				$sub   = self::dec( $get( 'subtitle', $get( 'price' ) ) );
				$o = self::heading( self::e( $t ), 3 ) . ( $sub ? self::para( '<strong>' . self::e( $sub ) . '</strong>' ) : '' ) . $inner;
				if ( 'av_promobox' === $tag && 'yes' === $get( 'button' ) ) {
					$o .= self::button( self::e( self::dec( $get( 'label' ) ) ), self::link_from( $get( 'link' ) ) ?: '#' );
				}
				return self::group( $o, 'nzm-card nzm-card--sky' );

			case 'av_icongrid': case 'av_icon_circles': case 'av_catalogue': case 'av_timeline': case 'av_content_slider': case 'av_layout_row': case 'av_section': case 'av_one_full': case 'av_cell_one_full': case 'av_buttonrow': case 'av_image_hotspots': case 'av_textblock_wrap': case 'av_mailchimp': case 'av_submenu':
				if ( in_array( $tag, array( 'av_icongrid', 'av_icon_circles', 'av_catalogue', 'av_content_slider' ), true ) ) {
					$cards = array();
					foreach ( $n['children'] as $c ) { if ( ! empty( $c['tag'] ) ) { $cards[] = $this->render_node( $c ); } }
					return $this->grid( $cards );
				}
				if ( 'av_submenu' === $tag || 'av_mailchimp' === $tag ) { return ''; }
				return $this->render_children( $n['children'] );

			case 'av_buttonrow_item': case 'av_button': case 'av_button_big':
				$u = self::link_from( $get( 'link' ) ) ?: '#';
				$l = self::dec( $get( 'label', $get( 'title' ) ) );
				return self::button( self::e( $l ), $u );

			case 'av_hr':
				$c = $get( 'class' );
				if ( 'invisible' === $c ) { return self::block( 'spacer', array( 'height' => '24px' ), '<div style="height:24px" aria-hidden="true" class="wp-block-spacer"></div>' ); }
				return self::block( 'separator', null, '<hr class="wp-block-separator has-alpha-channel-opacity"/>' );

			case 'av_codeblock':
				$code = $this->inner_text( $n );
				if ( preg_match( '/\[(contact-form-7|wpforms|trustindex)[^\]]*\]/', $code, $m ) && trim( strip_tags( $code ) ) === trim( $m[0] ) ) {
					return self::block( 'shortcode', null, $m[0] );
				}
				if ( preg_match( '/^\s*<iframe[^>]+(youtube|vimeo)/i', $code ) ) { return self::html_block( '<div class="nzm-video">' . trim( $code ) . '</div>' ); }
				return self::html_block( $code );

			case 'av_video':
				$u = $get( 'src' );
				if ( ! $u ) { return ''; }
				if ( preg_match( '#(youtube\.com|youtu\.be|vimeo\.com)#', $u, $m ) ) {
					$prov = false !== strpos( $m[1], 'vimeo' ) ? 'vimeo' : 'youtube';
					return self::block( 'embed', array( 'url' => $u, 'type' => 'video', 'providerNameSlug' => $prov, 'responsive' => true, 'className' => 'wp-embed-aspect-16-9 wp-has-aspect-ratio' ),
						'<figure class="wp-block-embed is-type-video is-provider-' . $prov . ' wp-block-embed-' . $prov . ' wp-embed-aspect-16-9 wp-has-aspect-ratio"><div class="wp-block-embed__wrapper">' . "\n" . self::e( $u ) . "\n" . '</div></figure>' );
				}
				return self::block( 'video', null, '<figure class="wp-block-video"><video controls src="' . self::e( $u ) . '"></video></figure>' );

			case 'av_google_map':
				$q = '';
				foreach ( $n['children'] as $c ) {
					if ( empty( $c['tag'] ) ) { continue; }
					$ca = $c['atts'];
					if ( ! empty( $ca['lat'] ) && ! empty( $ca['long'] ) ) { $q = $ca['lat'] . ',' . $ca['long']; break; }
					$q = trim( ( isset( $ca['address'] ) ? $ca['address'] : '' ) . ' ' . ( isset( $ca['city'] ) ? $ca['city'] : '' ) . ' ' . ( isset( $ca['country'] ) ? $ca['country'] : '' ) );
					if ( $q ) { break; }
				}
				return self::map( $q ?: 'Nizamiye Hospital Abuja' );

			case 'av_animated_numbers':
				$num = self::dec( $get( 'number' ) );
				$txt = trim( strip_tags( $this->inner_text( $n ) ) ) ?: self::dec( $get( 'title' ) );
				return self::html_block( '<div class="nzm-stat"><b>' . self::e( $num ) . '</b><span>' . self::e( $txt ) . '</span></div>' );

			case 'av_testimonials':
				$o = '';
				foreach ( $n['children'] as $c ) {
					if ( empty( $c['tag'] ) ) { continue; }
					$nm = self::dec( isset( $c['atts']['name'] ) ? $c['atts']['name'] : '' );
					$o .= self::block( 'quote', null, '<blockquote class="wp-block-quote">' . "\n" . $this->html_to_blocks( $c['inner'] ) . ( $nm ? '<cite>' . self::e( $nm ) . '</cite>' : '' ) . '</blockquote>' );
				}
				return $o;

			case 'av_contact':
				return $this->form_shortcode ? self::block( 'shortcode', null, $this->form_shortcode ) : '';

			case 'av_partner': case 'av_logoslider':
				$imgs = array();
				foreach ( $n['children'] as $c ) {
					if ( empty( $c['tag'] ) ) { continue; }
					list( $u, $id ) = self::img_url( $c['atts'], 'src', 'id' );
					if ( $u ) { $imgs[] = array( 'u' => $u, 'id' => $id ); }
				}
				return $this->gallery( $imgs, 4 );

			case 'av_blog': case 'av_postslider': case 'av_magazine': case 'av_masonry_entries': case 'av_portfolio':
				if ( $this->is_department ) { return ''; }
				return self::block( 'latest-posts', array( 'postsToShow' => 9, 'displayPostDate' => true, 'displayFeaturedImage' => true, 'featuredImageSizeSlug' => 'large', 'postLayout' => 'grid', 'columns' => 3, 'displayPostContent' => true, 'excerptLength' => 22 ), '' ) ;

			case 'av_font_icon': case 'av_social_share': case 'av_sidebar': case 'av_comments_list': case 'av_search': case 'av_countdown': case 'av_progress': case 'av_player': case 'av_audio_player': case 'av_post_meta': case 'av_breadcrumbs': case 'av_team_icon': case 'av_layerslider': case 'av_revolutionslider': case 'av_headline_rotator': case 'av_rotator_item':
				return '';

			default:
				if ( 0 === strpos( $tag, 'avia_' ) ) { return ''; }
				$this->unknown[ $tag ] = true;
				if ( $n['children'] && $this->has_tags( $n['children'] ) ) { return $this->render_children( $n['children'] ); }
				$t = self::dec( $get( 'title', $get( 'heading' ) ) );
				return ( $t ? self::heading( self::e( $t ), 3 ) : '' ) . $this->html_to_blocks( $this->inner_text( $n ) );
		}
	}

	function has_tags( $children ) {
		foreach ( $children as $c ) { if ( ! empty( $c['tag'] ) ) { return true; } }
		return false;
	}

	function grid( $cards ) {
		$cards = array_values( array_filter( $cards, function ( $c ) { return '' !== trim( $c ); } ) );
		if ( ! $cards ) { return ''; }
		$per = count( $cards ) % 3 === 0 || count( $cards ) > 4 ? 3 : min( 4, max( 2, count( $cards ) ) );
		$out = '';
		foreach ( array_chunk( $cards, $per ) as $row ) {
			$cols = '';
			foreach ( $row as $c ) { $cols .= self::block( 'column', null, '<div class="wp-block-column">' . "\n" . $c . '</div>' ); }
			$out .= self::block( 'columns', array( 'className' => 'nzm-grid-cards' ), '<div class="wp-block-columns nzm-grid-cards">' . "\n" . $cols . '</div>' );
		}
		return $out;
	}

	function gallery( $imgs, $cols = 3 ) {
		if ( ! $imgs ) { return ''; }
		if ( 1 === count( $imgs ) ) { return self::image( $imgs[0]['u'], '', $imgs[0]['id'], '', 'nzm-img-rounded' ); }
		$inner = '';
		foreach ( $imgs as $i ) { $inner .= self::image( $i['u'], '', $i['id'] ); }
		$cols = min( $cols, count( $imgs ) );
		return self::block( 'gallery', array( 'columns' => $cols, 'linkTo' => 'none', 'sizeSlug' => 'large' ), '<figure class="wp-block-gallery has-nested-images columns-' . $cols . ' is-cropped">' . "\n" . $inner . '</figure>' );
	}

	static function map( $q ) {
		return self::html_block( '<div class="nzm-map"><iframe loading="lazy" title="Map" src="https://maps.google.com/maps?q=' . rawurlencode( $q ) . '&amp;z=15&amp;output=embed" allowfullscreen></iframe></div>' );
	}
}
endif;

if ( ! function_exists( 'wp_strip' ) ) { function wp_strip( $s ) { return trim( strip_tags( $s ) ); } }
