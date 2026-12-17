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


/* NZM installer: writes the theme, converts Enfold pages, seeds doctors, builds menus + home. Runs once per version. */
if ( ! defined( 'NZM_INSTALL_VERSION' ) ) {
define( 'NZM_INSTALL_VERSION', '1.2.2' );

if ( ! class_exists( 'NZM_Installer' ) ) :
class NZM_Installer {
	public $log = array();
	public $theme_dir;
	public $depts = array(); // slug => [name, url, group, desc]

	static function files() { return array(
'assets/icon.svg' => 'PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjEwNi40MTczIDE3My44OTAxIDIyOC42MjI1IDIyOC42MjI1IiByb2xlPSJpbWciPjx0aXRsZT5OaXphbWl5ZSBCZWF1dHk8L3RpdGxlPgo8cGF0aCBmaWxsPSIjMjc0NzlEIiBmaWxsLXJ1bGU9Im5vbnplcm8iIGQ9Ik0gMzAzLjMwNjEgMjc3LjUyOTkgTCAzMDMuMzA2MSAzMzYuMjYzOSBDIDMwMy4zMDYxIDMzNy4yMTA5IDMwMi4xMjUxIDMzNy42NDM5IDMwMS41MTIxIDMzNi45MjA5IEwgMjY1Ljc2ODEgMjk0LjcyMTkgQyAyNjQuODM0MSAyOTMuNjE4OSAyNjQuMzIyMSAyOTIuMjIwOSAyNjQuMzIyMSAyOTAuNzc1OSBMIDI2NC4zMjIxIDI1My4xMTM5IEMgMjY0LjMyMjEgMjQ5Ljc1NjkgMjY3LjA0ODEgMjQ3LjAwOTkgMjcwLjQyNTEgMjQ3LjAwOTkgTCAyNzIuNzg2MSAyNDcuMDA5OSBDIDI4OS42NTMxIDI0Ny4wMDk5IDMwMy4zMDYxIDI2MC42ODI5IDMwMy4zMDYxIDI3Ny41Mjk5IFoiLz4KPHBhdGggZmlsbD0iIzI3NDc5RCIgZmlsbC1ydWxlPSJub256ZXJvIiBkPSJNIDI0My4wNTkwIDI4NS43NzA0IEwgMzAxLjg1OTAgMzU1LjE3NTQgQyAzMDIuNzkzMCAzNTYuMjc3NCAzMDMuMzA2MCAzNTcuNjc2NCAzMDMuMzA2MCAzNTkuMTIxNCBMIDMwMy4zMDYwIDM3My41NDY0IEMgMzAzLjMwNjAgMzc2LjkxODQgMzAwLjU3MzAgMzc5LjY1MDQgMjk3LjIwMjAgMzc5LjY1MDQgTCAyNzUuOTgwMCAzNzkuNjUwNCBDIDI3NC4xOTAwIDM3OS42NTA0IDI3Mi41MjEwIDM3OC44OTg0IDI3MS4zNjIwIDM3Ny41NTU0IEwgMTc3LjE1NTAgMjY4LjU3NzQgTCAxNzcuMTU1MCAzNzMuNTQ2NCBDIDE3Ny4xNTUwIDM3Ni45MTg0IDE3NC40MjMwIDM3OS42NTA0IDE3MS4wNTEwIDM3OS42NTA0IEwgMTQ0LjI1NTAgMzc5LjY1MDQgQyAxNDAuODgzMCAzNzkuNjUwNCAxMzguMTUxMCAzNzYuOTE4NCAxMzguMTUxMCAzNzMuNTQ2NCBMIDEzOC4xNTEwIDIwMi44NTY0IEMgMTM4LjE1MTAgMTk5LjQ4NTQgMTQwLjg4MzAgMTk2Ljc1MjQgMTQ0LjI1NTAgMTk2Ljc1MjQgTCAxNjQuNjQyMCAxOTYuNzUyNCBDIDE2Ni40MzIwIDE5Ni43NTI0IDE2OC4xNDIwIDE5Ny41NDY0IDE2OS4zMDIwIDE5OC45MDk0IEwgMjQzLjA1OTAgMjg1Ljc3MDQgWiIvPgo8cGF0aCBmaWxsPSIjMjc0NzlEIiBmaWxsLXJ1bGU9Im5vbnplcm8iIGQ9Ik0gMzAzLjI5MTYgMjE2LjIyMDkgQyAzMDMuMjkxNiAyMjYuOTcwOSAyOTQuNTc2NiAyMzUuNjg1OSAyODMuODI2NiAyMzUuNjg1OSBDIDI3My4wNzY2IDIzNS42ODU5IDI2NC4zNjE2IDIyNi45NzA5IDI2NC4zNjE2IDIxNi4yMjA5IEMgMjY0LjM2MTYgMjA1LjQ3MDkgMjczLjA3NjYgMTk2Ljc1NTkgMjgzLjgyNjYgMTk2Ljc1NTkgQyAyOTQuNTc2NiAxOTYuNzU1OSAzMDMuMjkxNiAyMDUuNDcwOSAzMDMuMjkxNiAyMTYuMjIwOSBaIi8+Cjwvc3ZnPgo=',
'assets/logo-white.svg' => 'PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjIyOSA2NiA0NTIgMTcxIiByb2xlPSJpbWciIGFyaWEtbGFiZWw9Ik5pemFtaXllIEhvc3BpdGFsIj48ZyBmaWxsPSIjRkZGRkZGIj48cGF0aCBkPSJNIDM2NS4zMjgxMjUgODUuNjI1IEMgMzY1LjMyODEyNSA3Ny4wMDc4MTIgMzU4LjM0NzY1NiA3MC4wMjczNDQgMzQ5LjczNDM3NSA3MC4wMjczNDQgQyAzNDEuMTIxMDk0IDcwLjAyNzM0NCAzMzQuMTM2NzE5IDc3LjAwNzgxMiAzMzQuMTM2NzE5IDg1LjYyNSBDIDMzNC4xMzY3MTkgOTQuMjM4MjgxIDM0MS4xMjEwOTQgMTAxLjIxODc1IDM0OS43MzQzNzUgMTAxLjIxODc1IEMgMzU4LjM0NzY1NiAxMDEuMjE4NzUgMzY1LjMyODEyNSA5NC4yMzgyODEgMzY1LjMyODEyNSA4NS42MjUgTSAzNjUuNjAxNTYyIDg1LjY5OTIxOSBDIDM2NS42MDE1NjIgNzcuMDYyNSAzNTguNjAxNTYyIDcwLjA1ODU5NCAzNDkuOTYwOTM4IDcwLjA1ODU5NCBDIDM0MS4zMjQyMTkgNzAuMDU4NTk0IDMzNC4zMjQyMTkgNzcuMDYyNSAzMzQuMzI0MjE5IDg1LjY5OTIxOSBDIDMzNC4zMjQyMTkgOTQuMzM1OTM4IDM0MS4zMjQyMTkgMTAxLjMzOTg0NCAzNDkuOTYwOTM4IDEwMS4zMzk4NDQgQyAzNTguNjAxNTYyIDEwMS4zMzk4NDQgMzY1LjYwMTU2MiA5NC4zMzU5MzggMzY1LjYwMTU2MiA4NS42OTkyMTkgTSAyNTcuOTQ1MzEyIDcxLjc4OTA2MiBDIDI1Ny4wMTU2MjUgNzAuNjk1MzEyIDI1NS42NDA2MjUgNzAuMDU4NTk0IDI1NC4yMDMxMjUgNzAuMDU4NTk0IEwgMjM3LjgyNDIxOSA3MC4wNTg1OTQgQyAyMzUuMTEzMjgxIDcwLjA1ODU5NCAyMzIuOTE3OTY5IDcyLjI1MzkwNiAyMzIuOTE3OTY5IDc0Ljk2MDkzOCBMIDIzMi45MTc5NjkgMjEyLjEwNTQ2OSBDIDIzMi45MTc5NjkgMjE0LjgxMjUgMjM1LjExMzI4MSAyMTcuMDA3ODEyIDIzNy44MjQyMTkgMjE3LjAwNzgxMiBMIDI1OS4zNTE1NjIgMjE3LjAwNzgxMiBDIDI2Mi4wNjI1IDIxNy4wMDc4MTIgMjY0LjI1NzgxMiAyMTQuODEyNSAyNjQuMjU3ODEyIDIxMi4xMDU0NjkgTCAyNjQuMjU3ODEyIDEyNy43NjU2MjUgTCAzMzkuOTQ5MjE5IDIxNS4zMjQyMTkgQyAzNDAuODc4OTA2IDIxNi40MDIzNDQgMzQyLjIxODc1IDIxNy4wMDc4MTIgMzQzLjY2MDE1NiAyMTcuMDA3ODEyIEwgMzYwLjcxMDkzOCAyMTcuMDA3ODEyIEMgMzYzLjQxNzk2OSAyMTcuMDA3ODEyIDM2NS42MTMyODEgMjE0LjgxMjUgMzY1LjYxMzI4MSAyMTIuMTA1NDY5IEwgMzY1LjYxMzI4MSAyMDAuNTE1NjI1IEMgMzY1LjYxMzI4MSAxOTkuMzUxNTYyIDM2NS4yMDMxMjUgMTk4LjIzMDQ2OSAzNjQuNDQ5MjE5IDE5Ny4zNDM3NSBMIDMxNy4yMDcwMzEgMTQxLjU3ODEyNSBaIE0gMzY1LjYxMzI4MSAxMzQuOTU3MDMxIEwgMzY1LjYxMzI4MSAxODIuMTQ4NDM4IEMgMzY1LjYxMzI4MSAxODIuOTEwMTU2IDM2NC42NjQwNjIgMTgzLjI1NzgxMiAzNjQuMTcxODc1IDE4Mi42NzU3ODEgTCAzMzUuNDUzMTI1IDE0OC43NzM0MzggQyAzMzQuNzAzMTI1IDE0Ny44ODY3MTkgMzM0LjI5Mjk2OSAxNDYuNzYxNzE5IDMzNC4yOTI5NjkgMTQ1LjYwMTU2MiBMIDMzNC4yOTI5NjkgMTE1LjMzOTg0NCBDIDMzNC4yOTI5NjkgMTEyLjY0NDUzMSAzMzYuNDgwNDY5IDExMC40Mzc1IDMzOS4xOTUzMTIgMTEwLjQzNzUgTCAzNDEuMDkzNzUgMTEwLjQzNzUgQyAzNTQuNjQ0NTMxIDExMC40Mzc1IDM2NS42MTMyODEgMTIxLjQyMTg3NSAzNjUuNjEzMjgxIDEzNC45NTcwMzEgIi8+PHBhdGggZD0iTSA0MjkuNjA1NDY5IDEwMS41NTA3ODEgTCA0MjkuNjA1NDY5IDE0OC45MTAxNTYgTCA0MjAuNTU0Njg4IDE0OC45MTAxNTYgTCAzOTcuODQ3NjU2IDEyMi45MzM1OTQgTCAzOTcuODQ3NjU2IDE0OC45MTAxNTYgTCAzODYuMDc4MTI1IDE0OC45MTAxNTYgTCAzODYuMDc4MTI1IDEwMS41NTA3ODEgTCAzOTUuMDYyNSAxMDEuNTUwNzgxIEwgNDE3LjkwNjI1IDEyOC4yMjY1NjIgTCA0MTcuOTA2MjUgMTAxLjU1MDc4MSBaIE0gNDI5LjYwNTQ2OSAxMDEuNTUwNzgxICIvPjxwYXRoIGQ9Ik0gNDQ3LjE2MDE1NiAxNDguOTEwMTU2IEwgNDM1Ljg3ODkwNiAxNDguOTEwMTU2IEwgNDM1Ljg3ODkwNiAxMTUuMTI4OTA2IEwgNDQ3LjE2MDE1NiAxMTUuMTI4OTA2IFogTSA0MzQuODM1OTM4IDEwMy41IEMgNDM0LjgzNTkzOCA5OS44MDg1OTQgNDM3Ljc1NzgxMiA5Ny4wOTM3NSA0NDEuNDQ5MjE5IDk3LjA5Mzc1IEMgNDQ1LjA3NDIxOSA5Ny4wOTM3NSA0NDguMDY2NDA2IDk5LjgwODU5NCA0NDguMDY2NDA2IDEwMy41IEMgNDQ4LjA2NjQwNiAxMDcuMTIxMDk0IDQ0NS4wNzQyMTkgMTA5LjgzNTkzOCA0NDEuNDQ5MjE5IDEwOS44MzU5MzggQyA0MzcuNzU3ODEyIDEwOS44MzU5MzggNDM0LjgzNTkzOCAxMDcuMTIxMDk0IDQzNC44MzU5MzggMTAzLjUgIi8+PHBhdGggZD0iTSA0ODIuNzUgMTIxLjEyMTA5NCBMIDQ2Ny40Mjk2ODggMTM5LjU3ODEyNSBMIDQ4Mi43NSAxMzkuNTc4MTI1IEwgNDgyLjc1IDE0OC45MTAxNTYgTCA0NTEuMjczNDM4IDE0OC45MTAxNTYgTCA0NTEuMjczNDM4IDE0My40MDYyNSBMIDQ2Ny4xNTIzNDQgMTI0LjUzNTE1NiBMIDQ1MS41NTA3ODEgMTI0LjUzNTE1NiBMIDQ1MS41NTA3ODEgMTE1LjEzMjgxMiBMIDQ4Mi43NSAxMTUuMTMyODEyIFogTSA0ODIuNzUgMTIxLjEyMTA5NCAiLz48cGF0aCBkPSJNIDUwOS43MDcwMzEgMTM3LjIxMDkzOCBMIDUwOS43MDcwMzEgMTI2Ljc2MTcxOSBDIDUwNy41NDY4NzUgMTI0LjM5NDUzMSA1MDUuMTc5Njg4IDEyMy43NjU2MjUgNTAyLjc0MjE4OCAxMjMuNzY1NjI1IEMgNDk4LjE0NDUzMSAxMjMuNzY1NjI1IDQ5NC43MzQzNzUgMTI3LjMyMDMxMiA0OTQuNzM0Mzc1IDEzMS45ODQzNzUgQyA0OTQuNzM0Mzc1IDEzNi42NTIzNDQgNDk4LjE0NDUzMSAxNDAuMjAzMTI1IDUwMi43NDIxODggMTQwLjIwMzEyNSBDIDUwNS4xNzk2ODggMTQwLjIwMzEyNSA1MDcuNTQ2ODc1IDEzOS41NzgxMjUgNTA5LjcwNzAzMSAxMzcuMjEwOTM4IE0gNTIwLjk4ODI4MSAxMTUuMTMyODEyIEwgNTIwLjk4ODI4MSAxNDguOTEwMTU2IEwgNTA5LjcwNzAzMSAxNDguOTEwMTU2IEwgNTA5LjcwNzAzMSAxNDcuMDk3NjU2IEMgNTA3LjE5OTIxOSAxNDguNzY5NTMxIDUwNC4yMDcwMzEgMTQ5LjgxNjQwNiA1MDAuNDQ1MzEyIDE0OS44MTY0MDYgQyA0OTEuMzIwMzEyIDE0OS44MTY0MDYgNDgzLjY2MDE1NiAxNDIuMDE1NjI1IDQ4My42NjAxNTYgMTMxLjk4NDM3NSBDIDQ4My42NjAxNTYgMTIxLjg4NjcxOSA0OTEuMzIwMzEyIDExNC4yMjY1NjIgNTAwLjQ0NTMxMiAxMTQuMjI2NTYyIEMgNTA0LjIwNzAzMSAxMTQuMjI2NTYyIDUwNy4xOTkyMTkgMTE1LjE5OTIxOSA1MDkuNzA3MDMxIDExNi44NzEwOTQgTCA1MDkuNzA3MDMxIDExNS4xMzI4MTIgWiBNIDUyMC45ODgyODEgMTE1LjEzMjgxMiAiLz48cGF0aCBkPSJNIDU4MS45MzM1OTQgMTI5LjMzOTg0NCBMIDU4MS45MzM1OTQgMTQ4LjkxMDE1NiBMIDU3MC42NDg0MzggMTQ4LjkxMDE1NiBMIDU3MC42NDg0MzggMTMwLjczNDM3NSBDIDU3MC42NDg0MzggMTI2LjEzNjcxOSA1NjguMjgxMjUgMTI0LjQ2NDg0NCA1NjUuMDc4MTI1IDEyNC40NjQ4NDQgQyA1NjMuMDU4NTk0IDEyNC40NjQ4NDQgNTYxLjI1IDEyNS4wODk4NDQgNTU5LjUwNzgxMiAxMjcuMDQyOTY5IEMgNTU5LjU3NDIxOSAxMjcuNjY3OTY5IDU1OS41NzQyMTkgMTI4LjI5Mjk2OSA1NTkuNTc0MjE5IDEyOC45OTIxODggTCA1NTkuNTc0MjE5IDE0OC45MTAxNTYgTCA1NDguMjkyOTY5IDE0OC45MTAxNTYgTCA1NDguMjkyOTY5IDEzMC4zODI4MTIgQyA1NDguMjkyOTY5IDEyNS43ODkwNjIgNTQ1LjkyNTc4MSAxMjQuNDY0ODQ0IDU0My4wNzAzMTIgMTI0LjQ2NDg0NCBDIDU0MC44NDM3NSAxMjQuNDY0ODQ0IDUzOC44OTA2MjUgMTI1LjMwMDc4MSA1MzcuMjE4NzUgMTI3LjMyMDMxMiBMIDUzNy4yMTg3NSAxNDguOTEwMTU2IEwgNTI1Ljg2NzE4OCAxNDguOTEwMTU2IEwgNTI1Ljg2NzE4OCAxMTUuMTMyODEyIEwgNTM3LjIxODc1IDExNS4xMzI4MTIgTCA1MzcuMjE4NzUgMTE3LjIyMjY1NiBDIDUzOS41ODU5MzggMTE1LjMzOTg0NCA1NDIuMTY0MDYyIDExNC4yMjY1NjIgNTQ1LjkyNTc4MSAxMTQuMjI2NTYyIEMgNTUwLjI0MjE4OCAxMTQuMjI2NTYyIDU1My43OTY4NzUgMTE1LjYxNzE4OCA1NTYuMjM0Mzc1IDExOC40MDYyNSBDIDU1OS41NzQyMTkgMTE1LjU1MDc4MSA1NjMuMDU4NTk0IDExNC4yMjY1NjIgNTY3LjQ0NTMxMiAxMTQuMjI2NTYyIEMgNTc2LjIxODc1IDExNC4yMjY1NjIgNTgxLjkzMzU5NCAxMTkuNTg5ODQ0IDU4MS45MzM1OTQgMTI5LjMzOTg0NCAiLz48cGF0aCBkPSJNIDU5OC43MjI2NTYgMTQ4LjkxMDE1NiBMIDU4Ny40Mzc1IDE0OC45MTAxNTYgTCA1ODcuNDM3NSAxMTUuMTI4OTA2IEwgNTk4LjcyMjY1NiAxMTUuMTI4OTA2IFogTSA1ODYuMzk0NTMxIDEwMy41IEMgNTg2LjM5NDUzMSA5OS44MDg1OTQgNTg5LjMyMDMxMiA5Ny4wOTM3NSA1OTMuMDExNzE5IDk3LjA5Mzc1IEMgNTk2LjYzMjgxMiA5Ny4wOTM3NSA1OTkuNjI4OTA2IDk5LjgwODU5NCA1OTkuNjI4OTA2IDEwMy41IEMgNTk5LjYyODkwNiAxMDcuMTIxMDk0IDU5Ni42MzI4MTIgMTA5LjgzNTkzOCA1OTMuMDExNzE5IDEwOS44MzU5MzggQyA1ODkuMzIwMzEyIDEwOS44MzU5MzggNTg2LjM5NDUzMSAxMDcuMTIxMDk0IDU4Ni4zOTQ1MzEgMTAzLjUgIi8+PHBhdGggZD0iTSA2NDMuMDg1OTM4IDExNS4xMzI4MTIgTCA2MjIuMDU0Njg4IDE2NC45OTYwOTQgTCA2MTAuMjE0ODQ0IDE2NC45OTYwOTQgTCA2MTcuMjUgMTQ4LjIxNDg0NCBMIDYwMC43NDIxODggMTE1LjEzMjgxMiBMIDYxMi43MjI2NTYgMTE1LjEzMjgxMiBMIDYyMi4zMzIwMzEgMTM2LjA5Mzc1IEwgNjMxLjE3OTY4OCAxMTUuMTMyODEyIFogTSA2NDMuMDg1OTM4IDExNS4xMzI4MTIgIi8+PHBhdGggZD0iTSA2NTEuMjM4MjgxIDEyOC4yMjY1NjIgTCA2NjUuMzA4NTk0IDEyOC4yMjY1NjIgQyA2NjQuNjc5Njg4IDEyNC4zMjQyMTkgNjYyLjI0MjE4OCAxMjIuNTgyMDMxIDY1OC40MTQwNjIgMTIyLjU4MjAzMSBDIDY1NC40NDE0MDYgMTIyLjU4MjAzMSA2NTIuMTQ0NTMxIDEyNC44MTI1IDY1MS4yMzgyODEgMTI4LjIyNjU2MiBNIDY3NS41NDI5NjkgMTM0LjcwMzEyNSBMIDY1MS4wOTc2NTYgMTM0LjcwMzEyNSBDIDY1MS44NjcxODggMTM4LjE4MzU5NCA2NTQuMTY0MDYyIDE0MC44OTg0MzggNjU4Ljc1NzgxMiAxNDAuODk4NDM4IEMgNjYxLjI2OTUzMSAxNDAuODk4NDM4IDY2Mi43MzA0NjkgMTQwLjM0Mzc1IDY2My43NzM0MzggMTM5LjA4OTg0NCBMIDY3NS4xOTkyMTkgMTM5LjA4OTg0NCBDIDY3My4xNzU3ODEgMTQ1LjcwNzAzMSA2NjYuOTEwMTU2IDE0OS44MTY0MDYgNjU4Ljk2ODc1IDE0OS44MTY0MDYgQyA2NDcuODk0NTMxIDE0OS44MTY0MDYgNjQwLjUxMTcxOSAxNDIuMjkyOTY5IDY0MC41MTE3MTkgMTMxLjk4NDM3NSBDIDY0MC41MTE3MTkgMTIxLjc1IDY0Ny42ODc1IDExNC4yMjY1NjIgNjU4LjEzMjgxMiAxMTQuMjI2NTYyIEMgNjcwLjA0Mjk2OSAxMTQuMjI2NTYyIDY3Ny4yMTQ4NDQgMTIyLjcyMjY1NiA2NzUuNTQyOTY5IDEzNC43MDMxMjUgIi8+PGcgdHJhbnNmb3JtPSJ0cmFuc2xhdGUoLTg0LjggMCkiPjxwYXRoIGQ9Ik0gNTEzLjY3MTg3NSAxNjkuMzcxMDk0IEwgNTEzLjY3MTg3NSAyMTYuNzI2NTYyIEwgNTAxLjk3MjY1NiAyMTYuNzI2NTYyIEwgNTAxLjk3MjY1NiAxOTguOTY4NzUgTCA0ODIuNjc5Njg4IDE5OC45Njg3NSBMIDQ4Mi42Nzk2ODggMjE2LjcyNjU2MiBMIDQ3MC45MTAxNTYgMjE2LjcyNjU2MiBMIDQ3MC45MTAxNTYgMTY5LjM3MTA5NCBMIDQ4Mi42Nzk2ODggMTY5LjM3MTA5NCBMIDQ4Mi42Nzk2ODggMTg4LjM4MjgxMiBMIDUwMS45NzI2NTYgMTg4LjM4MjgxMiBMIDUwMS45NzI2NTYgMTY5LjM3MTA5NCBaIE0gNTEzLjY3MTg3NSAxNjkuMzcxMDk0ICIvPjxwYXRoIGQ9Ik0gNTQzLjkwMjM0NCAxOTkuODc1IEMgNTQzLjkwMjM0NCAxOTUgNTQwLjYyODkwNiAxOTEuNTE1NjI1IDUzNS45NjQ4NDQgMTkxLjUxNTYyNSBDIDUzMS4yMjY1NjIgMTkxLjUxNTYyNSA1MjcuOTUzMTI1IDE5NSA1MjcuOTUzMTI1IDE5OS44NzUgQyA1MjcuOTUzMTI1IDIwNC44MjAzMTIgNTMxLjIyNjU2MiAyMDguMjMwNDY5IDUzNS45NjQ4NDQgMjA4LjIzMDQ2OSBDIDU0MC42Mjg5MDYgMjA4LjIzMDQ2OSA1NDMuOTAyMzQ0IDIwNC44MjAzMTIgNTQzLjkwMjM0NCAxOTkuODc1IE0gNTU0LjQ4ODI4MSAxOTkuODc1IEMgNTU0LjQ4ODI4MSAyMTAuMzIwMzEyIDU0Ni44MjgxMjUgMjE3LjYzMjgxMiA1MzUuOTY0ODQ0IDIxNy42MzI4MTIgQyA1MjUuMDk3NjU2IDIxNy42MzI4MTIgNTE3LjM2NzE4OCAyMTAuMzIwMzEyIDUxNy4zNjcxODggMTk5Ljg3NSBDIDUxNy4zNjcxODggMTg5LjQ5NjA5NCA1MjUuMDk3NjU2IDE4Mi4wNDY4NzUgNTM1Ljk2NDg0NCAxODIuMDQ2ODc1IEMgNTQ2LjgyODEyNSAxODIuMDQ2ODc1IDU1NC40ODgyODEgMTg5LjQ5NjA5NCA1NTQuNDg4MjgxIDE5OS44NzUgIi8+PHBhdGggZD0iTSA1NzIuMDQyOTY5IDIwOS4zNDc2NTYgQyA1NzUuMDM5MDYyIDIwOS4zNDc2NTYgNTc2LjkxNzk2OSAyMDguNTA3ODEyIDU3Ni45MTc5NjkgMjA3LjA0Njg3NSBDIDU3Ni45MTc5NjkgMjA1Ljg2MzI4MSA1NzUuNTk3NjU2IDIwNS4wMjczNDQgNTczLjM2NzE4OCAyMDQuNjc5Njg4IEwgNTY2LjU0Mjk2OSAyMDMuNDk2MDk0IEMgNTYwLjc2MTcxOSAyMDIuNTE5NTMxIDU1Ni42NTIzNDQgMTk5LjI0NjA5NCA1NTYuNjUyMzQ0IDE5My4zMjgxMjUgQyA1NTYuNjUyMzQ0IDE4Ni4yMjI2NTYgNTYyLjcxMDkzOCAxODIuMDQyOTY5IDU3MS42OTUzMTIgMTgyLjA0Mjk2OSBDIDU3OS43MDMxMjUgMTgyLjA0Mjk2OSA1ODYuOTQ5MjE5IDE4NC43NjE3MTkgNTg3LjQzNzUgMTkzLjY3NTc4MSBMIDU3Ny40NzY1NjIgMTkzLjY3NTc4MSBDIDU3Ny4yNjk1MzEgMTkxLjE2Nzk2OSA1NzQuODI4MTI1IDE5MC4wNTQ2ODggNTcxLjY5NTMxMiAxOTAuMDU0Njg4IEMgNTY4Ljc2OTUzMSAxOTAuMDU0Njg4IDU2Ny40NDkyMTkgMTkxLjA5NzY1NiA1NjcuNDQ5MjE5IDE5Mi4zNTE1NjIgQyA1NjcuNDQ5MjE5IDE5My41MzkwNjIgNTY4LjI4MTI1IDE5NC41ODIwMzEgNTcxIDE5NS4wNzAzMTIgTCA1NzcuMjY5NTMxIDE5Ni4xMTMyODEgQyA1ODMuNTM1MTU2IDE5Ny4yOTY4NzUgNTg3Ljc4NTE1NiAyMDAuMzYzMjgxIDU4Ny43ODUxNTYgMjA2LjM1MTU2MiBDIDU4Ny43ODUxNTYgMjE0LjE1MjM0NCA1ODAuODIwMzEyIDIxNy42MzI4MTIgNTcxLjk3NjU2MiAyMTcuNjMyODEyIEMgNTYzLjI2OTUzMSAyMTcuNjMyODEyIDU1Ni4wOTM3NSAyMTQuMDgyMDMxIDU1NS4zMjgxMjUgMjA1LjA5NzY1NiBMIDU2NS4zNTkzNzUgMjA1LjE2Nzk2OSBDIDU2NS44NDc2NTYgMjA4LjA5Mzc1IDU2OC40OTIxODggMjA5LjM0NzY1NiA1NzIuMDQyOTY5IDIwOS4zNDc2NTYgIi8+PHBhdGggZD0iTSA2MTYuODk4NDM4IDE5OS44MDQ2ODggQyA2MTYuODk4NDM4IDE5NS4xMzY3MTkgNjEzLjU1NDY4OCAxOTEuMzc4OTA2IDYwOC45NjA5MzggMTkxLjM3ODkwNiBDIDYwNi41MjM0MzggMTkxLjM3ODkwNiA2MDQuMDg1OTM4IDE5Mi4xNDQ1MzEgNjAxLjk5NjA5NCAxOTQuNTExNzE5IEwgNjAxLjk5NjA5NCAyMDUuMDk3NjU2IEMgNjA0LjA4NTkzOCAyMDcuNDY0ODQ0IDYwNi41MjM0MzggMjA4LjE2MDE1NiA2MDguOTYwOTM4IDIwOC4xNjAxNTYgQyA2MTMuNTU0Njg4IDIwOC4xNjAxNTYgNjE2Ljg5ODQzOCAyMDQuNDY4NzUgNjE2Ljg5ODQzOCAxOTkuODA0Njg4IE0gNjI3Ljk3MjY1NiAxOTkuODA0Njg4IEMgNjI3Ljk3MjY1NiAyMDkuODMyMDMxIDYyMC4zMTI1IDIxNy40MjU3ODEgNjExLjE4NzUgMjE3LjQyNTc4MSBDIDYwNy40OTYwOTQgMjE3LjQyNTc4MSA2MDQuNTAzOTA2IDIxNi40NDkyMTkgNjAxLjk5NjA5NCAyMTQuOTE3OTY5IEwgNjAxLjk5NjA5NCAyMzIuODg2NzE5IEwgNTkwLjY0NDUzMSAyMzIuODg2NzE5IEwgNTkwLjY0NDUzMSAxODIuOTQ5MjE5IEwgNjAxLjk5NjA5NCAxODIuOTQ5MjE5IEwgNjAxLjk5NjA5NCAxODQuNjkxNDA2IEMgNjA0LjUwMzkwNiAxODMuMTYwMTU2IDYwNy40OTYwOTQgMTgyLjE4MzU5NCA2MTEuMTg3NSAxODIuMTgzNTk0IEMgNjIwLjMxMjUgMTgyLjE4MzU5NCA2MjcuOTcyNjU2IDE4OS43MDcwMzEgNjI3Ljk3MjY1NiAxOTkuODA0Njg4ICIvPjxwYXRoIGQ9Ik0gNjQzLjQzNzUgMjE2LjczMDQ2OSBMIDYzMi4xNTYyNSAyMTYuNzMwNDY5IEwgNjMyLjE1NjI1IDE4Mi45NDkyMTkgTCA2NDMuNDM3NSAxODIuOTQ5MjE5IFogTSA2MzEuMTA5Mzc1IDE3MS4zMjAzMTIgQyA2MzEuMTA5Mzc1IDE2Ny42Mjg5MDYgNjM0LjAzNTE1NiAxNjQuOTE0MDYyIDYzNy43MjY1NjIgMTY0LjkxNDA2MiBDIDY0MS4zNDc2NTYgMTY0LjkxNDA2MiA2NDQuMzQzNzUgMTY3LjYyODkwNiA2NDQuMzQzNzUgMTcxLjMyMDMxMiBDIDY0NC4zNDM3NSAxNzQuOTQxNDA2IDY0MS4zNDc2NTYgMTc3LjY1NjI1IDYzNy43MjY1NjIgMTc3LjY1NjI1IEMgNjM0LjAzNTE1NiAxNzcuNjU2MjUgNjMxLjEwOTM3NSAxNzQuOTQxNDA2IDYzMS4xMDkzNzUgMTcxLjMyMDMxMiAiLz48cGF0aCBkPSJNIDY3Ni4zODI4MTIgMjE1Ljk2MDkzOCBDIDY3Mi44OTg0MzggMjE3LjQyNTc4MSA2NjkuMjc3MzQ0IDIxNy42MzI4MTIgNjY3LjMyODEyNSAyMTcuNjMyODEyIEMgNjU4LjEzMjgxMiAyMTcuNjMyODEyIDY1Mi41NjI1IDIxMS42NDQ1MzEgNjUyLjU2MjUgMjAyLjUxOTUzMSBMIDY1Mi41NjI1IDE5Mi42MzI4MTIgTCA2NDUuOTQ1MzEyIDE5Mi42MzI4MTIgTCA2NDUuOTQ1MzEyIDE4Mi45NDkyMTkgTCA2NTIuNTYyNSAxODIuOTQ5MjE5IEwgNjUyLjU2MjUgMTcxLjQ1NzAzMSBMIDY2My44NDM3NSAxNzEuNDU3MDMxIEwgNjYzLjg0Mzc1IDE4Mi45NDkyMTkgTCA2NzUuMzM1OTM4IDE4Mi45NDkyMTkgTCA2NzUuMzM1OTM4IDE5Mi42MzI4MTIgTCA2NjMuODQzNzUgMTkyLjYzMjgxMiBMIDY2My44NDM3NSAyMDIuMTcxODc1IEMgNjYzLjg0Mzc1IDIwNS42NTIzNDQgNjY1Ljg2MzI4MSAyMDcuMjU3ODEyIDY2OS4xMzY3MTkgMjA3LjI1NzgxMiBDIDY3MS4yOTY4NzUgMjA3LjI1NzgxMiA2NzMuMTA5Mzc1IDIwNi42Mjg5MDYgNjc1LjEyODkwNiAyMDUuODYzMjgxIFogTSA2NzYuMzgyODEyIDIxNS45NjA5MzggIi8+PHBhdGggZD0iTSA3MDIuNTcwMzEyIDIwNS4wMjczNDQgTCA3MDIuNTcwMzEyIDE5NC41ODIwMzEgQyA3MDAuNDEwMTU2IDE5Mi4yMTQ4NDQgNjk4LjA0Mjk2OSAxOTEuNTg1OTM4IDY5NS42MDU0NjkgMTkxLjU4NTkzOCBDIDY5MS4wMDc4MTIgMTkxLjU4NTkzOCA2ODcuNTk3NjU2IDE5NS4xMzY3MTkgNjg3LjU5NzY1NiAxOTkuODA0Njg4IEMgNjg3LjU5NzY1NiAyMDQuNDY4NzUgNjkxLjAwNzgxMiAyMDguMDIzNDM4IDY5NS42MDU0NjkgMjA4LjAyMzQzOCBDIDY5OC4wNDI5NjkgMjA4LjAyMzQzOCA3MDAuNDEwMTU2IDIwNy4zOTQ1MzEgNzAyLjU3MDMxMiAyMDUuMDI3MzQ0IE0gNzEzLjg1MTU2MiAxODIuOTQ5MjE5IEwgNzEzLjg1MTU2MiAyMTYuNzI2NTYyIEwgNzAyLjU3MDMxMiAyMTYuNzI2NTYyIEwgNzAyLjU3MDMxMiAyMTQuOTE3OTY5IEMgNzAwLjA2MjUgMjE2LjU4OTg0NCA2OTcuMDY2NDA2IDIxNy42MzI4MTIgNjkzLjMwNDY4OCAyMTcuNjMyODEyIEMgNjg0LjE4MzU5NCAyMTcuNjMyODEyIDY3Ni41MjM0MzggMjA5LjgzMjAzMSA2NzYuNTIzNDM4IDE5OS44MDQ2ODggQyA2NzYuNTIzNDM4IDE4OS43MDcwMzEgNjg0LjE4MzU5NCAxODIuMDQ2ODc1IDY5My4zMDQ2ODggMTgyLjA0Njg3NSBDIDY5Ny4wNjY0MDYgMTgyLjA0Njg3NSA3MDAuMDYyNSAxODMuMDE5NTMxIDcwMi41NzAzMTIgMTg0LjY5MTQwNiBMIDcwMi41NzAzMTIgMTgyLjk0OTIxOSBaIE0gNzEzLjg1MTU2MiAxODIuOTQ5MjE5ICIvPjxwYXRoIGQ9Ik0gNzMwLjA4MjAzMSAyMTYuNzMwNDY5IEwgNzE4LjczMDQ2OSAyMTYuNzMwNDY5IEwgNzE4LjczMDQ2OSAxNjcuMjgxMjUgTCA3MzAuMDgyMDMxIDE2Ny4yODEyNSBaIE0gNzMwLjA4MjAzMSAyMTYuNzMwNDY5ICIvPjwvZz48L2c+PC9zdmc+',
'assets/logo.svg' => 'PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjIyOSA2NiA0NTIgMTcxIiByb2xlPSJpbWciIGFyaWEtbGFiZWw9Ik5pemFtaXllIEhvc3BpdGFsIj48ZyBmaWxsPSIjMjc0NzlEIj48cGF0aCBkPSJNIDM2NS4zMjgxMjUgODUuNjI1IEMgMzY1LjMyODEyNSA3Ny4wMDc4MTIgMzU4LjM0NzY1NiA3MC4wMjczNDQgMzQ5LjczNDM3NSA3MC4wMjczNDQgQyAzNDEuMTIxMDk0IDcwLjAyNzM0NCAzMzQuMTM2NzE5IDc3LjAwNzgxMiAzMzQuMTM2NzE5IDg1LjYyNSBDIDMzNC4xMzY3MTkgOTQuMjM4MjgxIDM0MS4xMjEwOTQgMTAxLjIxODc1IDM0OS43MzQzNzUgMTAxLjIxODc1IEMgMzU4LjM0NzY1NiAxMDEuMjE4NzUgMzY1LjMyODEyNSA5NC4yMzgyODEgMzY1LjMyODEyNSA4NS42MjUgTSAzNjUuNjAxNTYyIDg1LjY5OTIxOSBDIDM2NS42MDE1NjIgNzcuMDYyNSAzNTguNjAxNTYyIDcwLjA1ODU5NCAzNDkuOTYwOTM4IDcwLjA1ODU5NCBDIDM0MS4zMjQyMTkgNzAuMDU4NTk0IDMzNC4zMjQyMTkgNzcuMDYyNSAzMzQuMzI0MjE5IDg1LjY5OTIxOSBDIDMzNC4zMjQyMTkgOTQuMzM1OTM4IDM0MS4zMjQyMTkgMTAxLjMzOTg0NCAzNDkuOTYwOTM4IDEwMS4zMzk4NDQgQyAzNTguNjAxNTYyIDEwMS4zMzk4NDQgMzY1LjYwMTU2MiA5NC4zMzU5MzggMzY1LjYwMTU2MiA4NS42OTkyMTkgTSAyNTcuOTQ1MzEyIDcxLjc4OTA2MiBDIDI1Ny4wMTU2MjUgNzAuNjk1MzEyIDI1NS42NDA2MjUgNzAuMDU4NTk0IDI1NC4yMDMxMjUgNzAuMDU4NTk0IEwgMjM3LjgyNDIxOSA3MC4wNTg1OTQgQyAyMzUuMTEzMjgxIDcwLjA1ODU5NCAyMzIuOTE3OTY5IDcyLjI1MzkwNiAyMzIuOTE3OTY5IDc0Ljk2MDkzOCBMIDIzMi45MTc5NjkgMjEyLjEwNTQ2OSBDIDIzMi45MTc5NjkgMjE0LjgxMjUgMjM1LjExMzI4MSAyMTcuMDA3ODEyIDIzNy44MjQyMTkgMjE3LjAwNzgxMiBMIDI1OS4zNTE1NjIgMjE3LjAwNzgxMiBDIDI2Mi4wNjI1IDIxNy4wMDc4MTIgMjY0LjI1NzgxMiAyMTQuODEyNSAyNjQuMjU3ODEyIDIxMi4xMDU0NjkgTCAyNjQuMjU3ODEyIDEyNy43NjU2MjUgTCAzMzkuOTQ5MjE5IDIxNS4zMjQyMTkgQyAzNDAuODc4OTA2IDIxNi40MDIzNDQgMzQyLjIxODc1IDIxNy4wMDc4MTIgMzQzLjY2MDE1NiAyMTcuMDA3ODEyIEwgMzYwLjcxMDkzOCAyMTcuMDA3ODEyIEMgMzYzLjQxNzk2OSAyMTcuMDA3ODEyIDM2NS42MTMyODEgMjE0LjgxMjUgMzY1LjYxMzI4MSAyMTIuMTA1NDY5IEwgMzY1LjYxMzI4MSAyMDAuNTE1NjI1IEMgMzY1LjYxMzI4MSAxOTkuMzUxNTYyIDM2NS4yMDMxMjUgMTk4LjIzMDQ2OSAzNjQuNDQ5MjE5IDE5Ny4zNDM3NSBMIDMxNy4yMDcwMzEgMTQxLjU3ODEyNSBaIE0gMzY1LjYxMzI4MSAxMzQuOTU3MDMxIEwgMzY1LjYxMzI4MSAxODIuMTQ4NDM4IEMgMzY1LjYxMzI4MSAxODIuOTEwMTU2IDM2NC42NjQwNjIgMTgzLjI1NzgxMiAzNjQuMTcxODc1IDE4Mi42NzU3ODEgTCAzMzUuNDUzMTI1IDE0OC43NzM0MzggQyAzMzQuNzAzMTI1IDE0Ny44ODY3MTkgMzM0LjI5Mjk2OSAxNDYuNzYxNzE5IDMzNC4yOTI5NjkgMTQ1LjYwMTU2MiBMIDMzNC4yOTI5NjkgMTE1LjMzOTg0NCBDIDMzNC4yOTI5NjkgMTEyLjY0NDUzMSAzMzYuNDgwNDY5IDExMC40Mzc1IDMzOS4xOTUzMTIgMTEwLjQzNzUgTCAzNDEuMDkzNzUgMTEwLjQzNzUgQyAzNTQuNjQ0NTMxIDExMC40Mzc1IDM2NS42MTMyODEgMTIxLjQyMTg3NSAzNjUuNjEzMjgxIDEzNC45NTcwMzEgIi8+PHBhdGggZD0iTSA0MjkuNjA1NDY5IDEwMS41NTA3ODEgTCA0MjkuNjA1NDY5IDE0OC45MTAxNTYgTCA0MjAuNTU0Njg4IDE0OC45MTAxNTYgTCAzOTcuODQ3NjU2IDEyMi45MzM1OTQgTCAzOTcuODQ3NjU2IDE0OC45MTAxNTYgTCAzODYuMDc4MTI1IDE0OC45MTAxNTYgTCAzODYuMDc4MTI1IDEwMS41NTA3ODEgTCAzOTUuMDYyNSAxMDEuNTUwNzgxIEwgNDE3LjkwNjI1IDEyOC4yMjY1NjIgTCA0MTcuOTA2MjUgMTAxLjU1MDc4MSBaIE0gNDI5LjYwNTQ2OSAxMDEuNTUwNzgxICIvPjxwYXRoIGQ9Ik0gNDQ3LjE2MDE1NiAxNDguOTEwMTU2IEwgNDM1Ljg3ODkwNiAxNDguOTEwMTU2IEwgNDM1Ljg3ODkwNiAxMTUuMTI4OTA2IEwgNDQ3LjE2MDE1NiAxMTUuMTI4OTA2IFogTSA0MzQuODM1OTM4IDEwMy41IEMgNDM0LjgzNTkzOCA5OS44MDg1OTQgNDM3Ljc1NzgxMiA5Ny4wOTM3NSA0NDEuNDQ5MjE5IDk3LjA5Mzc1IEMgNDQ1LjA3NDIxOSA5Ny4wOTM3NSA0NDguMDY2NDA2IDk5LjgwODU5NCA0NDguMDY2NDA2IDEwMy41IEMgNDQ4LjA2NjQwNiAxMDcuMTIxMDk0IDQ0NS4wNzQyMTkgMTA5LjgzNTkzOCA0NDEuNDQ5MjE5IDEwOS44MzU5MzggQyA0MzcuNzU3ODEyIDEwOS44MzU5MzggNDM0LjgzNTkzOCAxMDcuMTIxMDk0IDQzNC44MzU5MzggMTAzLjUgIi8+PHBhdGggZD0iTSA0ODIuNzUgMTIxLjEyMTA5NCBMIDQ2Ny40Mjk2ODggMTM5LjU3ODEyNSBMIDQ4Mi43NSAxMzkuNTc4MTI1IEwgNDgyLjc1IDE0OC45MTAxNTYgTCA0NTEuMjczNDM4IDE0OC45MTAxNTYgTCA0NTEuMjczNDM4IDE0My40MDYyNSBMIDQ2Ny4xNTIzNDQgMTI0LjUzNTE1NiBMIDQ1MS41NTA3ODEgMTI0LjUzNTE1NiBMIDQ1MS41NTA3ODEgMTE1LjEzMjgxMiBMIDQ4Mi43NSAxMTUuMTMyODEyIFogTSA0ODIuNzUgMTIxLjEyMTA5NCAiLz48cGF0aCBkPSJNIDUwOS43MDcwMzEgMTM3LjIxMDkzOCBMIDUwOS43MDcwMzEgMTI2Ljc2MTcxOSBDIDUwNy41NDY4NzUgMTI0LjM5NDUzMSA1MDUuMTc5Njg4IDEyMy43NjU2MjUgNTAyLjc0MjE4OCAxMjMuNzY1NjI1IEMgNDk4LjE0NDUzMSAxMjMuNzY1NjI1IDQ5NC43MzQzNzUgMTI3LjMyMDMxMiA0OTQuNzM0Mzc1IDEzMS45ODQzNzUgQyA0OTQuNzM0Mzc1IDEzNi42NTIzNDQgNDk4LjE0NDUzMSAxNDAuMjAzMTI1IDUwMi43NDIxODggMTQwLjIwMzEyNSBDIDUwNS4xNzk2ODggMTQwLjIwMzEyNSA1MDcuNTQ2ODc1IDEzOS41NzgxMjUgNTA5LjcwNzAzMSAxMzcuMjEwOTM4IE0gNTIwLjk4ODI4MSAxMTUuMTMyODEyIEwgNTIwLjk4ODI4MSAxNDguOTEwMTU2IEwgNTA5LjcwNzAzMSAxNDguOTEwMTU2IEwgNTA5LjcwNzAzMSAxNDcuMDk3NjU2IEMgNTA3LjE5OTIxOSAxNDguNzY5NTMxIDUwNC4yMDcwMzEgMTQ5LjgxNjQwNiA1MDAuNDQ1MzEyIDE0OS44MTY0MDYgQyA0OTEuMzIwMzEyIDE0OS44MTY0MDYgNDgzLjY2MDE1NiAxNDIuMDE1NjI1IDQ4My42NjAxNTYgMTMxLjk4NDM3NSBDIDQ4My42NjAxNTYgMTIxLjg4NjcxOSA0OTEuMzIwMzEyIDExNC4yMjY1NjIgNTAwLjQ0NTMxMiAxMTQuMjI2NTYyIEMgNTA0LjIwNzAzMSAxMTQuMjI2NTYyIDUwNy4xOTkyMTkgMTE1LjE5OTIxOSA1MDkuNzA3MDMxIDExNi44NzEwOTQgTCA1MDkuNzA3MDMxIDExNS4xMzI4MTIgWiBNIDUyMC45ODgyODEgMTE1LjEzMjgxMiAiLz48cGF0aCBkPSJNIDU4MS45MzM1OTQgMTI5LjMzOTg0NCBMIDU4MS45MzM1OTQgMTQ4LjkxMDE1NiBMIDU3MC42NDg0MzggMTQ4LjkxMDE1NiBMIDU3MC42NDg0MzggMTMwLjczNDM3NSBDIDU3MC42NDg0MzggMTI2LjEzNjcxOSA1NjguMjgxMjUgMTI0LjQ2NDg0NCA1NjUuMDc4MTI1IDEyNC40NjQ4NDQgQyA1NjMuMDU4NTk0IDEyNC40NjQ4NDQgNTYxLjI1IDEyNS4wODk4NDQgNTU5LjUwNzgxMiAxMjcuMDQyOTY5IEMgNTU5LjU3NDIxOSAxMjcuNjY3OTY5IDU1OS41NzQyMTkgMTI4LjI5Mjk2OSA1NTkuNTc0MjE5IDEyOC45OTIxODggTCA1NTkuNTc0MjE5IDE0OC45MTAxNTYgTCA1NDguMjkyOTY5IDE0OC45MTAxNTYgTCA1NDguMjkyOTY5IDEzMC4zODI4MTIgQyA1NDguMjkyOTY5IDEyNS43ODkwNjIgNTQ1LjkyNTc4MSAxMjQuNDY0ODQ0IDU0My4wNzAzMTIgMTI0LjQ2NDg0NCBDIDU0MC44NDM3NSAxMjQuNDY0ODQ0IDUzOC44OTA2MjUgMTI1LjMwMDc4MSA1MzcuMjE4NzUgMTI3LjMyMDMxMiBMIDUzNy4yMTg3NSAxNDguOTEwMTU2IEwgNTI1Ljg2NzE4OCAxNDguOTEwMTU2IEwgNTI1Ljg2NzE4OCAxMTUuMTMyODEyIEwgNTM3LjIxODc1IDExNS4xMzI4MTIgTCA1MzcuMjE4NzUgMTE3LjIyMjY1NiBDIDUzOS41ODU5MzggMTE1LjMzOTg0NCA1NDIuMTY0MDYyIDExNC4yMjY1NjIgNTQ1LjkyNTc4MSAxMTQuMjI2NTYyIEMgNTUwLjI0MjE4OCAxMTQuMjI2NTYyIDU1My43OTY4NzUgMTE1LjYxNzE4OCA1NTYuMjM0Mzc1IDExOC40MDYyNSBDIDU1OS41NzQyMTkgMTE1LjU1MDc4MSA1NjMuMDU4NTk0IDExNC4yMjY1NjIgNTY3LjQ0NTMxMiAxMTQuMjI2NTYyIEMgNTc2LjIxODc1IDExNC4yMjY1NjIgNTgxLjkzMzU5NCAxMTkuNTg5ODQ0IDU4MS45MzM1OTQgMTI5LjMzOTg0NCAiLz48cGF0aCBkPSJNIDU5OC43MjI2NTYgMTQ4LjkxMDE1NiBMIDU4Ny40Mzc1IDE0OC45MTAxNTYgTCA1ODcuNDM3NSAxMTUuMTI4OTA2IEwgNTk4LjcyMjY1NiAxMTUuMTI4OTA2IFogTSA1ODYuMzk0NTMxIDEwMy41IEMgNTg2LjM5NDUzMSA5OS44MDg1OTQgNTg5LjMyMDMxMiA5Ny4wOTM3NSA1OTMuMDExNzE5IDk3LjA5Mzc1IEMgNTk2LjYzMjgxMiA5Ny4wOTM3NSA1OTkuNjI4OTA2IDk5LjgwODU5NCA1OTkuNjI4OTA2IDEwMy41IEMgNTk5LjYyODkwNiAxMDcuMTIxMDk0IDU5Ni42MzI4MTIgMTA5LjgzNTkzOCA1OTMuMDExNzE5IDEwOS44MzU5MzggQyA1ODkuMzIwMzEyIDEwOS44MzU5MzggNTg2LjM5NDUzMSAxMDcuMTIxMDk0IDU4Ni4zOTQ1MzEgMTAzLjUgIi8+PHBhdGggZD0iTSA2NDMuMDg1OTM4IDExNS4xMzI4MTIgTCA2MjIuMDU0Njg4IDE2NC45OTYwOTQgTCA2MTAuMjE0ODQ0IDE2NC45OTYwOTQgTCA2MTcuMjUgMTQ4LjIxNDg0NCBMIDYwMC43NDIxODggMTE1LjEzMjgxMiBMIDYxMi43MjI2NTYgMTE1LjEzMjgxMiBMIDYyMi4zMzIwMzEgMTM2LjA5Mzc1IEwgNjMxLjE3OTY4OCAxMTUuMTMyODEyIFogTSA2NDMuMDg1OTM4IDExNS4xMzI4MTIgIi8+PHBhdGggZD0iTSA2NTEuMjM4MjgxIDEyOC4yMjY1NjIgTCA2NjUuMzA4NTk0IDEyOC4yMjY1NjIgQyA2NjQuNjc5Njg4IDEyNC4zMjQyMTkgNjYyLjI0MjE4OCAxMjIuNTgyMDMxIDY1OC40MTQwNjIgMTIyLjU4MjAzMSBDIDY1NC40NDE0MDYgMTIyLjU4MjAzMSA2NTIuMTQ0NTMxIDEyNC44MTI1IDY1MS4yMzgyODEgMTI4LjIyNjU2MiBNIDY3NS41NDI5NjkgMTM0LjcwMzEyNSBMIDY1MS4wOTc2NTYgMTM0LjcwMzEyNSBDIDY1MS44NjcxODggMTM4LjE4MzU5NCA2NTQuMTY0MDYyIDE0MC44OTg0MzggNjU4Ljc1NzgxMiAxNDAuODk4NDM4IEMgNjYxLjI2OTUzMSAxNDAuODk4NDM4IDY2Mi43MzA0NjkgMTQwLjM0Mzc1IDY2My43NzM0MzggMTM5LjA4OTg0NCBMIDY3NS4xOTkyMTkgMTM5LjA4OTg0NCBDIDY3My4xNzU3ODEgMTQ1LjcwNzAzMSA2NjYuOTEwMTU2IDE0OS44MTY0MDYgNjU4Ljk2ODc1IDE0OS44MTY0MDYgQyA2NDcuODk0NTMxIDE0OS44MTY0MDYgNjQwLjUxMTcxOSAxNDIuMjkyOTY5IDY0MC41MTE3MTkgMTMxLjk4NDM3NSBDIDY0MC41MTE3MTkgMTIxLjc1IDY0Ny42ODc1IDExNC4yMjY1NjIgNjU4LjEzMjgxMiAxMTQuMjI2NTYyIEMgNjcwLjA0Mjk2OSAxMTQuMjI2NTYyIDY3Ny4yMTQ4NDQgMTIyLjcyMjY1NiA2NzUuNTQyOTY5IDEzNC43MDMxMjUgIi8+PGcgdHJhbnNmb3JtPSJ0cmFuc2xhdGUoLTg0LjggMCkiPjxwYXRoIGQ9Ik0gNTEzLjY3MTg3NSAxNjkuMzcxMDk0IEwgNTEzLjY3MTg3NSAyMTYuNzI2NTYyIEwgNTAxLjk3MjY1NiAyMTYuNzI2NTYyIEwgNTAxLjk3MjY1NiAxOTguOTY4NzUgTCA0ODIuNjc5Njg4IDE5OC45Njg3NSBMIDQ4Mi42Nzk2ODggMjE2LjcyNjU2MiBMIDQ3MC45MTAxNTYgMjE2LjcyNjU2MiBMIDQ3MC45MTAxNTYgMTY5LjM3MTA5NCBMIDQ4Mi42Nzk2ODggMTY5LjM3MTA5NCBMIDQ4Mi42Nzk2ODggMTg4LjM4MjgxMiBMIDUwMS45NzI2NTYgMTg4LjM4MjgxMiBMIDUwMS45NzI2NTYgMTY5LjM3MTA5NCBaIE0gNTEzLjY3MTg3NSAxNjkuMzcxMDk0ICIvPjxwYXRoIGQ9Ik0gNTQzLjkwMjM0NCAxOTkuODc1IEMgNTQzLjkwMjM0NCAxOTUgNTQwLjYyODkwNiAxOTEuNTE1NjI1IDUzNS45NjQ4NDQgMTkxLjUxNTYyNSBDIDUzMS4yMjY1NjIgMTkxLjUxNTYyNSA1MjcuOTUzMTI1IDE5NSA1MjcuOTUzMTI1IDE5OS44NzUgQyA1MjcuOTUzMTI1IDIwNC44MjAzMTIgNTMxLjIyNjU2MiAyMDguMjMwNDY5IDUzNS45NjQ4NDQgMjA4LjIzMDQ2OSBDIDU0MC42Mjg5MDYgMjA4LjIzMDQ2OSA1NDMuOTAyMzQ0IDIwNC44MjAzMTIgNTQzLjkwMjM0NCAxOTkuODc1IE0gNTU0LjQ4ODI4MSAxOTkuODc1IEMgNTU0LjQ4ODI4MSAyMTAuMzIwMzEyIDU0Ni44MjgxMjUgMjE3LjYzMjgxMiA1MzUuOTY0ODQ0IDIxNy42MzI4MTIgQyA1MjUuMDk3NjU2IDIxNy42MzI4MTIgNTE3LjM2NzE4OCAyMTAuMzIwMzEyIDUxNy4zNjcxODggMTk5Ljg3NSBDIDUxNy4zNjcxODggMTg5LjQ5NjA5NCA1MjUuMDk3NjU2IDE4Mi4wNDY4NzUgNTM1Ljk2NDg0NCAxODIuMDQ2ODc1IEMgNTQ2LjgyODEyNSAxODIuMDQ2ODc1IDU1NC40ODgyODEgMTg5LjQ5NjA5NCA1NTQuNDg4MjgxIDE5OS44NzUgIi8+PHBhdGggZD0iTSA1NzIuMDQyOTY5IDIwOS4zNDc2NTYgQyA1NzUuMDM5MDYyIDIwOS4zNDc2NTYgNTc2LjkxNzk2OSAyMDguNTA3ODEyIDU3Ni45MTc5NjkgMjA3LjA0Njg3NSBDIDU3Ni45MTc5NjkgMjA1Ljg2MzI4MSA1NzUuNTk3NjU2IDIwNS4wMjczNDQgNTczLjM2NzE4OCAyMDQuNjc5Njg4IEwgNTY2LjU0Mjk2OSAyMDMuNDk2MDk0IEMgNTYwLjc2MTcxOSAyMDIuNTE5NTMxIDU1Ni42NTIzNDQgMTk5LjI0NjA5NCA1NTYuNjUyMzQ0IDE5My4zMjgxMjUgQyA1NTYuNjUyMzQ0IDE4Ni4yMjI2NTYgNTYyLjcxMDkzOCAxODIuMDQyOTY5IDU3MS42OTUzMTIgMTgyLjA0Mjk2OSBDIDU3OS43MDMxMjUgMTgyLjA0Mjk2OSA1ODYuOTQ5MjE5IDE4NC43NjE3MTkgNTg3LjQzNzUgMTkzLjY3NTc4MSBMIDU3Ny40NzY1NjIgMTkzLjY3NTc4MSBDIDU3Ny4yNjk1MzEgMTkxLjE2Nzk2OSA1NzQuODI4MTI1IDE5MC4wNTQ2ODggNTcxLjY5NTMxMiAxOTAuMDU0Njg4IEMgNTY4Ljc2OTUzMSAxOTAuMDU0Njg4IDU2Ny40NDkyMTkgMTkxLjA5NzY1NiA1NjcuNDQ5MjE5IDE5Mi4zNTE1NjIgQyA1NjcuNDQ5MjE5IDE5My41MzkwNjIgNTY4LjI4MTI1IDE5NC41ODIwMzEgNTcxIDE5NS4wNzAzMTIgTCA1NzcuMjY5NTMxIDE5Ni4xMTMyODEgQyA1ODMuNTM1MTU2IDE5Ny4yOTY4NzUgNTg3Ljc4NTE1NiAyMDAuMzYzMjgxIDU4Ny43ODUxNTYgMjA2LjM1MTU2MiBDIDU4Ny43ODUxNTYgMjE0LjE1MjM0NCA1ODAuODIwMzEyIDIxNy42MzI4MTIgNTcxLjk3NjU2MiAyMTcuNjMyODEyIEMgNTYzLjI2OTUzMSAyMTcuNjMyODEyIDU1Ni4wOTM3NSAyMTQuMDgyMDMxIDU1NS4zMjgxMjUgMjA1LjA5NzY1NiBMIDU2NS4zNTkzNzUgMjA1LjE2Nzk2OSBDIDU2NS44NDc2NTYgMjA4LjA5Mzc1IDU2OC40OTIxODggMjA5LjM0NzY1NiA1NzIuMDQyOTY5IDIwOS4zNDc2NTYgIi8+PHBhdGggZD0iTSA2MTYuODk4NDM4IDE5OS44MDQ2ODggQyA2MTYuODk4NDM4IDE5NS4xMzY3MTkgNjEzLjU1NDY4OCAxOTEuMzc4OTA2IDYwOC45NjA5MzggMTkxLjM3ODkwNiBDIDYwNi41MjM0MzggMTkxLjM3ODkwNiA2MDQuMDg1OTM4IDE5Mi4xNDQ1MzEgNjAxLjk5NjA5NCAxOTQuNTExNzE5IEwgNjAxLjk5NjA5NCAyMDUuMDk3NjU2IEMgNjA0LjA4NTkzOCAyMDcuNDY0ODQ0IDYwNi41MjM0MzggMjA4LjE2MDE1NiA2MDguOTYwOTM4IDIwOC4xNjAxNTYgQyA2MTMuNTU0Njg4IDIwOC4xNjAxNTYgNjE2Ljg5ODQzOCAyMDQuNDY4NzUgNjE2Ljg5ODQzOCAxOTkuODA0Njg4IE0gNjI3Ljk3MjY1NiAxOTkuODA0Njg4IEMgNjI3Ljk3MjY1NiAyMDkuODMyMDMxIDYyMC4zMTI1IDIxNy40MjU3ODEgNjExLjE4NzUgMjE3LjQyNTc4MSBDIDYwNy40OTYwOTQgMjE3LjQyNTc4MSA2MDQuNTAzOTA2IDIxNi40NDkyMTkgNjAxLjk5NjA5NCAyMTQuOTE3OTY5IEwgNjAxLjk5NjA5NCAyMzIuODg2NzE5IEwgNTkwLjY0NDUzMSAyMzIuODg2NzE5IEwgNTkwLjY0NDUzMSAxODIuOTQ5MjE5IEwgNjAxLjk5NjA5NCAxODIuOTQ5MjE5IEwgNjAxLjk5NjA5NCAxODQuNjkxNDA2IEMgNjA0LjUwMzkwNiAxODMuMTYwMTU2IDYwNy40OTYwOTQgMTgyLjE4MzU5NCA2MTEuMTg3NSAxODIuMTgzNTk0IEMgNjIwLjMxMjUgMTgyLjE4MzU5NCA2MjcuOTcyNjU2IDE4OS43MDcwMzEgNjI3Ljk3MjY1NiAxOTkuODA0Njg4ICIvPjxwYXRoIGQ9Ik0gNjQzLjQzNzUgMjE2LjczMDQ2OSBMIDYzMi4xNTYyNSAyMTYuNzMwNDY5IEwgNjMyLjE1NjI1IDE4Mi45NDkyMTkgTCA2NDMuNDM3NSAxODIuOTQ5MjE5IFogTSA2MzEuMTA5Mzc1IDE3MS4zMjAzMTIgQyA2MzEuMTA5Mzc1IDE2Ny42Mjg5MDYgNjM0LjAzNTE1NiAxNjQuOTE0MDYyIDYzNy43MjY1NjIgMTY0LjkxNDA2MiBDIDY0MS4zNDc2NTYgMTY0LjkxNDA2MiA2NDQuMzQzNzUgMTY3LjYyODkwNiA2NDQuMzQzNzUgMTcxLjMyMDMxMiBDIDY0NC4zNDM3NSAxNzQuOTQxNDA2IDY0MS4zNDc2NTYgMTc3LjY1NjI1IDYzNy43MjY1NjIgMTc3LjY1NjI1IEMgNjM0LjAzNTE1NiAxNzcuNjU2MjUgNjMxLjEwOTM3NSAxNzQuOTQxNDA2IDYzMS4xMDkzNzUgMTcxLjMyMDMxMiAiLz48cGF0aCBkPSJNIDY3Ni4zODI4MTIgMjE1Ljk2MDkzOCBDIDY3Mi44OTg0MzggMjE3LjQyNTc4MSA2NjkuMjc3MzQ0IDIxNy42MzI4MTIgNjY3LjMyODEyNSAyMTcuNjMyODEyIEMgNjU4LjEzMjgxMiAyMTcuNjMyODEyIDY1Mi41NjI1IDIxMS42NDQ1MzEgNjUyLjU2MjUgMjAyLjUxOTUzMSBMIDY1Mi41NjI1IDE5Mi42MzI4MTIgTCA2NDUuOTQ1MzEyIDE5Mi42MzI4MTIgTCA2NDUuOTQ1MzEyIDE4Mi45NDkyMTkgTCA2NTIuNTYyNSAxODIuOTQ5MjE5IEwgNjUyLjU2MjUgMTcxLjQ1NzAzMSBMIDY2My44NDM3NSAxNzEuNDU3MDMxIEwgNjYzLjg0Mzc1IDE4Mi45NDkyMTkgTCA2NzUuMzM1OTM4IDE4Mi45NDkyMTkgTCA2NzUuMzM1OTM4IDE5Mi42MzI4MTIgTCA2NjMuODQzNzUgMTkyLjYzMjgxMiBMIDY2My44NDM3NSAyMDIuMTcxODc1IEMgNjYzLjg0Mzc1IDIwNS42NTIzNDQgNjY1Ljg2MzI4MSAyMDcuMjU3ODEyIDY2OS4xMzY3MTkgMjA3LjI1NzgxMiBDIDY3MS4yOTY4NzUgMjA3LjI1NzgxMiA2NzMuMTA5Mzc1IDIwNi42Mjg5MDYgNjc1LjEyODkwNiAyMDUuODYzMjgxIFogTSA2NzYuMzgyODEyIDIxNS45NjA5MzggIi8+PHBhdGggZD0iTSA3MDIuNTcwMzEyIDIwNS4wMjczNDQgTCA3MDIuNTcwMzEyIDE5NC41ODIwMzEgQyA3MDAuNDEwMTU2IDE5Mi4yMTQ4NDQgNjk4LjA0Mjk2OSAxOTEuNTg1OTM4IDY5NS42MDU0NjkgMTkxLjU4NTkzOCBDIDY5MS4wMDc4MTIgMTkxLjU4NTkzOCA2ODcuNTk3NjU2IDE5NS4xMzY3MTkgNjg3LjU5NzY1NiAxOTkuODA0Njg4IEMgNjg3LjU5NzY1NiAyMDQuNDY4NzUgNjkxLjAwNzgxMiAyMDguMDIzNDM4IDY5NS42MDU0NjkgMjA4LjAyMzQzOCBDIDY5OC4wNDI5NjkgMjA4LjAyMzQzOCA3MDAuNDEwMTU2IDIwNy4zOTQ1MzEgNzAyLjU3MDMxMiAyMDUuMDI3MzQ0IE0gNzEzLjg1MTU2MiAxODIuOTQ5MjE5IEwgNzEzLjg1MTU2MiAyMTYuNzI2NTYyIEwgNzAyLjU3MDMxMiAyMTYuNzI2NTYyIEwgNzAyLjU3MDMxMiAyMTQuOTE3OTY5IEMgNzAwLjA2MjUgMjE2LjU4OTg0NCA2OTcuMDY2NDA2IDIxNy42MzI4MTIgNjkzLjMwNDY4OCAyMTcuNjMyODEyIEMgNjg0LjE4MzU5NCAyMTcuNjMyODEyIDY3Ni41MjM0MzggMjA5LjgzMjAzMSA2NzYuNTIzNDM4IDE5OS44MDQ2ODggQyA2NzYuNTIzNDM4IDE4OS43MDcwMzEgNjg0LjE4MzU5NCAxODIuMDQ2ODc1IDY5My4zMDQ2ODggMTgyLjA0Njg3NSBDIDY5Ny4wNjY0MDYgMTgyLjA0Njg3NSA3MDAuMDYyNSAxODMuMDE5NTMxIDcwMi41NzAzMTIgMTg0LjY5MTQwNiBMIDcwMi41NzAzMTIgMTgyLjk0OTIxOSBaIE0gNzEzLjg1MTU2MiAxODIuOTQ5MjE5ICIvPjxwYXRoIGQ9Ik0gNzMwLjA4MjAzMSAyMTYuNzMwNDY5IEwgNzE4LjczMDQ2OSAyMTYuNzMwNDY5IEwgNzE4LjczMDQ2OSAxNjcuMjgxMjUgTCA3MzAuMDgyMDMxIDE2Ny4yODEyNSBaIE0gNzMwLjA4MjAzMSAyMTYuNzMwNDY5ICIvPjwvZz48L2c+PC9zdmc+',
'functions.php' => 'PD9waHAKLyoqCiAqIE5pemFtaXllIEhvc3BpdGFsIHRoZW1lIGZ1bmN0aW9ucy4KICovCgppZiAoICEgZGVmaW5lZCggJ0FCU1BBVEgnICkgKSB7IGV4aXQ7IH0KCmRlZmluZSggJ05aTV9IT1RMSU5FJywgJysyMzQgODA1IDYzMyA5NDQ0JyApOwpkZWZpbmUoICdOWk1fV0hBVFNBUFAnLCAnaHR0cHM6Ly9hcGkud2hhdHNhcHAuY29tL3NlbmQ/cGhvbmU9MjM0ODA1NjMzOTQ0NCcgKTsKCi8qIC0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0KICogU2V0dXAsIGFzc2V0cwogKiAtLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tICovCmFkZF9hY3Rpb24oICdhZnRlcl9zZXR1cF90aGVtZScsIGZ1bmN0aW9uICgpIHsKCWFkZF90aGVtZV9zdXBwb3J0KCAncG9zdC10aHVtYm5haWxzJyApOwoJYWRkX3RoZW1lX3N1cHBvcnQoICdyZXNwb25zaXZlLWVtYmVkcycgKTsKCWFkZF90aGVtZV9zdXBwb3J0KCAnZWRpdG9yLXN0eWxlcycgKTsKCWFkZF9lZGl0b3Jfc3R5bGUoIGFycmF5KCAnc3R5bGUuY3NzJywgJ2h0dHBzOi8vZm9udHMuZ29vZ2xlYXBpcy5jb20vY3NzMj9mYW1pbHk9RE0rU2FuczpvcHN6LHdnaHRAOS4uNDAsNDAwOzkuLjQwLDUwMDs5Li40MCw2MDA7OS4uNDAsNzAwJmRpc3BsYXk9c3dhcCcgKSApOwoJYWRkX2ltYWdlX3NpemUoICduem0tZG9jdG9yJywgNjAwLCA3NTAsIHRydWUgKTsKfSApOwoKYWRkX2FjdGlvbiggJ3dwX2VucXVldWVfc2NyaXB0cycsIGZ1bmN0aW9uICgpIHsKCXdwX2VucXVldWVfc3R5bGUoICduem0tZm9udHMnLCAnaHR0cHM6Ly9mb250cy5nb29nbGVhcGlzLmNvbS9jc3MyP2ZhbWlseT1ETStTYW5zOm9wc3osd2dodEA5Li40MCw0MDA7OS4uNDAsNTAwOzkuLjQwLDYwMDs5Li40MCw3MDAmZGlzcGxheT1zd2FwJywgYXJyYXkoKSwgbnVsbCApOwoJd3BfZW5xdWV1ZV9zdHlsZSggJ256bS1zdHlsZScsIGdldF9zdHlsZXNoZWV0X3VyaSgpLCBhcnJheSgpLCAoc3RyaW5nKSBmaWxlbXRpbWUoIGdldF9zdHlsZXNoZWV0X2RpcmVjdG9yeSgpIC4gJy9zdHlsZS5jc3MnICkgKTsKCXdwX3JlZ2lzdGVyX3NjcmlwdCggJ256bS1zaXRlJywgZmFsc2UsIGFycmF5KCksIHdwX2dldF90aGVtZSgpLT5nZXQoICdWZXJzaW9uJyApLCB0cnVlICk7Cgl3cF9lbnF1ZXVlX3NjcmlwdCggJ256bS1zaXRlJyApOwoJd3BfYWRkX2lubGluZV9zY3JpcHQoICduem0tc2l0ZScsICd3aW5kb3cubnptU2VhcmNoPScgLiB3cF9qc29uX2VuY29kZSggYXJyYXkoCgkJJ2FwaScgICA9PiBlc2NfdXJsX3JhdyggcmVzdF91cmwoICd3cC92Mi9zZWFyY2gnICkgKSwKCQknaG9tZScgID0+IGVzY191cmxfcmF3KCBob21lX3VybCggJy8nICkgKSwKCQknZGVwdHMnID0+IGFycmF5X3ZhbHVlcyggYXJyYXlfbWFwKCBmdW5jdGlvbiAoICRkICkgeyByZXR1cm4gdW50cmFpbGluZ3NsYXNoaXQoICRkWzJdICk7IH0sIG56bV9kZXBhcnRtZW50X2ZsYXQoKSApICksCgkpICkgLiAnOycsICdiZWZvcmUnICk7Cgl3cF9hZGRfaW5saW5lX3NjcmlwdCggJ256bS1zaXRlJywgbnptX2lubGluZV9qcygpICk7Cn0gKTsKCmFkZF9hY3Rpb24oICd3cF9oZWFkJywgZnVuY3Rpb24gKCkgewoJaWYgKCAhIGhhc19zaXRlX2ljb24oKSApIHsKCQllY2hvICc8bGluayByZWw9Imljb24iIGhyZWY9IicgLiBlc2NfdXJsKCBnZXRfdGhlbWVfZmlsZV91cmkoICdhc3NldHMvaWNvbi5zdmcnICkgKSAuICciIHR5cGU9ImltYWdlL3N2Zyt4bWwiPicgLiAiXG4iOwoJfQoJZWNobyAnPGxpbmsgcmVsPSJwcmVjb25uZWN0IiBocmVmPSJodHRwczovL2ZvbnRzLmdzdGF0aWMuY29tIiBjcm9zc29yaWdpbj4nIC4gIlxuIjsKfSwgMiApOwoKYWRkX2FjdGlvbiggJ2FmdGVyX3N3aXRjaF90aGVtZScsIGZ1bmN0aW9uICgpIHsKCW56bV9yZWdpc3Rlcl9jb250ZW50X3R5cGVzKCk7CglmbHVzaF9yZXdyaXRlX3J1bGVzKCk7Cn0gKTsKCmZ1bmN0aW9uIG56bV9pbmxpbmVfanMoKSB7CglyZXR1cm4gPDw8J0pTJwooZnVuY3Rpb24oKXsKICB2YXIgaD1kb2N1bWVudC5xdWVyeVNlbGVjdG9yKCcubnptLXNpdGUtaGVhZGVyJyk7CiAgaWYoaCl7dmFyIGY9ZnVuY3Rpb24oKXtoLmNsYXNzTGlzdC50b2dnbGUoJ2lzLXNjcm9sbGVkJyx3aW5kb3cuc2Nyb2xsWT44KX07ZigpO3dpbmRvdy5hZGRFdmVudExpc3RlbmVyKCdzY3JvbGwnLGYse3Bhc3NpdmU6dHJ1ZX0pO30KICBkb2N1bWVudC5xdWVyeVNlbGVjdG9yQWxsKCdbZGF0YS1uem0tZG9jdG9yc10nKS5mb3JFYWNoKGZ1bmN0aW9uKHdyYXApewogICAgdmFyIGNhcmRzPVtdLnNsaWNlLmNhbGwod3JhcC5xdWVyeVNlbGVjdG9yQWxsKCcubnptLWRvYycpKSxjaGlwcz1bXS5zbGljZS5jYWxsKHdyYXAucXVlcnlTZWxlY3RvckFsbCgnLm56bS1jaGlwJykpLAogICAgICAgIHNlYXJjaD13cmFwLnF1ZXJ5U2VsZWN0b3IoJy5uem0tZG9jLXNlYXJjaCcpLGVtcHR5PXdyYXAucXVlcnlTZWxlY3RvcignLm56bS1kb2MtZW1wdHknKSxkZXB0PScnOwogICAgZnVuY3Rpb24gYXBwbHkoKXt2YXIgcT0oc2VhcmNoJiZzZWFyY2gudmFsdWV8fCcnKS50b0xvd2VyQ2FzZSgpLnRyaW0oKSxuPTA7CiAgICAgIGNhcmRzLmZvckVhY2goZnVuY3Rpb24oYyl7dmFyIG9rPSghZGVwdHx8KCcgJytjLmRhdGFzZXQuZGVwdCsnICcpLmluZGV4T2YoJyAnK2RlcHQrJyAnKT4tMSkmJighcXx8Yy5kYXRhc2V0LnNlYXJjaC5pbmRleE9mKHEpPi0xKTtjLmhpZGRlbj0hb2s7aWYob2spbisrO30pOwogICAgICBpZihlbXB0eSllbXB0eS5oaWRkZW49bj4wO30KICAgIGNoaXBzLmZvckVhY2goZnVuY3Rpb24oY2gpe2NoLmFkZEV2ZW50TGlzdGVuZXIoJ2NsaWNrJyxmdW5jdGlvbigpe2RlcHQ9Y2guZGF0YXNldC5kZXB0O2NoaXBzLmZvckVhY2goZnVuY3Rpb24oeCl7eC5jbGFzc0xpc3QudG9nZ2xlKCdpcy1hY3RpdmUnLHg9PT1jaCl9KTthcHBseSgpO30pO30pOwogICAgaWYoc2VhcmNoKXNlYXJjaC5hZGRFdmVudExpc3RlbmVyKCdpbnB1dCcsYXBwbHkpOwogICAgdmFyIHA9bmV3IFVSTFNlYXJjaFBhcmFtcyhsb2NhdGlvbi5zZWFyY2gpLmdldCgnZGVwYXJ0bWVudCcpO2lmKHApe3ZhciB0PXdyYXAucXVlcnlTZWxlY3RvcignLm56bS1jaGlwW2RhdGEtZGVwdD0iJytwKyciXScpO2lmKHQpdC5jbGljaygpO30KICB9KTsKfSkoKTsKKGZ1bmN0aW9uKCl7CiAgdmFyIGNmZz13aW5kb3cubnptU2VhcmNofHx7fSxib3g9ZG9jdW1lbnQuZ2V0RWxlbWVudEJ5SWQoJ256bS1zZWFyY2gnKTsKICBpZighYm94KXJldHVybjsKICB2YXIgaW5wdXQ9Ym94LnF1ZXJ5U2VsZWN0b3IoJ2lucHV0W25hbWU9c10nKSxsaXN0PWJveC5xdWVyeVNlbGVjdG9yKCcubnptLXNlYXJjaF9fcmVzdWx0cycpLAogICAgICBoaW50PWJveC5xdWVyeVNlbGVjdG9yKCcubnptLXNlYXJjaF9faGludCcpLGxhc3Q9bnVsbCx0aW1lcj1udWxsLG9wZW5lcj1udWxsLGN0cmw9bnVsbDsKICBmdW5jdGlvbiBvcGVuKGUpe2lmKGUpZS5wcmV2ZW50RGVmYXVsdCgpO29wZW5lcj1kb2N1bWVudC5hY3RpdmVFbGVtZW50O2JveC5oaWRkZW49ZmFsc2U7ZG9jdW1lbnQuZG9jdW1lbnRFbGVtZW50LmNsYXNzTGlzdC5hZGQoJ256bS1zZWFyY2gtb24nKTtzZXRUaW1lb3V0KGZ1bmN0aW9uKCl7aW5wdXQuZm9jdXMoKTtpbnB1dC5zZWxlY3QoKTt9LDIwKTt9CiAgZnVuY3Rpb24gY2xvc2UoKXtib3guaGlkZGVuPXRydWU7ZG9jdW1lbnQuZG9jdW1lbnRFbGVtZW50LmNsYXNzTGlzdC5yZW1vdmUoJ256bS1zZWFyY2gtb24nKTtpZihvcGVuZXImJm9wZW5lci5mb2N1cylvcGVuZXIuZm9jdXMoKTt9CiAgZnVuY3Rpb24gZXNjKHQpe3ZhciBkPWRvY3VtZW50LmNyZWF0ZUVsZW1lbnQoJ2RpdicpO2QudGV4dENvbnRlbnQ9dD09bnVsbD8nJzpTdHJpbmcodCk7cmV0dXJuIGQuaW5uZXJIVE1MO30KICBmdW5jdGlvbiBsYWJlbChyKXsKICAgIGlmKHIuc3VidHlwZT09PSdkb2N0b3InKXJldHVybiAnRG9jdG9yJzsKICAgIGlmKHIuc3VidHlwZT09PSdwb3N0JylyZXR1cm4gJ0FydGljbGUnOwogICAgdHJ5e3ZhciBwPW5ldyBVUkwoci51cmwpLnBhdGhuYW1lLnJlcGxhY2UoL1wvJC8sJycpO2lmKChjZmcuZGVwdHN8fFtdKS5pbmRleE9mKHApPi0xKXJldHVybiAnRGVwYXJ0bWVudCc7fWNhdGNoKGUpe30KICAgIHJldHVybiAnUGFnZSc7CiAgfQogIGZ1bmN0aW9uIHJlbmRlcihpdGVtcyxxKXsKICAgIGlmKCFpdGVtcy5sZW5ndGgpe2xpc3QuaW5uZXJIVE1MPSc8bGkgY2xhc3M9Im56bS1zZWFyY2hfX2VtcHR5Ij5ObyByZXN1bHRzIGZvciDigJwnK2VzYyhxKSsn4oCdLiBUcnkgYW5vdGhlciB3b3JkLCBvciA8YSBocmVmPSInK2VzYyhjZmcuaG9tZSkrJ2NvbnRhY3QvIj5jb250YWN0IHVzPC9hPi48L2xpPic7cmV0dXJuO30KICAgIHZhciB3b3Jkcz1xLnRvTG93ZXJDYXNlKCkuc3BsaXQoL1xzKy8pLmZpbHRlcihCb29sZWFuKS5tYXAoZnVuY3Rpb24odyl7cmV0dXJuIHcubGVuZ3RoPjU/dy5zbGljZSgwLE1hdGgubWF4KDQsdy5sZW5ndGgtMykpOnc7fSk7CiAgICB2YXIgd2VpZ2h0PXtEZXBhcnRtZW50OjIwLERvY3RvcjoyNSxQYWdlOjEwLEFydGljbGU6MH07CiAgICBmdW5jdGlvbiBzY29yZShyKXt2YXIgdD1TdHJpbmcoci50aXRsZXx8JycpLnRvTG93ZXJDYXNlKCkscz13ZWlnaHRbbGFiZWwocildLHR3PXQuc3BsaXQoL1teYS16MC05XHUwMGMwLVx1MDI0Zl0rLyk7CiAgICAgIHdvcmRzLmZvckVhY2goZnVuY3Rpb24odyl7aWYodHcuc29tZShmdW5jdGlvbih4KXtyZXR1cm4geC5pbmRleE9mKHcpPT09MDt9KSlzKz0obGFiZWwocik9PT0nRGVwYXJ0bWVudCc/MTIwOjEwMCk7ZWxzZSBpZih0LmluZGV4T2Yodyk+LTEpcys9NjA7fSk7cmV0dXJuIHM7fQogICAgaXRlbXMuZm9yRWFjaChmdW5jdGlvbihyLGkpe3IuX3M9c2NvcmUociktaSowLjAxO30pOwogICAgaXRlbXMuc29ydChmdW5jdGlvbihhLGIpe3JldHVybiBiLl9zLWEuX3M7fSk7CiAgICBsaXN0LmlubmVySFRNTD1pdGVtcy5tYXAoZnVuY3Rpb24ocil7dmFyIGw9bGFiZWwocik7cmV0dXJuICc8bGk+PGEgaHJlZj0iJytlc2Moci51cmwpKyciPjxzcGFuIGNsYXNzPSJuem0tc2VhcmNoX190eXBlIG56bS1zZWFyY2hfX3R5cGUtLScrbC50b0xvd2VyQ2FzZSgpKyciPicrbCsnPC9zcGFuPjxzcGFuIGNsYXNzPSJuem0tc2VhcmNoX190aXRsZSI+Jytlc2Moci50aXRsZSkrJzwvc3Bhbj48L2E+PC9saT4nO30pLmpvaW4oJycpKwogICAgICAnPGxpIGNsYXNzPSJuem0tc2VhcmNoX19hbGwiPjxhIGhyZWY9IicrZXNjKGNmZy5ob21lKSsnP3M9JytlbmNvZGVVUklDb21wb25lbnQocSkrJyI+U2VlIGFsbCByZXN1bHRzIGZvciDigJwnK2VzYyhxKSsn4oCdIOKGkjwvYT48L2xpPic7CiAgfQogIGZ1bmN0aW9uIHJ1bigpewogICAgdmFyIHE9aW5wdXQudmFsdWUudHJpbSgpOwogICAgaWYocS5sZW5ndGg8Mil7bGlzdC5pbm5lckhUTUw9Jyc7aGludC5oaWRkZW49ZmFsc2U7cmV0dXJuO30KICAgIGhpbnQuaGlkZGVuPXRydWU7aWYocT09PWxhc3QpcmV0dXJuO2xhc3Q9cTsKICAgIGlmKGN0cmwmJmN0cmwuYWJvcnQpY3RybC5hYm9ydCgpO2N0cmw9d2luZG93LkFib3J0Q29udHJvbGxlcj9uZXcgQWJvcnRDb250cm9sbGVyKCk6bnVsbDsKICAgIGxpc3QuaW5uZXJIVE1MPSc8bGkgY2xhc3M9Im56bS1zZWFyY2hfX2VtcHR5Ij5TZWFyY2hpbmfigKY8L2xpPic7CiAgICB2YXIgc3E9cS5zcGxpdCgvXHMrLykubWFwKGZ1bmN0aW9uKHcpe3JldHVybiB3Lmxlbmd0aD42P3cuc2xpY2UoMCx3Lmxlbmd0aC0zKTp3O30pLmpvaW4oJyAnKTsKICAgIGZldGNoKGNmZy5hcGkrJz9wZXJfcGFnZT0xNCZzZWFyY2g9JytlbmNvZGVVUklDb21wb25lbnQoc3EpKycmX2ZpZWxkcz1pZCx0aXRsZSx1cmwsc3VidHlwZScsY3RybD97c2lnbmFsOmN0cmwuc2lnbmFsfTp7fSkKICAgICAgLnRoZW4oZnVuY3Rpb24ocil7aWYoIXIub2spdGhyb3cgMDtyZXR1cm4gci5qc29uKCk7fSkKICAgICAgLnRoZW4oZnVuY3Rpb24oZCl7aWYocT09PWlucHV0LnZhbHVlLnRyaW0oKSlyZW5kZXIoZCxxKTt9KQogICAgICAuY2F0Y2goZnVuY3Rpb24oZSl7aWYoZSYmZS5uYW1lPT09J0Fib3J0RXJyb3InKXJldHVybjtsaXN0LmlubmVySFRNTD0nPGxpIGNsYXNzPSJuem0tc2VhcmNoX19lbXB0eSI+UHJlc3MgRW50ZXIgdG8gc2VhcmNoLjwvbGk+Jzt9KTsKICB9CiAgaW5wdXQuYWRkRXZlbnRMaXN0ZW5lcignaW5wdXQnLGZ1bmN0aW9uKCl7Y2xlYXJUaW1lb3V0KHRpbWVyKTt0aW1lcj1zZXRUaW1lb3V0KHJ1biwyMjApO30pOwogIGRvY3VtZW50LmFkZEV2ZW50TGlzdGVuZXIoJ2NsaWNrJyxmdW5jdGlvbihlKXsKICAgIGlmKGUudGFyZ2V0LmNsb3Nlc3QoJ1tkYXRhLW56bS1zZWFyY2gtb3Blbl0nKSlvcGVuKGUpOwogICAgZWxzZSBpZihlLnRhcmdldC5jbG9zZXN0KCdbZGF0YS1uem0tc2VhcmNoLWNsb3NlXScpfHxlLnRhcmdldD09PWJveCljbG9zZSgpOwogIH0pOwogIGRvY3VtZW50LmFkZEV2ZW50TGlzdGVuZXIoJ2tleWRvd24nLGZ1bmN0aW9uKGUpewogICAgdmFyIHR5cGluZz0vaW5wdXR8dGV4dGFyZWF8c2VsZWN0L2kudGVzdCgoZS50YXJnZXQudGFnTmFtZXx8JycpKXx8ZS50YXJnZXQuaXNDb250ZW50RWRpdGFibGU7CiAgICBpZigoZS5rZXk9PT0nayd8fGUua2V5PT09J0snKSYmKGUuY3RybEtleXx8ZS5tZXRhS2V5KSl7ZS5wcmV2ZW50RGVmYXVsdCgpO2JveC5oaWRkZW4/b3BlbigpOmNsb3NlKCk7fQogICAgZWxzZSBpZihlLmtleT09PScvJyYmIXR5cGluZyYmYm94LmhpZGRlbil7b3BlbihlKTt9CiAgICBlbHNlIGlmKGUua2V5PT09J0VzY2FwZScmJiFib3guaGlkZGVuKXtjbG9zZSgpO30KICB9KTsKfSkoKTsKSlM7Cn0KCi8qIFNlYXJjaCBvdmVybGF5LCBwcmludGVkIG9uY2UgYXQgdGhlIGVuZCBvZiBldmVyeSBwYWdlICovCmFkZF9hY3Rpb24oICd3cF9mb290ZXInLCBmdW5jdGlvbiAoKSB7CgkkbGlua3MgPSBhcnJheSggJ0ZpbmQgYSBkb2N0b3InID0+ICcvZG9jdG9ycy8nLCAnQWxsIGRlcGFydG1lbnRzJyA9PiAnL2FsbC1kZXBhcnRtZW50cy8nLCAnQ2hlY2stdXAgcGFja2FnZXMnID0+ICcvY2hlY2t1cC8nLCAnVmlzaXRpbmcgaG91cnMnID0+ICcvdmlzaXRpbmctaG91cnMvJywgJ0NvbnRhY3QgdXMnID0+ICcvY29udGFjdC8nICk7CgllY2hvICc8ZGl2IGlkPSJuem0tc2VhcmNoIiBjbGFzcz0ibnptLXNlYXJjaCIgcm9sZT0iZGlhbG9nIiBhcmlhLW1vZGFsPSJ0cnVlIiBhcmlhLWxhYmVsPSJTZWFyY2giIGhpZGRlbj48ZGl2IGNsYXNzPSJuem0tc2VhcmNoX19wYW5lbCI+JzsKCWVjaG8gJzxmb3JtIGNsYXNzPSJuem0tc2VhcmNoX19mb3JtIiByb2xlPSJzZWFyY2giIGFjdGlvbj0iJyAuIGVzY191cmwoIGhvbWVfdXJsKCAnLycgKSApIC4gJyIgbWV0aG9kPSJnZXQiPic7CgllY2hvICc8c3ZnIHZpZXdCb3g9IjAgMCAyNCAyNCIgYXJpYS1oaWRkZW49InRydWUiPjxjaXJjbGUgY3g9IjExIiBjeT0iMTEiIHI9IjciLz48cGF0aCBkPSJNMjAgMjBsLTMuNS0zLjUiLz48L3N2Zz4nOwoJZWNobyAnPGlucHV0IHR5cGU9InNlYXJjaCIgbmFtZT0icyIgYXV0b2NvbXBsZXRlPSJvZmYiIHBsYWNlaG9sZGVyPSJTZWFyY2ggZG9jdG9ycywgZGVwYXJ0bWVudHMsIHNlcnZpY2Vz4oCmIiBhcmlhLWxhYmVsPSJTZWFyY2ggdGhlIHdlYnNpdGUiPic7CgllY2hvICc8YnV0dG9uIHR5cGU9ImJ1dHRvbiIgY2xhc3M9Im56bS1zZWFyY2hfX2Nsb3NlIiBkYXRhLW56bS1zZWFyY2gtY2xvc2UgYXJpYS1sYWJlbD0iQ2xvc2Ugc2VhcmNoIj5DbG9zZTwvYnV0dG9uPjwvZm9ybT4nOwoJZWNobyAnPGRpdiBjbGFzcz0ibnptLXNlYXJjaF9faGludCI+PHA+UG9wdWxhcjwvcD48dWw+JzsKCWZvcmVhY2ggKCAkbGlua3MgYXMgJGwgPT4gJHUgKSB7IGVjaG8gJzxsaT48YSBocmVmPSInIC4gZXNjX3VybCggaG9tZV91cmwoICR1ICkgKSAuICciPicgLiBlc2NfaHRtbCggJGwgKSAuICc8L2E+PC9saT4nOyB9CgllY2hvICc8L3VsPjwvZGl2Pjx1bCBjbGFzcz0ibnptLXNlYXJjaF9fcmVzdWx0cyIgYXJpYS1saXZlPSJwb2xpdGUiPjwvdWw+PC9kaXY+PC9kaXY+JzsKfSwgNSApOwoKLyogU2VhcmNoIHJlc3VsdHM6IGluY2x1ZGUgZG9jdG9ycyBhbmQgcGFnZXMsIG5ld2VzdCBwb3N0cyBsYXN0ICovCmFkZF9hY3Rpb24oICdwcmVfZ2V0X3Bvc3RzJywgZnVuY3Rpb24gKCAkcSApIHsKCWlmICggISBpc19hZG1pbigpICYmICRxLT5pc19tYWluX3F1ZXJ5KCkgJiYgJHEtPmlzX3NlYXJjaCgpICkgewoJCSRxLT5zZXQoICdwb3N0X3R5cGUnLCBhcnJheSggJ3BhZ2UnLCAnZG9jdG9yJywgJ3Bvc3QnICkgKTsKCQkkcS0+c2V0KCAncG9zdHNfcGVyX3BhZ2UnLCAxOCApOwoJfQp9ICk7CgovKiAtLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tCiAqIERlcGFydG1lbnRzIGRhdGEgKHNpbmdsZSBzb3VyY2UgZm9yIG1lbnVzLCBncmlkcyBhbmQgc2lkZWJhcnMpCiAqIC0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0gKi8KZnVuY3Rpb24gbnptX2RlcGFydG1lbnRzKCkgewoJc3RhdGljICRkID0gbnVsbDsKCWlmICggbnVsbCA9PT0gJGQgKSB7ICRkID0gaW5jbHVkZSBfX0RJUl9fIC4gJy9pbmMvZGVwYXJ0bWVudHMucGhwJzsgfQoJcmV0dXJuICRkOwp9CgpmdW5jdGlvbiBuem1fZGVwYXJ0bWVudF9mbGF0KCAkd2l0aF9pY29uc19vbmx5ID0gZmFsc2UgKSB7Cgkkb3V0ID0gYXJyYXkoKTsKCWZvcmVhY2ggKCBuem1fZGVwYXJ0bWVudHMoKSBhcyAkZ3JvdXAgPT4gJGl0ZW1zICkgewoJCWZvcmVhY2ggKCAkaXRlbXMgYXMgJGQgKSB7CgkJCWlmICggJHdpdGhfaWNvbnNfb25seSAmJiAhICRkWzNdICkgeyBjb250aW51ZTsgfQoJCQkkZFtdID0gJGdyb3VwOwoJCQkkb3V0WyAkZFswXSBdID0gJGQ7CgkJfQoJfQoJcmV0dXJuICRvdXQ7Cn0KCi8qIFtuem1fZGVwYXJ0bWVudHMgbGltaXQ9IjEyIiBncm91cD0iIiBzdHlsZT0iZ3JpZCJdICovCmFkZF9zaG9ydGNvZGUoICduem1fZGVwYXJ0bWVudHMnLCBmdW5jdGlvbiAoICRhdHRzICkgewoJJGEgICAgID0gc2hvcnRjb2RlX2F0dHMoIGFycmF5KCAnbGltaXQnID0+IDAsICdncm91cCcgPT4gJycsICdncm91cGVkJyA9PiAnMCcgKSwgJGF0dHMgKTsKCSRhcnJvdyA9ICc8c3ZnIHZpZXdCb3g9IjAgMCAyNCAyNCIgYXJpYS1oaWRkZW49InRydWUiPjxwYXRoIGQ9Ik01IDEyaDE0TTEzIDZsNiA2LTYgNiIvPjwvc3ZnPic7CgkkY2FyZCAgPSBmdW5jdGlvbiAoICRkICkgdXNlICggJGFycm93ICkgewoJCSRpY29uID0gJGRbM10gPyAnPGltZyBzcmM9IicgLiBlc2NfdXJsKCAkZFszXSApIC4gJyIgYWx0PSIiIHdpZHRoPSI1NiIgaGVpZ2h0PSI1NiIgbG9hZGluZz0ibGF6eSI+JyA6ICc8c3BhbiBjbGFzcz0ibnptLWRlcHRfX21vbm8iPicgLiBlc2NfaHRtbCggbWJfc3Vic3RyKCAkZFsxXSwgMCwgMSApICkgLiAnPC9zcGFuPic7CgkJcmV0dXJuICc8YSBjbGFzcz0ibnptLWRlcHQiIGhyZWY9IicgLiBlc2NfdXJsKCBob21lX3VybCggJGRbMl0gKSApIC4gJyI+PHNwYW4gY2xhc3M9Im56bS1kZXB0X19pY29uIj4nIC4gJGljb24gLiAnPC9zcGFuPjxzcGFuIGNsYXNzPSJuem0tZGVwdF9fYm9keSI+PHN0cm9uZz4nIC4gZXNjX2h0bWwoICRkWzFdICkgLiAnPC9zdHJvbmc+PHNtYWxsPicgLiBlc2NfaHRtbCggJGRbNF0gKSAuICc8L3NtYWxsPjwvc3Bhbj4nIC4gJGFycm93IC4gJzwvYT4nOwoJfTsKCWlmICggJzEnID09PSAkYVsnZ3JvdXBlZCddICkgewoJCSRodG1sID0gJyc7CgkJZm9yZWFjaCAoIG56bV9kZXBhcnRtZW50cygpIGFzICRncm91cCA9PiAkaXRlbXMgKSB7CgkJCSRodG1sIC49ICc8ZGl2IGNsYXNzPSJuem0tZGVwdC1ncm91cCI+PGgyIGNsYXNzPSJuem0tZGVwdC1ncm91cF9fdGl0bGUiPicgLiBlc2NfaHRtbCggJGdyb3VwICkgLiAnPC9oMj48ZGl2IGNsYXNzPSJuem0tZGVwdHMiPic7CgkJCWZvcmVhY2ggKCAkaXRlbXMgYXMgJGQgKSB7ICRodG1sIC49ICRjYXJkKCAkZCApOyB9CgkJCSRodG1sIC49ICc8L2Rpdj48L2Rpdj4nOwoJCX0KCQlyZXR1cm4gJGh0bWw7Cgl9CgkkaXRlbXMgPSBuem1fZGVwYXJ0bWVudF9mbGF0KCB0cnVlICk7CglpZiAoICRhWydsaW1pdCddICkgeyAkaXRlbXMgPSBhcnJheV9zbGljZSggJGl0ZW1zLCAwLCAoaW50KSAkYVsnbGltaXQnXSApOyB9CgkkaHRtbCA9ICc8ZGl2IGNsYXNzPSJuem0tZGVwdHMiPic7Cglmb3JlYWNoICggJGl0ZW1zIGFzICRkICkgeyAkaHRtbCAuPSAkY2FyZCggJGQgKTsgfQoJcmV0dXJuICRodG1sIC4gJzwvZGl2Pic7Cn0gKTsKCi8qIFNpZGViYXIgZGVwYXJ0bWVudCBuYXZpZ2F0aW9uICovCmFkZF9zaG9ydGNvZGUoICduem1fZGVwdF9uYXYnLCBmdW5jdGlvbiAoKSB7CgkkY3VycmVudCA9IHVudHJhaWxpbmdzbGFzaGl0KCB3cF9wYXJzZV91cmwoIGdldF9wZXJtYWxpbmsoKSwgUEhQX1VSTF9QQVRIICkgPzogJycgKTsKCSRodG1sICAgID0gJzxuYXYgY2xhc3M9Im56bS1kZXB0bmF2IiBhcmlhLWxhYmVsPSJEZXBhcnRtZW50cyI+JzsKCWZvcmVhY2ggKCBuem1fZGVwYXJ0bWVudHMoKSBhcyAkZ3JvdXAgPT4gJGl0ZW1zICkgewoJCSRodG1sIC49ICc8ZGV0YWlscycgLiAoIG56bV9ncm91cF9oYXMoICRpdGVtcywgJGN1cnJlbnQgKSA/ICcgb3BlbicgOiAnJyApIC4gJz48c3VtbWFyeT4nIC4gZXNjX2h0bWwoICRncm91cCApIC4gJzwvc3VtbWFyeT48dWw+JzsKCQlmb3JlYWNoICggJGl0ZW1zIGFzICRkICkgewoJCQkkaXMgICA9IHVudHJhaWxpbmdzbGFzaGl0KCAkZFsyXSApID09PSAkY3VycmVudDsKCQkJJGh0bWwgLj0gJzxsaT48YSBocmVmPSInIC4gZXNjX3VybCggaG9tZV91cmwoICRkWzJdICkgKSAuICciJyAuICggJGlzID8gJyBhcmlhLWN1cnJlbnQ9InBhZ2UiJyA6ICcnICkgLiAnPicgLiBlc2NfaHRtbCggJGRbMV0gKSAuICc8L2E+PC9saT4nOwoJCX0KCQkkaHRtbCAuPSAnPC91bD48L2RldGFpbHM+JzsKCX0KCXJldHVybiAkaHRtbCAuICc8YSBjbGFzcz0ibnptLWRlcHRuYXZfX2FsbCIgaHJlZj0iJyAuIGVzY191cmwoIGhvbWVfdXJsKCAnL2FsbC1kZXBhcnRtZW50cy8nICkgKSAuICciPlZpZXcgYWxsIGRlcGFydG1lbnRzIOKGkjwvYT48L25hdj4nOwp9ICk7CmZ1bmN0aW9uIG56bV9ncm91cF9oYXMoICRpdGVtcywgJGN1cnJlbnQgKSB7Cglmb3JlYWNoICggJGl0ZW1zIGFzICRkICkgeyBpZiAoIHVudHJhaWxpbmdzbGFzaGl0KCAkZFsyXSApID09PSAkY3VycmVudCApIHsgcmV0dXJuIHRydWU7IH0gfQoJcmV0dXJuIGZhbHNlOwp9CgovKiBIZXJvIHRhZ2xpbmUgc3RvcmVkIHBlciBwYWdlICh0YWtlbiBmcm9tIHRoZSBvbGQgc2xpZGVzaG93IGNhcHRpb25zKSAqLwphZGRfc2hvcnRjb2RlKCAnbnptX3RhZ2xpbmUnLCBmdW5jdGlvbiAoKSB7CgkkaWQgPSBnZXRfcXVlcmllZF9vYmplY3RfaWQoKTsKCSR0ICA9ICRpZCA/IGdldF9wb3N0X21ldGEoICRpZCwgJ256bV90YWdsaW5lJywgdHJ1ZSApIDogJyc7CglpZiAoICEgJHQgJiYgaXNfc2luZ3VsYXIoICdkb2N0b3InICkgKSB7ICR0ID0gZ2V0X3Bvc3RfbWV0YSggJGlkLCAnbnptX2pvYicsIHRydWUgKTsgfQoJcmV0dXJuICR0ID8gJzxwIGNsYXNzPSJuem0tcGFnZWhlcm9fX3RhZyI+JyAuIGVzY19odG1sKCAkdCApIC4gJzwvcD4nIDogJyc7Cn0gKTsKCi8qIEJyZWFkY3J1bWItc3R5bGUgZXllYnJvdyBhYm92ZSBwYWdlIHRpdGxlcyAqLwphZGRfc2hvcnRjb2RlKCAnbnptX2V5ZWJyb3cnLCBmdW5jdGlvbiAoKSB7CglpZiAoIGlzX3Npbmd1bGFyKCAnZG9jdG9yJyApICkgeyByZXR1cm4gJzxwIGNsYXNzPSJuem0tZXllYnJvdyI+PGEgaHJlZj0iJyAuIGVzY191cmwoIGhvbWVfdXJsKCAnL2RvY3RvcnMvJyApICkgLiAnIj5PdXIgRG9jdG9yczwvYT48L3A+JzsgfQoJaWYgKCBpc19zaW5ndWxhciggJ3Bvc3QnICkgKSB7IHJldHVybiAnPHAgY2xhc3M9Im56bS1leWVicm93Ij48YSBocmVmPSInIC4gZXNjX3VybCggaG9tZV91cmwoICcvc3RheS1oZWFsdGh5LycgKSApIC4gJyI+U3RheSBIZWFsdGh5PC9hPjwvcD4nOyB9CgkkaWQgICA9IGdldF9xdWVyaWVkX29iamVjdF9pZCgpOwoJJHRwbCAgPSAkaWQgPyBnZXRfcGFnZV90ZW1wbGF0ZV9zbHVnKCAkaWQgKSA6ICcnOwoJJHBhdGggPSAkaWQgPyB1bnRyYWlsaW5nc2xhc2hpdCggd3BfcGFyc2VfdXJsKCBnZXRfcGVybWFsaW5rKCAkaWQgKSwgUEhQX1VSTF9QQVRIICkgKSA6ICcnOwoJZm9yZWFjaCAoIG56bV9kZXBhcnRtZW50cygpIGFzICRncm91cCA9PiAkaXRlbXMgKSB7CgkJZm9yZWFjaCAoICRpdGVtcyBhcyAkZCApIHsKCQkJaWYgKCB1bnRyYWlsaW5nc2xhc2hpdCggJGRbMl0gKSA9PT0gJHBhdGggKSB7CgkJCQlyZXR1cm4gJzxwIGNsYXNzPSJuem0tZXllYnJvdyI+PGEgaHJlZj0iJyAuIGVzY191cmwoIGhvbWVfdXJsKCAnL2FsbC1kZXBhcnRtZW50cy8nICkgKSAuICciPkRlcGFydG1lbnRzPC9hPiA8c3Bhbj4vPC9zcGFuPiAnIC4gZXNjX2h0bWwoICRncm91cCApIC4gJzwvcD4nOwoJCQl9CgkJfQoJfQoJaWYgKCAnZGVwYXJ0bWVudCcgPT09ICR0cGwgKSB7IHJldHVybiAnPHAgY2xhc3M9Im56bS1leWVicm93Ij5EZXBhcnRtZW50czwvcD4nOyB9CglyZXR1cm4gJzxwIGNsYXNzPSJuem0tZXllYnJvdyI+Tml6YW1peWUgSG9zcGl0YWw8L3A+JzsKfSApOwoKLyogLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLQogKiBEb2N0b3JzOiBwb3N0IHR5cGUsIHRheG9ub215LCBmaWVsZHMsIHNob3J0Y29kZXMKICogLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLS0tLSAqLwpmdW5jdGlvbiBuem1fcmVnaXN0ZXJfY29udGVudF90eXBlcygpIHsKCXJlZ2lzdGVyX3Bvc3RfdHlwZSggJ2RvY3RvcicsIGFycmF5KAoJCSdsYWJlbHMnICAgICAgICA9PiBhcnJheSgKCQkJJ25hbWUnID0+ICdEb2N0b3JzJywgJ3Npbmd1bGFyX25hbWUnID0+ICdEb2N0b3InLCAnYWRkX25ld19pdGVtJyA9PiAnQWRkIE5ldyBEb2N0b3InLAoJCQknZWRpdF9pdGVtJyA9PiAnRWRpdCBEb2N0b3InLCAnYWxsX2l0ZW1zJyA9PiAnQWxsIERvY3RvcnMnLCAnbWVudV9uYW1lJyA9PiAnRG9jdG9ycycsCgkJKSwKCQkncHVibGljJyAgICAgICAgPT4gdHJ1ZSwKCQknc2hvd19pbl9yZXN0JyAgPT4gdHJ1ZSwKCQknbWVudV9pY29uJyAgICAgPT4gJ2Rhc2hpY29ucy1ncm91cHMnLAoJCSdtZW51X3Bvc2l0aW9uJyA9PiAyMSwKCQknaGFzX2FyY2hpdmUnICAgPT4gZmFsc2UsCgkJJ3Jld3JpdGUnICAgICAgID0+IGFycmF5KCAnc2x1ZycgPT4gJ2RvY3RvcicsICd3aXRoX2Zyb250JyA9PiBmYWxzZSApLAoJCSdzdXBwb3J0cycgICAgICA9PiBhcnJheSggJ3RpdGxlJywgJ2VkaXRvcicsICd0aHVtYm5haWwnLCAnZXhjZXJwdCcsICdwYWdlLWF0dHJpYnV0ZXMnICksCgkpICk7CglyZWdpc3Rlcl90YXhvbm9teSggJ2RvY3Rvcl9kZXBhcnRtZW50JywgJ2RvY3RvcicsIGFycmF5KAoJCSdsYWJlbHMnICAgICAgICAgICAgPT4gYXJyYXkoICduYW1lJyA9PiAnRGVwYXJ0bWVudHMnLCAnc2luZ3VsYXJfbmFtZScgPT4gJ0RlcGFydG1lbnQnLCAnbWVudV9uYW1lJyA9PiAnRGVwYXJ0bWVudHMnICksCgkJJ3B1YmxpYycgICAgICAgICAgICA9PiBmYWxzZSwKCQknc2hvd191aScgICAgICAgICAgID0+IHRydWUsCgkJJ3Nob3dfaW5fcmVzdCcgICAgICA9PiB0cnVlLAoJCSdzaG93X2FkbWluX2NvbHVtbicgPT4gdHJ1ZSwKCQknaGllcmFyY2hpY2FsJyAgICAgID0+IHRydWUsCgkpICk7CglyZWdpc3Rlcl9wb3N0X21ldGEoICdkb2N0b3InLCAnbnptX2pvYicsIGFycmF5KCAndHlwZScgPT4gJ3N0cmluZycsICdzaW5nbGUnID0+IHRydWUsICdzaG93X2luX3Jlc3QnID0+IHRydWUgKSApOwoJcmVnaXN0ZXJfcG9zdF9tZXRhKCAnZG9jdG9yJywgJ256bV9waG90bycsIGFycmF5KCAndHlwZScgPT4gJ3N0cmluZycsICdzaW5nbGUnID0+IHRydWUsICdzaG93X2luX3Jlc3QnID0+IHRydWUgKSApOwp9CmFkZF9hY3Rpb24oICdpbml0JywgJ256bV9yZWdpc3Rlcl9jb250ZW50X3R5cGVzJyApOwoKYWRkX2FjdGlvbiggJ2FkZF9tZXRhX2JveGVzJywgZnVuY3Rpb24gKCkgewoJYWRkX21ldGFfYm94KCAnbnptX2RvY3Rvcl9kZXRhaWxzJywgJ0RvY3RvciBkZXRhaWxzJywgZnVuY3Rpb24gKCAkcG9zdCApIHsKCQl3cF9ub25jZV9maWVsZCggJ256bV9kb2MnLCAnbnptX2RvY19ub25jZScgKTsKCQllY2hvICc8cD48bGFiZWwgZm9yPSJuem1fam9iIj48c3Ryb25nPlRpdGxlIC8gc3BlY2lhbHR5PC9zdHJvbmc+IChmb3IgZXhhbXBsZSAiQ29uc3VsdGFudCBDYXJkaW9sb2dpc3QiKTwvbGFiZWw+PGJyPic7CgkJZWNobyAnPGlucHV0IHR5cGU9InRleHQiIGlkPSJuem1fam9iIiBuYW1lPSJuem1fam9iIiBjbGFzcz0id2lkZWZhdCIgdmFsdWU9IicgLiBlc2NfYXR0ciggZ2V0X3Bvc3RfbWV0YSggJHBvc3QtPklELCAnbnptX2pvYicsIHRydWUgKSApIC4gJyI+PC9wPic7CgkJZWNobyAnPHAgY2xhc3M9ImRlc2NyaXB0aW9uIj5QaG90bzogdXNlIOKAnEZlYXR1cmVkIGltYWdl4oCdLiBEZXBhcnRtZW50OiB0aWNrIGl0IGluIHRoZSBEZXBhcnRtZW50cyBib3guIEJpb2dyYXBoeTogd3JpdGUgaXQgaW4gdGhlIG1haW4gZWRpdG9yLjwvcD4nOwoJfSwgJ2RvY3RvcicsICdub3JtYWwnLCAnaGlnaCcgKTsKfSApOwphZGRfYWN0aW9uKCAnc2F2ZV9wb3N0X2RvY3RvcicsIGZ1bmN0aW9uICggJHBvc3RfaWQgKSB7CglpZiAoICEgaXNzZXQoICRfUE9TVFsnbnptX2RvY19ub25jZSddICkgfHwgISB3cF92ZXJpZnlfbm9uY2UoICRfUE9TVFsnbnptX2RvY19ub25jZSddLCAnbnptX2RvYycgKSApIHsgcmV0dXJuOyB9CglpZiAoIGlzc2V0KCAkX1BPU1RbJ256bV9qb2InXSApICkgeyB1cGRhdGVfcG9zdF9tZXRhKCAkcG9zdF9pZCwgJ256bV9qb2InLCBzYW5pdGl6ZV90ZXh0X2ZpZWxkKCB3cF91bnNsYXNoKCAkX1BPU1RbJ256bV9qb2InXSApICkgKTsgfQp9ICk7CgovKiBLZWVwIGEgc2hvcnQgc3VtbWFyeSAoc3BlY2lhbHR5ICsgZGVwYXJ0bWVudCkgaW4gZWFjaCBkb2N0b3IncyBleGNlcnB0IHNvIHNpdGUgc2VhcmNoIGZpbmRzIGRvY3RvcnMgYnkgc3BlY2lhbHR5ICovCmZ1bmN0aW9uIG56bV9kb2N0b3Jfc3VtbWFyeSggJGlkICkgewoJJHRlcm1zID0gZ2V0X3RoZV90ZXJtcyggJGlkLCAnZG9jdG9yX2RlcGFydG1lbnQnICk7CgkkcGFydHMgPSBhcnJheV9maWx0ZXIoIGFycmF5KCBnZXRfcG9zdF9tZXRhKCAkaWQsICduem1fam9iJywgdHJ1ZSApLCAoICR0ZXJtcyAmJiAhIGlzX3dwX2Vycm9yKCAkdGVybXMgKSApID8gaW1wbG9kZSggJywgJywgd3BfbGlzdF9wbHVjayggJHRlcm1zLCAnbmFtZScgKSApIDogJycgKSApOwoJcmV0dXJuIGltcGxvZGUoICcg4oCTICcsICRwYXJ0cyApOwp9CmZ1bmN0aW9uIG56bV9yZWZyZXNoX2RvY3Rvcl9zdW1tYXJ5KCAkaWQgKSB7Cgkkc3VtID0gbnptX2RvY3Rvcl9zdW1tYXJ5KCAkaWQgKTsKCWlmICggZ2V0X3Bvc3RfZmllbGQoICdwb3N0X2V4Y2VycHQnLCAkaWQgKSAhPT0gJHN1bSApIHsKCQlyZW1vdmVfYWN0aW9uKCAnc2F2ZV9wb3N0X2RvY3RvcicsICduem1fZG9jdG9yX3N1bW1hcnlfb25fc2F2ZScsIDMwICk7CgkJd3BfdXBkYXRlX3Bvc3QoIGFycmF5KCAnSUQnID0+ICRpZCwgJ3Bvc3RfZXhjZXJwdCcgPT4gJHN1bSApICk7CgkJYWRkX2FjdGlvbiggJ3NhdmVfcG9zdF9kb2N0b3InLCAnbnptX2RvY3Rvcl9zdW1tYXJ5X29uX3NhdmUnLCAzMCApOwoJfQp9CmZ1bmN0aW9uIG56bV9kb2N0b3Jfc3VtbWFyeV9vbl9zYXZlKCAkaWQgKSB7CglpZiAoIHdwX2lzX3Bvc3RfcmV2aXNpb24oICRpZCApIHx8IHdwX2lzX3Bvc3RfYXV0b3NhdmUoICRpZCApICkgeyByZXR1cm47IH0KCW56bV9yZWZyZXNoX2RvY3Rvcl9zdW1tYXJ5KCAkaWQgKTsKfQphZGRfYWN0aW9uKCAnc2F2ZV9wb3N0X2RvY3RvcicsICduem1fZG9jdG9yX3N1bW1hcnlfb25fc2F2ZScsIDMwICk7CgpmdW5jdGlvbiBuem1fZG9jdG9yX3Bob3RvKCAkaWQsICRzaXplID0gJ256bS1kb2N0b3InICkgewoJJHVybCA9IGdldF9wb3N0X21ldGEoICRpZCwgJ256bV9waG90bycsIHRydWUgKTsKCWlmICggJHVybCAmJiAhIGhhc19wb3N0X3RodW1ibmFpbCggJGlkICkgKSB7CgkJcmV0dXJuICc8aW1nIHNyYz0iJyAuIGVzY191cmwoICR1cmwgKSAuICciIGFsdD0iJyAuIGVzY19hdHRyKCBnZXRfdGhlX3RpdGxlKCAkaWQgKSApIC4gJyIgbG9hZGluZz0ibGF6eSIgb25lcnJvcj0idGhpcy5yZW1vdmUoKSI+JzsKCX0KCWlmICggaGFzX3Bvc3RfdGh1bWJuYWlsKCAkaWQgKSApIHsKCQlyZXR1cm4gZ2V0X3RoZV9wb3N0X3RodW1ibmFpbCggJGlkLCAkc2l6ZSwgYXJyYXkoICdsb2FkaW5nJyA9PiAnbGF6eScsICdhbHQnID0+IGdldF90aGVfdGl0bGUoICRpZCApICkgKTsKCX0KCSR1cmwgPSBnZXRfcG9zdF9tZXRhKCAkaWQsICduem1fcGhvdG8nLCB0cnVlICk7CglpZiAoICR1cmwgKSB7IHJldHVybiAnPGltZyBzcmM9IicgLiBlc2NfdXJsKCAkdXJsICkgLiAnIiBhbHQ9IicgLiBlc2NfYXR0ciggZ2V0X3RoZV90aXRsZSggJGlkICkgKSAuICciIGxvYWRpbmc9ImxhenkiPic7IH0KCXJldHVybiAnPHNwYW4gY2xhc3M9Im56bS1kb2NfX3BsYWNlaG9sZGVyIiBhcmlhLWhpZGRlbj0idHJ1ZSI+PHN2ZyB2aWV3Qm94PSIwIDAgMjQgMjQiPjxjaXJjbGUgY3g9IjEyIiBjeT0iOCIgcj0iNCIvPjxwYXRoIGQ9Ik00IDIxYTggOCAwIDAgMSAxNiAwIi8+PC9zdmc+PC9zcGFuPic7Cn0KCmZ1bmN0aW9uIG56bV9kb2N0b3JfY2FyZCggJHAgKSB7CgkkdGVybXMgPSBnZXRfdGhlX3Rlcm1zKCAkcC0+SUQsICdkb2N0b3JfZGVwYXJ0bWVudCcgKTsKCSRzbHVncyA9ICR0ZXJtcyAmJiAhIGlzX3dwX2Vycm9yKCAkdGVybXMgKSA/IHdwX2xpc3RfcGx1Y2soICR0ZXJtcywgJ3NsdWcnICkgOiBhcnJheSgpOwoJJG5hbWVzID0gJHRlcm1zICYmICEgaXNfd3BfZXJyb3IoICR0ZXJtcyApID8gd3BfbGlzdF9wbHVjayggJHRlcm1zLCAnbmFtZScgKSA6IGFycmF5KCk7Cgkkam9iICAgPSBnZXRfcG9zdF9tZXRhKCAkcC0+SUQsICduem1fam9iJywgdHJ1ZSApOwoJJHMgICAgID0gc3RydG9sb3dlciggJHAtPnBvc3RfdGl0bGUgLiAnICcgLiAkam9iIC4gJyAnIC4gaW1wbG9kZSggJyAnLCAkbmFtZXMgKSApOwoJcmV0dXJuICc8YSBjbGFzcz0ibnptLWRvYyIgaHJlZj0iJyAuIGVzY191cmwoIGdldF9wZXJtYWxpbmsoICRwICkgKSAuICciIGRhdGEtZGVwdD0iJyAuIGVzY19hdHRyKCBpbXBsb2RlKCAnICcsICRzbHVncyApICkgLiAnIiBkYXRhLXNlYXJjaD0iJyAuIGVzY19hdHRyKCAkcyApIC4gJyI+JwoJCS4gJzxzcGFuIGNsYXNzPSJuem0tZG9jX19waG90byI+JyAuIG56bV9kb2N0b3JfcGhvdG8oICRwLT5JRCApIC4gJzwvc3Bhbj4nCgkJLiAnPHNwYW4gY2xhc3M9Im56bS1kb2NfX2JvZHkiPjxzdHJvbmc+JyAuIGVzY19odG1sKCAkcC0+cG9zdF90aXRsZSApIC4gJzwvc3Ryb25nPicKCQkuICggJGpvYiA/ICc8c3BhbiBjbGFzcz0ibnptLWRvY19fam9iIj4nIC4gZXNjX2h0bWwoICRqb2IgKSAuICc8L3NwYW4+JyA6ICcnICkKCQkuICggJG5hbWVzID8gJzxzcGFuIGNsYXNzPSJuem0tZG9jX19kZXB0Ij4nIC4gZXNjX2h0bWwoIGltcGxvZGUoICcsICcsICRuYW1lcyApICkgLiAnPC9zcGFuPicgOiAnJyApCgkJLiAnPC9zcGFuPjwvYT4nOwp9CgovKiBbbnptX2RvY3RvcnMgZGVwYXJ0bWVudD0iYXV0b3xzbHVnIiBsaW1pdD0iMCIgZmlsdGVyPSIwIiBoZWFkaW5nPSIxIl0gKi8KYWRkX3Nob3J0Y29kZSggJ256bV9kb2N0b3JzJywgZnVuY3Rpb24gKCAkYXR0cyApIHsKCSRhID0gc2hvcnRjb2RlX2F0dHMoIGFycmF5KCAnZGVwYXJ0bWVudCcgPT4gJycsICdsaW1pdCcgPT4gMCwgJ2ZpbHRlcicgPT4gJzAnLCAnaGVhZGluZycgPT4gJzAnICksICRhdHRzICk7CgkkYXJncyA9IGFycmF5KCAncG9zdF90eXBlJyA9PiAnZG9jdG9yJywgJ3Bvc3Rfc3RhdHVzJyA9PiAncHVibGlzaCcsICdwb3N0c19wZXJfcGFnZScgPT4gJGFbJ2xpbWl0J10gPyAoaW50KSAkYVsnbGltaXQnXSA6IC0xLCAnb3JkZXJieScgPT4gYXJyYXkoICdtZW51X29yZGVyJyA9PiAnQVNDJywgJ3RpdGxlJyA9PiAnQVNDJyApICk7CgkkZGVwdCA9ICRhWydkZXBhcnRtZW50J107CglpZiAoICdhdXRvJyA9PT0gJGRlcHQgKSB7CgkJJG9iaiAgPSBnZXRfcXVlcmllZF9vYmplY3QoKTsKCQkkZGVwdCA9ICggJG9iaiBpbnN0YW5jZW9mIFdQX1Bvc3QgKSA/ICRvYmotPnBvc3RfbmFtZSA6ICcnOwoJCWlmICggISAkZGVwdCB8fCAhIHRlcm1fZXhpc3RzKCAkZGVwdCwgJ2RvY3Rvcl9kZXBhcnRtZW50JyApICkgeyByZXR1cm4gJyc7IH0KCX0KCWlmICggJGRlcHQgKSB7CgkJJGFyZ3NbJ3RheF9xdWVyeSddID0gYXJyYXkoIGFycmF5KCAndGF4b25vbXknID0+ICdkb2N0b3JfZGVwYXJ0bWVudCcsICdmaWVsZCcgPT4gJ3NsdWcnLCAndGVybXMnID0+ICRkZXB0ICkgKTsKCX0KCSRkb2NzID0gZ2V0X3Bvc3RzKCAkYXJncyApOwoJaWYgKCAhICRkb2NzICkgewoJCXJldHVybiAnMScgPT09ICRhWydmaWx0ZXInXSA/ICc8cCBjbGFzcz0ibnptLWRvYy1lbXB0eS1hbGwiPk91ciBkb2N0b3IgcHJvZmlsZXMgYXJlIGJlaW5nIHVwZGF0ZWQuIFBsZWFzZSBjYWxsIDxhIGhyZWY9InRlbDorMjM0ODA1NjMzOTQ0NCI+JyAuIE5aTV9IT1RMSU5FIC4gJzwvYT4gdG8gYm9vayB3aXRoIGEgc3BlY2lhbGlzdC48L3A+JyA6ICcnOwoJfQoJJGh0bWwgPSAnPGRpdiBjbGFzcz0ibnptLWRvY3RvcnMiIGRhdGEtbnptLWRvY3RvcnM+JzsKCWlmICggJzEnID09PSAkYVsnaGVhZGluZyddICkgewoJCSR0ID0gZ2V0X3Rlcm1fYnkoICdzbHVnJywgJGRlcHQsICdkb2N0b3JfZGVwYXJ0bWVudCcgKTsKCQkkaHRtbCAuPSAnPGgyIGNsYXNzPSJuem0tZG9jdG9yc19fdGl0bGUiPk1lZXQgb3VyICcgLiBlc2NfaHRtbCggJHQgPyAkdC0+bmFtZSA6ICcnICkgLiAnIHNwZWNpYWxpc3RzPC9oMj4nOwoJfQoJaWYgKCAnMScgPT09ICRhWydmaWx0ZXInXSApIHsKCQkkdGVybXMgPSBnZXRfdGVybXMoIGFycmF5KCAndGF4b25vbXknID0+ICdkb2N0b3JfZGVwYXJ0bWVudCcsICdoaWRlX2VtcHR5JyA9PiB0cnVlICkgKTsKCQkkaHRtbCAuPSAnPGRpdiBjbGFzcz0ibnptLWRvYy10b29scyI+PGlucHV0IGNsYXNzPSJuem0tZG9jLXNlYXJjaCIgdHlwZT0ic2VhcmNoIiBwbGFjZWhvbGRlcj0iU2VhcmNoIGJ5IG5hbWUgb3Igc3BlY2lhbHR54oCmIiBhcmlhLWxhYmVsPSJTZWFyY2ggZG9jdG9ycyI+PGRpdiBjbGFzcz0ibnptLWNoaXBzIj48YnV0dG9uIHR5cGU9ImJ1dHRvbiIgY2xhc3M9Im56bS1jaGlwIGlzLWFjdGl2ZSIgZGF0YS1kZXB0PSIiPkFsbDwvYnV0dG9uPic7CgkJZm9yZWFjaCAoICR0ZXJtcyBhcyAkdCApIHsKCQkJJGh0bWwgLj0gJzxidXR0b24gdHlwZT0iYnV0dG9uIiBjbGFzcz0ibnptLWNoaXAiIGRhdGEtZGVwdD0iJyAuIGVzY19hdHRyKCAkdC0+c2x1ZyApIC4gJyI+JyAuIGVzY19odG1sKCAkdC0+bmFtZSApIC4gJzwvYnV0dG9uPic7CgkJfQoJCSRodG1sIC49ICc8L2Rpdj48L2Rpdj4nOwoJfQoJJGh0bWwgLj0gJzxkaXYgY2xhc3M9Im56bS1kb2MtZ3JpZCI+JzsKCWZvcmVhY2ggKCAkZG9jcyBhcyAkcCApIHsgJGh0bWwgLj0gbnptX2RvY3Rvcl9jYXJkKCAkcCApOyB9CgkkaHRtbCAuPSAnPC9kaXY+PHAgY2xhc3M9Im56bS1kb2MtZW1wdHkiIGhpZGRlbj5ObyBkb2N0b3JzIG1hdGNoIHlvdXIgc2VhcmNoLjwvcD48L2Rpdj4nOwoJcmV0dXJuICRodG1sOwp9ICk7CgovKiBEb2N0b3IgZGV0YWlscyBvbiBzaW5nbGUgZG9jdG9yIHBhZ2VzICovCmFkZF9zaG9ydGNvZGUoICduem1fZG9jdG9yX21ldGEnLCBmdW5jdGlvbiAoKSB7CgkkaWQgPSBnZXRfdGhlX0lEKCk7CglpZiAoICEgJGlkICkgeyByZXR1cm4gJyc7IH0KCSR0ZXJtcyA9IGdldF90aGVfdGVybXMoICRpZCwgJ2RvY3Rvcl9kZXBhcnRtZW50JyApOwoJJGh0bWwgID0gJzxkaXYgY2xhc3M9Im56bS1kb2NtZXRhIj48ZGl2IGNsYXNzPSJuem0tZG9jbWV0YV9fcGhvdG8iPicgLiBuem1fZG9jdG9yX3Bob3RvKCAkaWQgKSAuICc8L2Rpdj48ZGl2IGNsYXNzPSJuem0tZG9jbWV0YV9faW5mbyI+JzsKCWlmICggJHRlcm1zICYmICEgaXNfd3BfZXJyb3IoICR0ZXJtcyApICkgewoJCSRmbGF0ID0gbnptX2RlcGFydG1lbnRfZmxhdCgpOwoJCWZvcmVhY2ggKCAkdGVybXMgYXMgJHQgKSB7CgkJCSR1cmwgICA9IGlzc2V0KCAkZmxhdFsgJHQtPnNsdWcgXSApID8gaG9tZV91cmwoICRmbGF0WyAkdC0+c2x1ZyBdWzJdICkgOiBob21lX3VybCggJy9hbGwtZGVwYXJ0bWVudHMvJyApOwoJCQkkaHRtbCAuPSAnPGEgY2xhc3M9Im56bS1waWxsIiBocmVmPSInIC4gZXNjX3VybCggJHVybCApIC4gJyI+JyAuIGVzY19odG1sKCAkdC0+bmFtZSApIC4gJzwvYT4gJzsKCQl9Cgl9CgkkaHRtbCAuPSAnPGRpdiBjbGFzcz0ibnptLWRvY21ldGFfX2N0YSI+PGEgY2xhc3M9Im56bS1idG4iIGhyZWY9IicgLiBlc2NfdXJsKCBOWk1fV0hBVFNBUFAgKSAuICciPkJvb2sgYW4gYXBwb2ludG1lbnQ8L2E+PGEgY2xhc3M9Im56bS1idG4gbnptLWJ0bi0tZ2hvc3QiIGhyZWY9InRlbDorMjM0ODA1NjMzOTQ0NCI+Q2FsbCAnIC4gTlpNX0hPVExJTkUgLiAnPC9hPjwvZGl2PjwvZGl2PjwvZGl2Pic7CglyZXR1cm4gJGh0bWw7Cn0gKTsKCi8qIERvY3RvciBwYWdlIHBpZWNlczogcGhvdG8gY29sdW1uLCBhbmQgZGVwYXJ0bWVudCBwaWxscyArIGJvb2tpbmcgYnV0dG9ucyAqLwphZGRfc2hvcnRjb2RlKCAnbnptX2RvY3Rvcl9waG90bycsIGZ1bmN0aW9uICgpIHsKCSRpZCA9IGdldF90aGVfSUQoKTsKCXJldHVybiAkaWQgPyAnPGRpdiBjbGFzcz0ibnptLWRvY21ldGFfX3Bob3RvIj4nIC4gbnptX2RvY3Rvcl9waG90byggJGlkICkgLiAnPC9kaXY+JyA6ICcnOwp9ICk7CmFkZF9zaG9ydGNvZGUoICduem1fZG9jdG9yX2FjdGlvbnMnLCBmdW5jdGlvbiAoKSB7CgkkaWQgPSBnZXRfdGhlX0lEKCk7CglpZiAoICEgJGlkICkgeyByZXR1cm4gJyc7IH0KCSR0ZXJtcyA9IGdldF90aGVfdGVybXMoICRpZCwgJ2RvY3Rvcl9kZXBhcnRtZW50JyApOwoJJGh0bWwgID0gJzxkaXYgY2xhc3M9Im56bS1kb2NhY3Rpb25zIj4nOwoJaWYgKCAkdGVybXMgJiYgISBpc193cF9lcnJvciggJHRlcm1zICkgKSB7CgkJJGZsYXQgPSBuem1fZGVwYXJ0bWVudF9mbGF0KCk7CgkJJGh0bWwgLj0gJzxkaXYgY2xhc3M9Im56bS1kb2NhY3Rpb25zX19waWxscyI+JzsKCQlmb3JlYWNoICggJHRlcm1zIGFzICR0ICkgewoJCQkkdXJsICAgPSBpc3NldCggJGZsYXRbICR0LT5zbHVnIF0gKSA/IGhvbWVfdXJsKCAkZmxhdFsgJHQtPnNsdWcgXVsyXSApIDogaG9tZV91cmwoICcvZG9jdG9ycy8/ZGVwYXJ0bWVudD0nIC4gJHQtPnNsdWcgKTsKCQkJJGh0bWwgLj0gJzxhIGNsYXNzPSJuem0tcGlsbCIgaHJlZj0iJyAuIGVzY191cmwoICR1cmwgKSAuICciPicgLiBlc2NfaHRtbCggJHQtPm5hbWUgKSAuICc8L2E+JzsKCQl9CgkJJGh0bWwgLj0gJzwvZGl2Pic7Cgl9CgkkaHRtbCAuPSAnPGRpdiBjbGFzcz0ibnptLWRvY21ldGFfX2N0YSI+PGEgY2xhc3M9Im56bS1idG4iIGhyZWY9IicgLiBlc2NfdXJsKCBOWk1fV0hBVFNBUFAgKSAuICciPkJvb2sgYW4gYXBwb2ludG1lbnQ8L2E+PGEgY2xhc3M9Im56bS1idG4gbnptLWJ0bi0tZ2hvc3QiIGhyZWY9InRlbDorMjM0ODA1NjMzOTQ0NCI+Q2FsbCAnIC4gTlpNX0hPVExJTkUgLiAnPC9hPjwvZGl2PjwvZGl2Pic7CglyZXR1cm4gJGh0bWw7Cn0gKTsKCi8qIFNtYWxsIGhlbHBlcjogY3VycmVudCB5ZWFyICovCmFkZF9zaG9ydGNvZGUoICduem1feWVhcicsIGZ1bmN0aW9uICgpIHsgcmV0dXJuIGdtZGF0ZSggJ1knICk7IH0gKTsKCi8qIE1ha2Ugc3VyZSBzaG9ydGNvZGVzIGluc2lkZSB0ZW1wbGF0ZS1wYXJ0IEhUTUwgYmxvY2tzIGFyZSBwcm9jZXNzZWQgKi8KYWRkX2ZpbHRlciggJ3JlbmRlcl9ibG9ja19jb3JlL2h0bWwnLCAnZG9fc2hvcnRjb2RlJyApOwo=',
'inc/departments.php' => 'PD9waHAKLyogRGVwYXJ0bWVudCBsaXN0IHVzZWQgYnkgbWVudXMsIGdyaWRzIGFuZCBzaWRlYmFycy4gW3NsdWcsIG5hbWUsIHVybCwgaWNvbiwgc2hvcnQgZGVzY3JpcHRpb25dICovCiR1ID0gJy93cC1jb250ZW50L3VwbG9hZHMvMjAyNS8xMS8nOwpyZXR1cm4gYXJyYXkoCgkJJ1N1cmdpY2FsJyA9PiBhcnJheSgKCQkJYXJyYXkoICdnZW5lcmFsLXN1cmdlcnknLCAnR2VuZXJhbCBTdXJnZXJ5JywgJy9nZW5lcmFsLXN1cmdlcnkvJywgJHUgLiAnR2VuZXJhbC1TdXJnZXJ5LmF2aWYnLCAnRWxlY3RpdmUgYW5kIGVtZXJnZW5jeSBzdXJnZXJ5IHdpdGggbW9kZXJuIHRlY2huaXF1ZXMuJyApLAoJCQlhcnJheSggJ2NhcmRpb3Zhc2N1bGFyLXN1cmdlcnknLCAnQ2FyZGlvdmFzY3VsYXIgU3VyZ2VyeScsICcvY2FyZGlvdmFzY3VsYXItc3VyZ2VyeS8nLCAkdSAuICdDYXJkaW92YXNjdWxhci1TdXJnZXJ5LmF2aWYnLCAnU3VyZ2VyeSBvZiB0aGUgaGVhcnQgYW5kIG1ham9yIGJsb29kIHZlc3NlbHMuJyApLAoJCQlhcnJheSggJ25ldXJvc3VyZ2VyeScsICdOZXVyb3N1cmdlcnknLCAnL25ldXJvc3VyZ2VyeS8nLCAkdSAuICdOZXVyb3N1cmdleS5hdmlmJywgJ1N1cmdpY2FsIGNhcmUgb2YgdGhlIGJyYWluLCBzcGluZSBhbmQgbmVydmVzLicgKSwKCQkJYXJyYXkoICdvcnRob3BhZWRpY3MtdHJhdW1hdG9sb2d5JywgJ09ydGhvcGFlZGljcyAmIFRyYXVtYXRvbG9neScsICcvb3J0aG9wYWVkaWNzLXRyYXVtYXRvbG9neS8nLCAkdSAuICdPcnRob3BhZWRpYy1TdXJnZXJ5LmF2aWYnLCAnQm9uZXMsIGpvaW50cywgaW5qdXJpZXMgYW5kIGZyYWN0dXJlcy4nICksCgkJCWFycmF5KCAndXJvbG9neScsICdVcm9sb2d5JywgJy91cm9sb2d5LycsICR1IC4gJ1Vyb2xvZ3kuYXZpZicsICdLaWRuZXlzLCB1cmluYXJ5IHRyYWN0IGFuZCBtYWxlIGhlYWx0aC4nICksCgkJCWFycmF5KCAncGVkaWF0cmljLXN1cmdlcnknLCAnUGVkaWF0cmljIFN1cmdlcnknLCAnL3N1cmdpY2FsLWRlcGFydG1lbnRzL3BlZGlhdHJpYy1zdXJnZXJ5LycsICR1IC4gJ3BlZGlhdHJpYy1zdXJnZXJ5LmF2aWYnLCAnU3VyZ2ljYWwgY2FyZSBmb3IgYmFiaWVzIGFuZCBjaGlsZHJlbi4nICksCgkJCWFycmF5KCAnYW5hZXN0aGVzaW9sb2d5JywgJ0FuYWVzdGhlc2lvbG9neScsICcvYW5hZXN0aGVzaW9sb2d5LycsICR1IC4gJ2FuYWVzdGhlc2lvbG9neS5hdmlmJywgJ1NhZmUgYW5hZXN0aGVzaWEgYW5kIHBhaW4gbWFuYWdlbWVudC4nICksCgkJKSwKCQknSW50ZXJuYWwgTWVkaWNpbmUnID0+IGFycmF5KAoJCQlhcnJheSggJ2ludGVybmFsLW1lZGljaW5lJywgJ0ludGVybmFsIE1lZGljaW5lJywgJy9pbnRlcm5hbC1tZWRpY2luZS8nLCAkdSAuICdpbnRlcm5hbC1tZWRpY2luZS5hdmlmJywgJ0RpYWdub3NpcyBhbmQgY2FyZSBvZiBhZHVsdCBpbGxuZXNzZXMuJyApLAoJCQlhcnJheSggJ2NhcmRpb2xvZ3knLCAnQ2FyZGlvbG9neScsICcvY2FyZGlvbG9neS8nLCAkdSAuICdDYXJkaW9sb2d5LmF2aWYnLCAnSGVhcnQgY2FyZSwgZGlhZ25vc3RpY3MgYW5kIGludGVydmVudGlvbnMuJyApLAoJCQlhcnJheSggJ2dhc3Ryb2VudGVyb2xvZ3knLCAnR2FzdHJvZW50ZXJvbG9neSAmIEhlcGF0b2xvZ3knLCAnL2dhc3Ryb2VudGVyb2xvZ3kvJywgJHUgLiAnR2FzdHJvZW50ZXJvbG9neS5hdmlmJywgJ0RpZ2VzdGl2ZSBzeXN0ZW0gYW5kIGxpdmVyIGNhcmUuJyApLAoJCQlhcnJheSggJ25lcGhyb2xvZ3knLCAnTmVwaHJvbG9neScsICcvbmVwaHJvbG9neS8nLCAnL3dwLWNvbnRlbnQvdXBsb2Fkcy8yMDI1LzEyL05lcGhyb2xvZ3kuYXZpZicsICdLaWRuZXkgY2FyZSBhbmQgZGlhbHlzaXMuJyApLAoJCQlhcnJheSggJ25ldXJvbG9neScsICdOZXVyb2xvZ3knLCAnL25ldXJvbG9neS8nLCAkdSAuICdOZXVyb2xvZ3kuYXZpZicsICdCcmFpbiBhbmQgbmVydm91cyBzeXN0ZW0gY29uZGl0aW9ucy4nICksCgkJCWFycmF5KCAncHVsbW9ub2xvZ3knLCAnUHVsbW9ub2xvZ3knLCAnL3B1bG1vbm9sb2d5LycsICR1IC4gJ3B1bG1vbm9sb2d5LmF2aWYnLCAnTHVuZ3MgYW5kIGJyZWF0aGluZyBkaXNvcmRlcnMuJyApLAoJCQlhcnJheSggJ2hlbWF0b2xvZ3ktb25jb2xvZ3knLCAnSGVtYXRvbG9neSAmIE9uY29sb2d5JywgJy9pbnRlcm5hbC1icmFuY2hlcy9oZW1hdG9sb2d5LW9uY29sb2d5LycsICR1IC4gJ2hlbWF0b2xvZ3kuYXZpZicsICdCbG9vZCBkaXNvcmRlcnMgYW5kIGNhbmNlciBjYXJlLicgKSwKCQkJYXJyYXkoICdvbmNvbG9neScsICdPbmNvbG9neScsICcvaW50ZXJuYWwtYnJhbmNoZXMvb25jb2xvZ3kvJywgJHUgLiAnb25jb2xvZ3kuYXZpZicsICdDb21wcmVoZW5zaXZlIGNhbmNlciB0cmVhdG1lbnQuJyApLAoJCSksCgkJJ1dvbWVuICYgQ2hpbGRyZW4nID0+IGFycmF5KAoJCQlhcnJheSggJ29ic3RldHJpY3MtZ3luYWVjb2xvZ3knLCAnT2JzdGV0cmljcyAmIEd5bmFlY29sb2d5JywgJy9vYnN0ZXRyaWNzLWd5bmFlY29sb2d5LycsICR1IC4gJ09ic3RldHJpY3MtR3luYWVjb2xvZ3kuYXZpZicsICdQcmVnbmFuY3ksIGJpcnRoIGFuZCB3b21lbuKAmXMgaGVhbHRoLicgKSwKCQkJYXJyYXkoICdwZWRpYXRyaWNzJywgJ1BlZGlhdHJpY3MnLCAnL3BlZGlhdHJpY3MvJywgJHUgLiAnUGVkaWF0cmljcy5hdmlmJywgJ0hlYWx0aCBjYXJlIGZvciBpbmZhbnRzLCBjaGlsZHJlbiBhbmQgdGVlbnMuJyApLAoJCSksCgkJJ1NwZWNpYWxpc3QgQ2xpbmljcycgPT4gYXJyYXkoCgkJCWFycmF5KCAnZW50JywgJ0VOVCAoRWFyLCBOb3NlICYgVGhyb2F0KScsICcvZW50LycsICR1IC4gJ2VudF9uZWNrX3N1cmdlcnkuYXZpZicsICdFYXIsIG5vc2UsIHRocm9hdCwgaGVhZCBhbmQgbmVjay4nICksCgkJCWFycmF5KCAnb3BodGhhbG1vbG9neS1leWUtY2xpbmljJywgJ09waHRoYWxtb2xvZ3kg4oCTIEV5ZSBDbGluaWMnLCAnL29waHRoYWxtb2xvZ3ktZXllLWNsaW5pYy8nLCAkdSAuICdFeWUtRGVwYXJ0bWVudC5hdmlmJywgJ0V5ZSBleGFtaW5hdGlvbnMsIHRyZWF0bWVudCBhbmQgc3VyZ2VyeS4nICksCgkJCWFycmF5KCAnZGVudGlzdHJ5JywgJ0RlbnRpc3RyeScsICcvZGVudGlzdHJ5LycsICR1IC4gJ2RlbnRhbC5hdmlmJywgJ0RlbnRhbCBjYXJlIGZvciB0aGUgd2hvbGUgZmFtaWx5LicgKSwKCQkJYXJyYXkoICdkZXJtYXRvbG9neScsICdEZXJtYXRvbG9neScsICcvZGVybWF0b2xvZ3kvJywgJHUgLiAnZGVybWF0b2xvZ3kuYXZpZicsICdTa2luLCBoYWlyIGFuZCBuYWlsIGNvbmRpdGlvbnMuJyApLAoJCQlhcnJheSggJ2RpZXRpdGlhbi1zZXJ2aWNlcycsICdEaWV0aXRpYW4gU2VydmljZXMnLCAnL2ludGVybmFsLWJyYW5jaGVzL2RpZXRpdGlhbi1zZXJ2aWNlcy8nLCAkdSAuICdkaWV0aXRpYW4uYXZpZicsICdOdXRyaXRpb24gYWR2aWNlIGFuZCBkaWV0IHBsYW5uaW5nLicgKSwKCQkpLAoJCSdEaWFnbm9zdGljcyAmIFVuaXRzJyA9PiBhcnJheSgKCQkJYXJyYXkoICdyYWRpb2xvZ3knLCAnUmFkaW9sb2d5JywgJy91bml0cy9yYWRpb2xvZ3kvJywgJHUgLiAnUmFkaW9sb2d5LmF2aWYnLCAnSW1hZ2luZyBhbmQgZGlhZ25vc3RpYyByYWRpb2xvZ3kuJyApLAoJCQlhcnJheSggJ2xhYm9yYXRvcnknLCAnTGFib3JhdG9yeScsICcvbGFib3JhdG9yeS8nLCAnJywgJ0FjY3VyYXRlIGxhYm9yYXRvcnkgdGVzdGluZy4nICksCgkJCWFycmF5KCAnY2F0aC1sYWItMicsICdDYXRoIExhYicsICcvY2F0aC1sYWItMi8nLCAnJywgJ0NhdGhldGVyaXNhdGlvbiBsYWJvcmF0b3J5LicgKSwKCQkJYXJyYXkoICdvcGVyYXRpbmctdGhlYXRyZXMnLCAnT3BlcmF0aW5nIFRoZWF0cmVzJywgJy9vcGVyYXRpbmctdGhlYXRyZXMvJywgJycsICdNb2Rlcm4gb3BlcmF0aW5nIHRoZWF0cmVzLicgKSwKCQkJYXJyYXkoICdlbWVyZ2VuY3ktc2VydmljZXMnLCAnRW1lcmdlbmN5IFNlcnZpY2VzJywgJy9lbWVyZ2VuY3ktc2VydmljZXMvJywgJycsICdFbWVyZ2VuY3kgY2FyZSB3aGVuIHlvdSBuZWVkIGl0LicgKSwKCQkJYXJyYXkoICdsYWJvci1kZWxpdmVyeS1yb29tcycsICdMYWJvdXIgJiBEZWxpdmVyeSBSb29tcycsICcvbGFib3ItZGVsaXZlcnktcm9vbXMvJywgJycsICdDb21mb3J0YWJsZSwgc2FmZSBjaGlsZGJpcnRoLicgKSwKCQkJYXJyYXkoICdwaGFybWFjeScsICdQaGFybWFjeScsICcvcGhhcm1hY3kvJywgJycsICdJbi1ob3NwaXRhbCBwaGFybWFjeSBzZXJ2aWNlcy4nICksCgkJCWFycmF5KCAncGh5c2lvdGhlcmFweScsICdQaHlzaW90aGVyYXB5JywgJy9waHlzaW90aGVyYXB5LycsICcnLCAnUmVoYWJpbGl0YXRpb24gYW5kIHBoeXNpb3RoZXJhcHkuJyApLAoJCQlhcnJheSggJ2NoZWNrdXAnLCAnQ2hlY2stdXAgVW5pdCcsICcvY2hlY2t1cC8nLCAnJywgJ0hlYWx0aCBjaGVjay11cCBwYWNrYWdlcy4nICksCgkJKSwKCSk7Cg==',
'parts/department-sidebar.html' => 'PCEtLSB3cDpncm91cCB7ImNsYXNzTmFtZSI6Im56bS1hc2lkZSIsImxheW91dCI6eyJ0eXBlIjoiZGVmYXVsdCJ9fSAtLT4KPGRpdiBjbGFzcz0id3AtYmxvY2stZ3JvdXAgbnptLWFzaWRlIj48IS0tIHdwOmh0bWwgLS0+CjxkaXYgY2xhc3M9Im56bS1hc2lkZV9fY2FyZCBuem0tYXNpZGVfX2NhcmQtLWRhcmsiPjxoMz5Cb29rIGFuIGFwcG9pbnRtZW50PC9oMz48cD5UYWxrIHRvIG91ciBwYXRpZW50IHRlYW0gb24gV2hhdHNBcHAgb3IgY2FsbCB1cyDigJMgd2Ugd2lsbCBtYXRjaCB5b3Ugd2l0aCB0aGUgcmlnaHQgc3BlY2lhbGlzdC48L3A+PGEgY2xhc3M9Im56bS1idG4gbnptLWJ0bi0td2EiIGhyZWY9Imh0dHBzOi8vYXBpLndoYXRzYXBwLmNvbS9zZW5kP3Bob25lPTIzNDgwNTYzMzk0NDQiPldoYXRzQXBwIHVzPC9hPjxhIGNsYXNzPSJuem0tYnRuIG56bS1idG4tLWdob3N0IiBocmVmPSJ0ZWw6KzIzNDgwNTYzMzk0NDQiPisyMzQgODA1IDYzMyA5NDQ0PC9hPjwvZGl2Pgo8IS0tIC93cDpodG1sIC0tPgoKPCEtLSB3cDpncm91cCB7ImNsYXNzTmFtZSI6Im56bS1hc2lkZV9fY2FyZCIsImxheW91dCI6eyJ0eXBlIjoiZGVmYXVsdCJ9fSAtLT4KPGRpdiBjbGFzcz0id3AtYmxvY2stZ3JvdXAgbnptLWFzaWRlX19jYXJkIj48IS0tIHdwOmhlYWRpbmcgeyJsZXZlbCI6M30gLS0+CjxoMyBjbGFzcz0id3AtYmxvY2staGVhZGluZyI+RGVwYXJ0bWVudHM8L2gzPgo8IS0tIC93cDpoZWFkaW5nIC0tPgoKPCEtLSB3cDpzaG9ydGNvZGUgLS0+Cltuem1fZGVwdF9uYXZdCjwhLS0gL3dwOnNob3J0Y29kZSAtLT48L2Rpdj4KPCEtLSAvd3A6Z3JvdXAgLS0+PC9kaXY+CjwhLS0gL3dwOmdyb3VwIC0tPgo=',
'parts/footer.html' => 'PCEtLSB3cDpncm91cCB7InRhZ05hbWUiOiJmb290ZXIiLCJjbGFzc05hbWUiOiJuem0tZm9vdGVyIiwic3R5bGUiOnsic3BhY2luZyI6eyJwYWRkaW5nIjp7InRvcCI6InZhcjpwcmVzZXR8c3BhY2luZ3w2MCIsImJvdHRvbSI6IjAifX19LCJsYXlvdXQiOnsidHlwZSI6ImNvbnN0cmFpbmVkIiwiY29udGVudFNpemUiOiIxMjAwcHgifX0gLS0+Cjxmb290ZXIgY2xhc3M9IndwLWJsb2NrLWdyb3VwIG56bS1mb290ZXIiIHN0eWxlPSJwYWRkaW5nLXRvcDp2YXIoLS13cC0tcHJlc2V0LS1zcGFjaW5nLS02MCk7cGFkZGluZy1ib3R0b206MCI+PCEtLSB3cDpjb2x1bW5zIHsic3R5bGUiOnsic3BhY2luZyI6eyJibG9ja0dhcCI6eyJsZWZ0IjoiM3JlbSIsInRvcCI6IjIuNXJlbSJ9fX19IC0tPgo8ZGl2IGNsYXNzPSJ3cC1ibG9jay1jb2x1bW5zIj48IS0tIHdwOmNvbHVtbiB7IndpZHRoIjoiMzQlIn0gLS0+CjxkaXYgY2xhc3M9IndwLWJsb2NrLWNvbHVtbiIgc3R5bGU9ImZsZXgtYmFzaXM6MzQlIj48IS0tIHdwOmh0bWwgLS0+CjxhIGNsYXNzPSJuem0tZm9vdGVyX19sb2dvIiBocmVmPSIvIj48aW1nIHNyYz0iL3dwLWNvbnRlbnQvdGhlbWVzL25pemFtaXllL2Fzc2V0cy9sb2dvLXdoaXRlLnN2ZyIgYWx0PSJOaXphbWl5ZSBIb3NwaXRhbCIgd2lkdGg9IjE5MCIgaGVpZ2h0PSI3MiI+PC9hPgo8cCBzdHlsZT0ibWFyZ2luLXRvcDoxLjI1cmVtO21heC13aWR0aDozNGNoIj5BIG1vZGVybiwgbXVsdGktc3BlY2lhbHR5IGhvc3BpdGFsIGluIEFidWphLCBwYXJ0IG9mIHRoZSBOaXphbWl5ZSBHcm91cCBvZiBIb3NwaXRhbHMg4oCTIGNhcmluZyBmb3IgcGF0aWVudHMgYWNyb3NzIE5pZ2VyaWEgYW5kIGJleW9uZC48L3A+CjxkaXYgY2xhc3M9Im56bS1zb2NpYWwiPgo8YSBocmVmPSJodHRwczovL3d3dy5mYWNlYm9vay5jb20vTml6YW1peWVIb3NwaXRhbC8iIGFyaWEtbGFiZWw9IkZhY2Vib29rIj48c3ZnIHZpZXdCb3g9IjAgMCAyNCAyNCI+PHBhdGggZD0iTTE0IDguNVY2LjhjMC0uOC4yLTEuMyAxLjQtMS4zSDE3VjIuMmMtLjMgMC0xLjMtLjItMi41LS4yLTIuNSAwLTQuMiAxLjUtNC4yIDQuM3YyLjJINy42djMuN2gyLjdWMjJIMTR2LTkuOGgyLjdsLjQtMy43eiIvPjwvc3ZnPjwvYT4KPGEgaHJlZj0iaHR0cHM6Ly93d3cuaW5zdGFncmFtLmNvbS9uaXphbWl5ZV9ob3NwaXRhbC8iIGFyaWEtbGFiZWw9Ikluc3RhZ3JhbSI+PHN2ZyB2aWV3Qm94PSIwIDAgMjQgMjQiPjxwYXRoIGQ9Ik0xMiA3LjJBNC44IDQuOCAwIDEgMCAxMiAxNi44IDQuOCA0LjggMCAwIDAgMTIgNy4yem0wIDcuOWEzLjEgMy4xIDAgMSAxIDAtNi4yIDMuMSAzLjEgMCAwIDEgMCA2LjJ6TTE3IDUuOGExLjEgMS4xIDAgMSAwIDAgMi4yIDEuMSAxLjEgMCAwIDAgMC0yLjJ6TTIxLjkgNy4xYy0uMS0xLjYtLjQtMy0xLjYtNC4yUzE3LjYgMS4zIDE2IDEuMkMxNC4zIDEuMSA5LjcgMS4xIDggMS4yYy0xLjYuMS0zIC40LTQuMiAxLjZTMi4yIDUuNSAyLjEgNy4xYy0uMSAxLjctLjEgNi4zIDAgOCAuMSAxLjYuNCAzIDEuNiA0LjJzMi42IDEuNSA0LjIgMS42YzEuNy4xIDYuMy4xIDggMCAxLjYtLjEgMy0uNCA0LjItMS42czEuNS0yLjYgMS42LTQuMmMuMS0xLjcuMS02LjMuMS04ek0xOS44IDE3LjVhMy4yIDMuMiAwIDAgMS0xLjggMS44Yy0xLjMuNS00LjMuNC01LjcuNHMtNC40LjEtNS43LS40YTMuMiAzLjIgMCAwIDEtMS44LTEuOGMtLjUtMS4zLS40LTQuMy0uNC01LjdzLS4xLTQuNC40LTUuN0EzLjIgMy4yIDAgMCAxIDYuNiA0LjNjMS4zLS41IDQuMy0uNCA1LjctLjRzNC40LS4xIDUuNy40YTMuMiAzLjIgMCAwIDEgMS44IDEuOGMuNSAxLjMuNCA0LjMuNCA1LjdzLjEgNC40LS40IDUuN3oiLz48L3N2Zz48L2E+CjxhIGhyZWY9Imh0dHBzOi8veC5jb20vTml6YW1peWVIb3NwaXRsIiBhcmlhLWxhYmVsPSJYIj48c3ZnIHZpZXdCb3g9IjAgMCAyNCAyNCI+PHBhdGggZD0iTTE3LjggMi41aDMuM2wtNy4yIDguMiA4LjQgMTEuMWgtNi42bC01LjItNi44LTUuOSA2LjhIMS4zbDcuNy04LjhMMSAyLjVoNi44bDQuNyA2LjJ6bS0xLjIgMTcuNGgxLjhMNy41IDQuNEg1LjV6Ii8+PC9zdmc+PC9hPgo8YSBocmVmPSJodHRwczovL3d3dy55b3V0dWJlLmNvbS9Abml6YW1peWVob3NwaXRhbCIgYXJpYS1sYWJlbD0iWW91VHViZSI+PHN2ZyB2aWV3Qm94PSIwIDAgMjQgMjQiPjxwYXRoIGQ9Ik0yMyA3LjJhMyAzIDAgMCAwLTIuMS0yLjFDMTkgNC42IDEyIDQuNiAxMiA0LjZzLTcgMC04LjkuNUEzIDMgMCAwIDAgMSA3LjJDLjUgOS4xLjUgMTIgLjUgMTJzMCAyLjkuNSA0LjhhMyAzIDAgMCAwIDIuMSAyLjFjMS45LjUgOC45LjUgOC45LjVzNyAwIDguOS0uNWEzIDMgMCAwIDAgMi4xLTIuMWMuNS0xLjkuNS00LjguNS00LjhzMC0yLjktLjUtNC44ek05LjcgMTUuMVY4LjlsNS44IDMuMXoiLz48L3N2Zz48L2E+CjxhIGhyZWY9Imh0dHBzOi8vd3d3LmxpbmtlZGluLmNvbS9jb21wYW55L25pemFtaXllaG9zcGl0YWwiIGFyaWEtbGFiZWw9IkxpbmtlZEluIj48c3ZnIHZpZXdCb3g9IjAgMCAyNCAyNCI+PHBhdGggZD0iTTIwLjQgMjAuNWgtMy42di01LjZjMC0xLjMgMC0zLTEuOC0zcy0yLjEgMS40LTIuMSAyLjl2NS43SDkuM1Y5aDMuNHYxLjZjLjUtLjkgMS42LTEuOCAzLjQtMS44IDMuNiAwIDQuMyAyLjQgNC4zIDUuNXpNNS4zIDcuNGEyLjEgMi4xIDAgMSAxIDAtNC4yIDIuMSAyLjEgMCAwIDEgMCA0LjJ6TTcuMSAyMC41SDMuNVY5aDMuNnpNMjIuMiAwSDEuOEMuOCAwIDAgLjggMCAxLjd2MjAuNmMwIC45LjggMS43IDEuOCAxLjdoMjAuNGMxIDAgMS44LS44IDEuOC0xLjdWMS43QzI0IC44IDIzLjIgMCAyMi4yIDB6Ii8+PC9zdmc+PC9hPgo8L2Rpdj4KPCEtLSAvd3A6aHRtbCAtLT48L2Rpdj4KPCEtLSAvd3A6Y29sdW1uIC0tPgoKPCEtLSB3cDpjb2x1bW4gLS0+CjxkaXYgY2xhc3M9IndwLWJsb2NrLWNvbHVtbiI+PCEtLSB3cDpodG1sIC0tPgo8aDQ+SG9zcGl0YWw8L2g0Pgo8dWw+CjxsaT48YSBocmVmPSIvYWJvdXQtdXMvIj5BYm91dCBVczwvYT48L2xpPgo8bGk+PGEgaHJlZj0iL3doeS1uaXphbWl5ZS1ob3NwaXRhbC8iPldoeSBOaXphbWl5ZTwvYT48L2xpPgo8bGk+PGEgaHJlZj0iL2Zyb20tdGhlLW1lZGljYWwtZGlyZWN0b3IvIj5NZWRpY2FsIERpcmVjdG9yPC9hPjwvbGk+CjxsaT48YSBocmVmPSIvbWlzc2lvbi12aXNpb24vIj5NaXNzaW9uICZhbXA7IFZpc2lvbjwvYT48L2xpPgo8bGk+PGEgaHJlZj0iL291ci1xdWFsaXR5LXBvbGljeS8iPlF1YWxpdHkgUG9saWN5PC9hPjwvbGk+CjxsaT48YSBocmVmPSIvbml6YW1peWUtY2FyZXMvIj5OaXphbWl5ZSBDYXJlczwvYT48L2xpPgo8bGk+PGEgaHJlZj0iL2Fib3V0LXVzLTIvIj5QcmVzczwvYT48L2xpPgo8L3VsPgo8IS0tIC93cDpodG1sIC0tPjwvZGl2Pgo8IS0tIC93cDpjb2x1bW4gLS0+Cgo8IS0tIHdwOmNvbHVtbiAtLT4KPGRpdiBjbGFzcz0id3AtYmxvY2stY29sdW1uIj48IS0tIHdwOmh0bWwgLS0+CjxoND5QYXRpZW50czwvaDQ+Cjx1bD4KPGxpPjxhIGhyZWY9Ii9kb2N0b3JzLyI+RmluZCBhIERvY3RvcjwvYT48L2xpPgo8bGk+PGEgaHJlZj0iL2FsbC1kZXBhcnRtZW50cy8iPkRlcGFydG1lbnRzPC9hPjwvbGk+CjxsaT48YSBocmVmPSIvY2hlY2t1cC8iPkNoZWNrLXVwIFBhY2thZ2VzPC9hPjwvbGk+CjxsaT48YSBocmVmPSIvdGVsZW1lZGljaW5lLyI+VGVsZW1lZGljaW5lPC9hPjwvbGk+CjxsaT48YSBocmVmPSIvbml6YW1peWUtaW50ZXJuYXRpb25hbC8iPkludGVybmF0aW9uYWwgUGF0aWVudHM8L2E+PC9saT4KPGxpPjxhIGhyZWY9Ii92aXNpdGluZy1ob3Vycy8iPlZpc2l0aW5nIEhvdXJzPC9hPjwvbGk+CjxsaT48YSBocmVmPSIvZmFxLyI+RkFRPC9hPjwvbGk+CjwvdWw+CjwhLS0gL3dwOmh0bWwgLS0+PC9kaXY+CjwhLS0gL3dwOmNvbHVtbiAtLT4KCjwhLS0gd3A6Y29sdW1uIHsid2lkdGgiOiIyOCUifSAtLT4KPGRpdiBjbGFzcz0id3AtYmxvY2stY29sdW1uIiBzdHlsZT0iZmxleC1iYXNpczoyOCUiPjwhLS0gd3A6aHRtbCAtLT4KPGg0PkNvbnRhY3Q8L2g0Pgo8dWwgY2xhc3M9Im56bS1mb290ZXJfX2NvbnRhY3QiPgo8bGk+PHN2ZyB2aWV3Qm94PSIwIDAgMjQgMjQiPjxwYXRoIGQ9Ik0xMiAyMXMtNy01LjYtNy0xMWE3IDcgMCAwIDEgMTQgMGMwIDUuNC03IDExLTcgMTF6Ii8+PGNpcmNsZSBjeD0iMTIiIGN5PSIxMCIgcj0iMi41Ii8+PC9zdmc+PHNwYW4+U2VjdG9yIFMsIENhZGFzdHJhbCBab25lLCBMaWZlIENhbXAsIEFidWphLCBOaWdlcmlhPC9zcGFuPjwvbGk+CjxsaT48c3ZnIHZpZXdCb3g9IjAgMCAyNCAyNCI+PHBhdGggZD0iTTIyIDE2Ljl2M2EyIDIgMCAwIDEtMi4yIDIgMTkuOCAxOS44IDAgMCAxLTguNi0zLjEgMTkuNSAxOS41IDAgMCAxLTYtNkExOS44IDE5LjggMCAwIDEgMi4xIDQuMiAyIDIgMCAwIDEgNC4xIDJoM2EyIDIgMCAwIDEgMiAxLjdjLjEuOS40IDEuOC43IDIuN2EyIDIgMCAwIDEtLjUgMi4xTDggOS44YTE2IDE2IDAgMCAwIDYgNmwxLjMtMS4zYTIgMiAwIDAgMSAyLjEtLjRjLjkuMyAxLjguNiAyLjcuN2EyIDIgMCAwIDEgMS43IDJ6Ii8+PC9zdmc+PGEgaHJlZj0idGVsOisyMzQ4MDU2MzM5NDQ0Ij4rMjM0IDgwNSA2MzMgOTQ0NDwvYT48L2xpPgo8bGk+PHN2ZyB2aWV3Qm94PSIwIDAgMjQgMjQiPjxyZWN0IHg9IjMiIHk9IjUiIHdpZHRoPSIxOCIgaGVpZ2h0PSIxNCIgcng9IjIiLz48cGF0aCBkPSJNMyA3bDkgNiA5LTYiLz48L3N2Zz48YSBocmVmPSJtYWlsdG86aW5mb0BuaXphbWl5ZS5uZyI+aW5mb0BuaXphbWl5ZS5uZzwvYT48L2xpPgo8bGk+PHN2ZyB2aWV3Qm94PSIwIDAgMjQgMjQiPjxjaXJjbGUgY3g9IjEyIiBjeT0iMTIiIHI9IjkiLz48cGF0aCBkPSJNMTIgN3Y1bDMgMiIvPjwvc3ZnPjxzcGFuPkVtZXJnZW5jeSAmYW1wOyBwaGFybWFjeSBvcGVuIDI0Lzc8L3NwYW4+PC9saT4KPC91bD4KPCEtLSAvd3A6aHRtbCAtLT48L2Rpdj4KPCEtLSAvd3A6Y29sdW1uIC0tPjwvZGl2Pgo8IS0tIC93cDpjb2x1bW5zIC0tPgoKPCEtLSB3cDpodG1sIC0tPgo8ZGl2IGNsYXNzPSJuem0tZm9vdGVyX19ib3R0b20iIHN0eWxlPSJtYXJnaW4tdG9wOjMuNXJlbTtwYWRkaW5nOjEuNHJlbSAwO2Rpc3BsYXk6ZmxleDtmbGV4LXdyYXA6d3JhcDtnYXA6Ljc1cmVtIDEuNXJlbTtqdXN0aWZ5LWNvbnRlbnQ6c3BhY2UtYmV0d2VlbiI+PHNwYW4+wqkgW256bV95ZWFyXSBOaXphbWl5ZSBIb3NwaXRhbCBBYnVqYSDCtyBBIG1lbWJlciBvZiA8YSBocmVmPSJodHRwczovL25pemFtaXllLmdyb3VwLyI+Tml6YW1peWUgR3JvdXAgb2YgSG9zcGl0YWxzPC9hPjwvc3Bhbj48c3Bhbj48YSBocmVmPSIvcHJpdmFjeS1wb2xpY3kvIj5Qcml2YWN5IFBvbGljeTwvYT4gwrcgPGEgaHJlZj0iL3Rlcm1zLW9mLXNlcnZpY2UvIj5UZXJtcyBvZiBTZXJ2aWNlPC9hPiDCtyA8YSBocmVmPSIvcGF0aWVudHMtcmlnaHQvIj5QYXRpZW50IFJpZ2h0czwvYT48L3NwYW4+PC9kaXY+CjxhIGNsYXNzPSJuem0td2EtZmxvYXQiIGhyZWY9Imh0dHBzOi8vYXBpLndoYXRzYXBwLmNvbS9zZW5kP3Bob25lPTIzNDgwNTYzMzk0NDQiIGFyaWEtbGFiZWw9IkNoYXQgd2l0aCB1cyBvbiBXaGF0c0FwcCI+PHN2ZyB2aWV3Qm94PSIwIDAgMjQgMjQiPjxwYXRoIGQ9Ik0xNy41IDE0LjRjLS4zLS4xLTEuOC0uOS0yLTEtLjMtLjEtLjUtLjEtLjcuMS0uMi4zLS44IDEtLjkgMS4yLS4yLjItLjMuMi0uNi4xLS4zLS4xLTEuMy0uNS0yLjQtMS41LS45LS44LTEuNS0xLjgtMS43LTIuMS0uMi0uMyAwLS41LjEtLjZsLjQtLjVjLjEtLjIuMi0uMy4zLS41LjEtLjIgMC0uNCAwLS41bC0uOS0yLjJjLS4yLS42LS41LS41LS43LS41aC0uNmMtLjIgMC0uNS4xLS44LjQtLjMuMy0xIDEtMSAyLjVzMS4xIDIuOSAxLjIgMy4xYy4xLjIgMi4xIDMuMiA1LjEgNC41LjcuMyAxLjMuNSAxLjcuNi43LjIgMS40LjIgMS45LjEuNi0uMSAxLjgtLjcgMi0xLjQuMi0uNy4yLTEuMy4yLTEuNC0uMS0uMS0uMy0uMi0uNi0uM3pNMTIgMjEuOGMtMS44IDAtMy41LS41LTUtMS40bC0uNC0uMi0zLjcgMSAxLTMuNi0uMi0uNGE5LjkgOS45IDAgMCAxLTEuNS01LjJjMC01LjQgNC40LTkuOSA5LjktOS45IDIuNiAwIDUuMSAxIDcgMi45YTkuOCA5LjggMCAwIDEgMi45IDdjMCA1LjUtNC41IDkuOC0xMCA5Ljh6bTguNC0xOC4yQTExLjggMTEuOCAwIDAgMCAxMiAwQzUuNSAwIC4yIDUuMy4yIDExLjljMCAyLjEuNSA0LjEgMS42IDUuOUwuMSAyNGw2LjMtMS43YzEuNy45IDMuNyAxLjQgNS43IDEuNCA2LjUgMCAxMS45LTUuMyAxMS45LTExLjkgMC0zLjItMS4yLTYuMi0zLjUtOC40eiIvPjwvc3ZnPjwvYT4KPCEtLSAvd3A6aHRtbCAtLT48L2Zvb3Rlcj4KPCEtLSAvd3A6Z3JvdXAgLS0+Cg==',
'parts/header.html' => 'PCEtLSB3cDpodG1sIC0tPgo8ZGl2IGNsYXNzPSJuem0tdG9wYmFyIj48ZGl2IGNsYXNzPSJuem0tdG9wYmFyX19pbm5lciI+PGRpdiBjbGFzcz0ibnptLXRvcGJhcl9fZ3JvdXAiPjxzcGFuIGNsYXNzPSJuem0tdG9wYmFyX19oaWRlLXNtIj48c3ZnIHZpZXdCb3g9IjAgMCAyNCAyNCI+PHBhdGggZD0iTTEyIDIxcy03LTUuNi03LTExYTcgNyAwIDAgMSAxNCAwYzAgNS40LTcgMTEtNyAxMXoiLz48Y2lyY2xlIGN4PSIxMiIgY3k9IjEwIiByPSIyLjUiLz48L3N2Zz5TZWN0b3IgUywgQ2FkYXN0cmFsIFpvbmUsIExpZmUgQ2FtcCwgQWJ1amE8L3NwYW4+PHNwYW4gY2xhc3M9Im56bS10b3BiYXJfX2hpZGUtc20iPjxzdmcgdmlld0JveD0iMCAwIDI0IDI0Ij48cmVjdCB4PSIzIiB5PSI1IiB3aWR0aD0iMTgiIGhlaWdodD0iMTQiIHJ4PSIyIi8+PHBhdGggZD0iTTMgN2w5IDYgOS02Ii8+PC9zdmc+PGEgaHJlZj0ibWFpbHRvOmluZm9Abml6YW1peWUubmciPmluZm9Abml6YW1peWUubmc8L2E+PC9zcGFuPjwvZGl2PjxkaXYgY2xhc3M9Im56bS10b3BiYXJfX2dyb3VwIj48YSBjbGFzcz0ibnptLXRvcGJhcl9fZW0iIGhyZWY9InRlbDorMjM0ODA1NjMzOTQ0NCI+PHN2ZyB2aWV3Qm94PSIwIDAgMjQgMjQiPjxwYXRoIGQ9Ik0yMiAxNi45djNhMiAyIDAgMCAxLTIuMiAyIDE5LjggMTkuOCAwIDAgMS04LjYtMy4xIDE5LjUgMTkuNSAwIDAgMS02LTZBMTkuOCAxOS44IDAgMCAxIDIuMSA0LjIgMiAyIDAgMCAxIDQuMSAyaDNhMiAyIDAgMCAxIDIgMS43Yy4xLjkuNCAxLjguNyAyLjdhMiAyIDAgMCAxLS41IDIuMUw4IDkuOGExNiAxNiAwIDAgMCA2IDZsMS4zLTEuM2EyIDIgMCAwIDEgMi4xLS40Yy45LjMgMS44LjYgMi43LjdhMiAyIDAgMCAxIDEuNyAyeiIvPjwvc3ZnPjI0Lzc6ICsyMzQgODA1IDYzMyA5NDQ0PC9hPjwvZGl2PjwvZGl2PjwvZGl2Pgo8IS0tIC93cDpodG1sIC0tPgoKPCEtLSB3cDpncm91cCB7ImNsYXNzTmFtZSI6Im56bS1zaXRlLWhlYWRlciIsImxheW91dCI6eyJ0eXBlIjoiY29uc3RyYWluZWQiLCJjb250ZW50U2l6ZSI6IjEyMDBweCJ9fSAtLT4KPGRpdiBjbGFzcz0id3AtYmxvY2stZ3JvdXAgbnptLXNpdGUtaGVhZGVyIj48IS0tIHdwOmdyb3VwIHsiY2xhc3NOYW1lIjoibnptLWhlYWRlcl9faW5uZXIiLCJsYXlvdXQiOnsidHlwZSI6ImZsZXgiLCJmbGV4V3JhcCI6Im5vd3JhcCIsImp1c3RpZnlDb250ZW50Ijoic3BhY2UtYmV0d2VlbiJ9fSAtLT4KPGRpdiBjbGFzcz0id3AtYmxvY2stZ3JvdXAgbnptLWhlYWRlcl9faW5uZXIiPjwhLS0gd3A6aHRtbCAtLT4KPGEgY2xhc3M9Im56bS1sb2dvIiBocmVmPSIvIiBhcmlhLWxhYmVsPSJOaXphbWl5ZSBIb3NwaXRhbCDigJMgaG9tZSI+PGltZyBzcmM9Ii93cC1jb250ZW50L3RoZW1lcy9uaXphbWl5ZS9hc3NldHMvbG9nby5zdmciIGFsdD0iTml6YW1peWUgSG9zcGl0YWwiIHdpZHRoPSIxOTAiIGhlaWdodD0iNzIiPjwvYT4KPCEtLSAvd3A6aHRtbCAtLT4KCjwhLS0gd3A6Z3JvdXAgeyJzdHlsZSI6eyJzcGFjaW5nIjp7ImJsb2NrR2FwIjoiMXJlbSJ9fSwibGF5b3V0Ijp7InR5cGUiOiJmbGV4IiwiZmxleFdyYXAiOiJub3dyYXAifX0gLS0+CjxkaXYgY2xhc3M9IndwLWJsb2NrLWdyb3VwIj48IS0tIHdwOmh0bWwgLS0+CjxidXR0b24gdHlwZT0iYnV0dG9uIiBjbGFzcz0ibnptLXNlYXJjaC10b2dnbGUiIGFyaWEtbGFiZWw9IlNlYXJjaCB0aGUgd2Vic2l0ZSIgYXJpYS1oYXNwb3B1cD0iZGlhbG9nIiBkYXRhLW56bS1zZWFyY2gtb3Blbj48c3ZnIHZpZXdCb3g9IjAgMCAyNCAyNCIgYXJpYS1oaWRkZW49InRydWUiPjxjaXJjbGUgY3g9IjExIiBjeT0iMTEiIHI9IjciLz48cGF0aCBkPSJNMjAgMjBsLTMuNS0zLjUiLz48L3N2Zz48c3BhbiBjbGFzcz0ibnptLXNlYXJjaC10b2dnbGVfX2xhYmVsIj5TZWFyY2g8L3NwYW4+PC9idXR0b24+CjwhLS0gL3dwOmh0bWwgLS0+Cgo8IS0tIHdwOm5hdmlnYXRpb24geyJyZWYiOnt7TkFWX0lEfX0sImNsYXNzTmFtZSI6Im56bS1uYXYiLCJvdmVybGF5TWVudSI6Im1vYmlsZSIsIm92ZXJsYXlCYWNrZ3JvdW5kQ29sb3IiOiJ3aGl0ZSIsIm92ZXJsYXlUZXh0Q29sb3IiOiJpbmsiLCJsYXlvdXQiOnsidHlwZSI6ImZsZXgiLCJqdXN0aWZ5Q29udGVudCI6InJpZ2h0In19IC8tLT4KCjwhLS0gd3A6YnV0dG9ucyB7ImNsYXNzTmFtZSI6Im56bS1oZWFkZXJfX2N0YSJ9IC0tPgo8ZGl2IGNsYXNzPSJ3cC1ibG9jay1idXR0b25zIG56bS1oZWFkZXJfX2N0YSI+PCEtLSB3cDpidXR0b24gLS0+CjxkaXYgY2xhc3M9IndwLWJsb2NrLWJ1dHRvbiI+PGEgY2xhc3M9IndwLWJsb2NrLWJ1dHRvbl9fbGluayB3cC1lbGVtZW50LWJ1dHRvbiIgaHJlZj0iaHR0cHM6Ly9hcGkud2hhdHNhcHAuY29tL3NlbmQ/cGhvbmU9MjM0ODA1NjMzOTQ0NCI+Qm9vayBBcHBvaW50bWVudDwvYT48L2Rpdj4KPCEtLSAvd3A6YnV0dG9uIC0tPjwvZGl2Pgo8IS0tIC93cDpidXR0b25zIC0tPjwvZGl2Pgo8IS0tIC93cDpncm91cCAtLT48L2Rpdj4KPCEtLSAvd3A6Z3JvdXAgLS0+PC9kaXY+CjwhLS0gL3dwOmdyb3VwIC0tPgo=',
'parts/page-hero.html' => 'PCEtLSB3cDpncm91cCB7ImNsYXNzTmFtZSI6Im56bS1wYWdlaGVybyIsInN0eWxlIjp7InNwYWNpbmciOnsicGFkZGluZyI6eyJ0b3AiOiJjbGFtcCgyLjc1cmVtLDZ2dyw0Ljc1cmVtKSIsImJvdHRvbSI6ImNsYW1wKDIuNXJlbSw1dncsNHJlbSkifX19LCJsYXlvdXQiOnsidHlwZSI6ImRlZmF1bHQifX0gLS0+CjxkaXYgY2xhc3M9IndwLWJsb2NrLWdyb3VwIG56bS1wYWdlaGVybyIgc3R5bGU9InBhZGRpbmctdG9wOmNsYW1wKDIuNzVyZW0sNnZ3LDQuNzVyZW0pO3BhZGRpbmctYm90dG9tOmNsYW1wKDIuNXJlbSw1dncsNHJlbSkiPjwhLS0gd3A6c2hvcnRjb2RlIC0tPgpbbnptX2V5ZWJyb3ddCjwhLS0gL3dwOnNob3J0Y29kZSAtLT4KCjwhLS0gd3A6cG9zdC10aXRsZSB7ImxldmVsIjoxfSAvLS0+Cgo8IS0tIHdwOnNob3J0Y29kZSAtLT4KW256bV90YWdsaW5lXQo8IS0tIC93cDpzaG9ydGNvZGUgLS0+PC9kaXY+CjwhLS0gL3dwOmdyb3VwIC0tPgo=',
'style.css' => 'LyoKVGhlbWUgTmFtZTogTml6YW1peWUgSG9zcGl0YWwKVGhlbWUgVVJJOiBodHRwczovL25pemFtaXllLm5nLwpBdXRob3I6IE5pemFtaXllIERpZ2l0YWwgTWFya2V0aW5nCkRlc2NyaXB0aW9uOiBDbGVhbiwgcmVzcG9uc2l2ZSBibG9jayB0aGVtZSBmb3IgTml6YW1peWUgSG9zcGl0YWwsIEFidWphLiBFZGl0IHBhZ2VzIHdpdGggdGhlIGJsb2NrIGVkaXRvcjsgZWRpdCB0aGUgaGVhZGVyLCBmb290ZXIgYW5kIHRlbXBsYXRlcyBpbiBBcHBlYXJhbmNlIOKGkiBFZGl0b3IuClZlcnNpb246IDEuMC4wClJlcXVpcmVzIGF0IGxlYXN0OiA2LjYKUmVxdWlyZXMgUEhQOiA3LjQKTGljZW5zZTogR1BMdjIgb3IgbGF0ZXIKVGV4dCBEb21haW46IG5pemFtaXllCiovCgo6cm9vdCB7CgktLW56bS1ibHVlOiAjMjc0NzlEOwoJLS1uem0tYmx1ZS1kYXJrOiAjMUMzNTc3OwoJLS1uem0tbmF2eTogIzExMUY0NTsKCS0tbnptLWFjY2VudDogIzRCQTZEQzsKCS0tbnptLXNreTogI0VFRjNGQzsKCS0tbnptLXNreS0yOiAjRjZGOUZFOwoJLS1uem0tbGluZTogI0RDRTRGMzsKCS0tbnptLWluazogIzE1MjAzRDsKCS0tbnptLW11dGVkOiAjNTY2MTdFOwoJLS1uem0tcmFkaXVzOiAyMnB4OwoJLS1uem0tcmFkaXVzLXNtOiAxNHB4OwoJLS1uem0tc2hhZG93OiAwIDE4cHggNTBweCAtMjRweCByZ2JhKDIzLCA0NSwgMTEwLCAuMzUpOwoJLS1uem0tc2hhZG93LXNtOiAwIDZweCAyMnB4IC0xMnB4IHJnYmEoMjMsIDQ1LCAxMTAsIC4yOCk7CgktLW56bS1tYXg6IDEyMDBweDsKfQoKaHRtbCB7IHNjcm9sbC1iZWhhdmlvcjogc21vb3RoOyB9CiosICo6OmJlZm9yZSwgKjo6YWZ0ZXIgeyBib3gtc2l6aW5nOiBib3JkZXItYm94OyB9CmJvZHkgeyAtd2Via2l0LWZvbnQtc21vb3RoaW5nOiBhbnRpYWxpYXNlZDsgdGV4dC1yZW5kZXJpbmc6IG9wdGltaXplTGVnaWJpbGl0eTsgb3ZlcmZsb3cteDogY2xpcDsgfQppbWcgeyBtYXgtd2lkdGg6IDEwMCU7IGhlaWdodDogYXV0bzsgfQo6d2hlcmUoLndwLXNpdGUtYmxvY2tzKSA+ICogeyBtYXJnaW4tYmxvY2stc3RhcnQ6IDA7IH0KLndwLXNpdGUtYmxvY2tzIHsgcGFkZGluZy10b3A6IDA7IHBhZGRpbmctYm90dG9tOiAwOyB9Cm1haW4ud3AtYmxvY2stZ3JvdXAgeyBtYXJnaW4tdG9wOiAwICFpbXBvcnRhbnQ7IH0KYSB7IHRleHQtdW5kZXJsaW5lLW9mZnNldDogM3B4OyB9Cjo6c2VsZWN0aW9uIHsgYmFja2dyb3VuZDogdmFyKC0tbnptLWJsdWUpOyBjb2xvcjogI2ZmZjsgfQo6Zm9jdXMtdmlzaWJsZSB7IG91dGxpbmU6IDNweCBzb2xpZCB2YXIoLS1uem0tYWNjZW50KTsgb3V0bGluZS1vZmZzZXQ6IDJweDsgYm9yZGVyLXJhZGl1czogNnB4OyB9CgovKiAtLS0tLS0tLS0tIFRvcGJhciAtLS0tLS0tLS0tICovCi5uem0tdG9wYmFyIHsgYmFja2dyb3VuZDogdmFyKC0tbnptLW5hdnkpOyBjb2xvcjogI0M5RDVGMjsgZm9udC1zaXplOiAuODRyZW07IH0KLm56bS10b3BiYXIgYSB7IGNvbG9yOiAjZmZmOyB0ZXh0LWRlY29yYXRpb246IG5vbmU7IH0KLm56bS10b3BiYXIgYTpob3ZlciB7IHRleHQtZGVjb3JhdGlvbjogdW5kZXJsaW5lOyB9Ci5uem0tdG9wYmFyX19pbm5lciB7IG1heC13aWR0aDogdmFyKC0tbnptLW1heCk7IG1hcmdpbjogMCBhdXRvOyBkaXNwbGF5OiBmbGV4OyBnYXA6IDEuNXJlbTsgYWxpZ24taXRlbXM6IGNlbnRlcjsganVzdGlmeS1jb250ZW50OiBzcGFjZS1iZXR3ZWVuOyBwYWRkaW5nOiAuNXJlbSAwOyBmbGV4LXdyYXA6IHdyYXA7IH0KLm56bS10b3BiYXJfX2dyb3VwIHsgZGlzcGxheTogZmxleDsgZ2FwOiAxLjI1cmVtOyBhbGlnbi1pdGVtczogY2VudGVyOyBmbGV4LXdyYXA6IHdyYXA7IH0KLm56bS10b3BiYXIgc3ZnIHsgd2lkdGg6IDE1cHg7IGhlaWdodDogMTVweDsgZmlsbDogbm9uZTsgc3Ryb2tlOiBjdXJyZW50Q29sb3I7IHN0cm9rZS13aWR0aDogMjsgdmVydGljYWwtYWxpZ246IC0zcHg7IG1hcmdpbi1yaWdodDogNnB4OyBjb2xvcjogdmFyKC0tbnptLWFjY2VudCk7IH0KLm56bS10b3BiYXJfX2VtIHsgYmFja2dyb3VuZDogI0QzM0E0QTsgY29sb3I6ICNmZmYgIWltcG9ydGFudDsgcGFkZGluZzogLjE1cmVtIC42NXJlbTsgYm9yZGVyLXJhZGl1czogOTk5cHg7IGZvbnQtd2VpZ2h0OiA2MDA7IH0KLm56bS10b3BiYXJfX2VtIHN2ZyB7IGNvbG9yOiAjZmZmOyB9CkBtZWRpYSAobWF4LXdpZHRoOiA3ODFweCkgeyAubnptLXRvcGJhcl9faGlkZS1zbSB7IGRpc3BsYXk6IG5vbmUgIWltcG9ydGFudDsgfSAubnptLXRvcGJhcl9faW5uZXIgeyBqdXN0aWZ5LWNvbnRlbnQ6IGNlbnRlcjsgZ2FwOiAuNzVyZW07IH0gfQoKLyogLS0tLS0tLS0tLSBIZWFkZXIgLS0tLS0tLS0tLSAqLwoud3Atc2l0ZS1ibG9ja3MgPiBoZWFkZXIud3AtYmxvY2stdGVtcGxhdGUtcGFydCB7IHBvc2l0aW9uOiBzdGlja3k7IHRvcDogMDsgei1pbmRleDogNTA7IH0KLmFkbWluLWJhciAud3Atc2l0ZS1ibG9ja3MgPiBoZWFkZXIud3AtYmxvY2stdGVtcGxhdGUtcGFydCB7IHRvcDogMzJweDsgfQpAbWVkaWEgKG1heC13aWR0aDogNzgycHgpIHsgLmFkbWluLWJhciAud3Atc2l0ZS1ibG9ja3MgPiBoZWFkZXIud3AtYmxvY2stdGVtcGxhdGUtcGFydCB7IHRvcDogNDZweDsgfSB9CkBtZWRpYSAobWF4LXdpZHRoOiA2MDBweCkgeyAuYWRtaW4tYmFyIC53cC1zaXRlLWJsb2NrcyA+IGhlYWRlci53cC1ibG9jay10ZW1wbGF0ZS1wYXJ0IHsgdG9wOiAwOyB9IH0KLm56bS1zaXRlLWhlYWRlciB7IHBvc2l0aW9uOiByZWxhdGl2ZTsgei1pbmRleDogNTA7IGJhY2tncm91bmQ6ICNmZmY7IGJvcmRlci1ib3R0b206IDFweCBzb2xpZCB0cmFuc3BhcmVudDsgdHJhbnNpdGlvbjogYm94LXNoYWRvdyAuMnMsIGJvcmRlci1jb2xvciAuMnM7IH0KLm56bS1zaXRlLWhlYWRlci5pcy1zY3JvbGxlZCB7IGJvcmRlci1jb2xvcjogdmFyKC0tbnptLWxpbmUpOyBib3gtc2hhZG93OiAwIDhweCAzMHB4IC0yMnB4IHJnYmEoMTcsIDMxLCA2OSwgLjQ1KTsgfQoubnptLWhlYWRlcl9faW5uZXIgeyBtYXgtd2lkdGg6IHZhcigtLW56bS1tYXgpOyBtYXJnaW46IDAgYXV0bzsgbWluLWhlaWdodDogODRweDsgfQoubnptLWxvZ28gaW1nIHsgd2lkdGg6IDE5MHB4ICFpbXBvcnRhbnQ7IGhlaWdodDogYXV0byAhaW1wb3J0YW50OyBkaXNwbGF5OiBibG9jazsgfQpAbWVkaWEgKG1heC13aWR0aDogNjAwcHgpIHsgLm56bS1sb2dvIGltZyB7IHdpZHRoOiAxNTBweCAhaW1wb3J0YW50OyB9IC5uem0taGVhZGVyX19pbm5lciB7IG1pbi1oZWlnaHQ6IDcwcHg7IH0gfQoKLm56bS1uYXYgLndwLWJsb2NrLW5hdmlnYXRpb25fX2NvbnRhaW5lciB7IGdhcDogLjM1cmVtIDEuNnJlbTsgfQoubnptLW5hdiAud3AtYmxvY2stbmF2aWdhdGlvbi1pdGVtX19jb250ZW50IHsgZm9udC13ZWlnaHQ6IDUwMDsgZm9udC1zaXplOiAuOThyZW07IGNvbG9yOiB2YXIoLS1uem0taW5rKTsgcGFkZGluZzogLjVyZW0gMDsgdGV4dC1kZWNvcmF0aW9uOiBub25lOyB9Ci5uem0tbmF2IC53cC1ibG9jay1uYXZpZ2F0aW9uLWl0ZW1fX2NvbnRlbnQ6aG92ZXIsCi5uem0tbmF2IC5jdXJyZW50LW1lbnUtaXRlbSA+IC53cC1ibG9jay1uYXZpZ2F0aW9uLWl0ZW1fX2NvbnRlbnQgeyBjb2xvcjogdmFyKC0tbnptLWJsdWUpOyB9Ci5uem0tbmF2IC53cC1ibG9jay1uYXZpZ2F0aW9uX19zdWJtZW51LWNvbnRhaW5lciB7IGJvcmRlcjogMXB4IHNvbGlkIHZhcigtLW56bS1saW5lKSAhaW1wb3J0YW50OyBib3JkZXItcmFkaXVzOiB2YXIoLS1uem0tcmFkaXVzLXNtKTsgYm94LXNoYWRvdzogdmFyKC0tbnptLXNoYWRvdyk7IHBhZGRpbmc6IC41cmVtICFpbXBvcnRhbnQ7IG1pbi13aWR0aDogMjUwcHggIWltcG9ydGFudDsgYmFja2dyb3VuZDogI2ZmZjsgfQoubnptLW5hdiAud3AtYmxvY2stbmF2aWdhdGlvbl9fc3VibWVudS1jb250YWluZXIgLndwLWJsb2NrLW5hdmlnYXRpb24taXRlbV9fY29udGVudCB7IHBhZGRpbmc6IC41cmVtIC44cmVtICFpbXBvcnRhbnQ7IGJvcmRlci1yYWRpdXM6IDlweDsgZm9udC1zaXplOiAuOTRyZW07IH0KLm56bS1uYXYgLndwLWJsb2NrLW5hdmlnYXRpb25fX3N1Ym1lbnUtY29udGFpbmVyIC53cC1ibG9jay1uYXZpZ2F0aW9uLWl0ZW1fX2NvbnRlbnQ6aG92ZXIgeyBiYWNrZ3JvdW5kOiB2YXIoLS1uem0tc2t5KTsgfQoubnptLW5hdiAud3AtYmxvY2stbmF2aWdhdGlvbl9fc3VibWVudS1pY29uIHsgbWFyZ2luLWxlZnQ6IC4zcmVtOyB9Ci5uem0tbmF2IC53cC1ibG9jay1uYXZpZ2F0aW9uX19yZXNwb25zaXZlLWNvbnRhaW5lci5pcy1tZW51LW9wZW4geyBwYWRkaW5nOiAxLjVyZW0gY2xhbXAoMThweCwgNXZ3LCAzMnB4KSAycmVtOyBiYWNrZ3JvdW5kOiAjZmZmOyB9Ci5uem0tbmF2IC53cC1ibG9jay1uYXZpZ2F0aW9uX19yZXNwb25zaXZlLWNvbnRhaW5lci5pcy1tZW51LW9wZW4gLndwLWJsb2NrLW5hdmlnYXRpb25fX2NvbnRhaW5lciB7IGdhcDogLjJyZW07IH0KLm56bS1uYXYgLmlzLW1lbnUtb3BlbiAud3AtYmxvY2stbmF2aWdhdGlvbl9fcmVzcG9uc2l2ZS1jb250YWluZXItY29udGVudCwKLm56bS1uYXYgLmlzLW1lbnUtb3BlbiAud3AtYmxvY2stbmF2aWdhdGlvbl9fY29udGFpbmVyLAoubnptLW5hdiAuaXMtbWVudS1vcGVuIC53cC1ibG9jay1uYXZpZ2F0aW9uLWl0ZW0geyBhbGlnbi1pdGVtczogZmxleC1zdGFydCAhaW1wb3J0YW50OyB0ZXh0LWFsaWduOiBsZWZ0OyB9Ci5uem0tbmF2IC5pcy1tZW51LW9wZW4gLndwLWJsb2NrLW5hdmlnYXRpb25fX3Jlc3BvbnNpdmUtY29udGFpbmVyLWNvbnRlbnQgeyBwYWRkaW5nLXRvcDogMi41cmVtOyB9Ci5uem0tbmF2IC53cC1ibG9jay1uYXZpZ2F0aW9uX19yZXNwb25zaXZlLWNvbnRhaW5lci5pcy1tZW51LW9wZW4gLndwLWJsb2NrLW5hdmlnYXRpb24taXRlbV9fY29udGVudCB7IGZvbnQtc2l6ZTogMS4xNXJlbTsgZm9udC13ZWlnaHQ6IDYwMDsgfQoubnptLW5hdiAud3AtYmxvY2stbmF2aWdhdGlvbl9fcmVzcG9uc2l2ZS1jb250YWluZXIuaXMtbWVudS1vcGVuIC53cC1ibG9jay1uYXZpZ2F0aW9uX19zdWJtZW51LWNvbnRhaW5lciB7IGJvcmRlcjogMCAhaW1wb3J0YW50OyBib3gtc2hhZG93OiBub25lOyBwYWRkaW5nOiAwIDAgLjVyZW0gLjlyZW0gIWltcG9ydGFudDsgfQoubnptLW5hdiAud3AtYmxvY2stbmF2aWdhdGlvbl9fcmVzcG9uc2l2ZS1jb250YWluZXIuaXMtbWVudS1vcGVuIC53cC1ibG9jay1uYXZpZ2F0aW9uX19zdWJtZW51LWNvbnRhaW5lciAud3AtYmxvY2stbmF2aWdhdGlvbi1pdGVtX19jb250ZW50IHsgZm9udC1zaXplOiAxcmVtOyBmb250LXdlaWdodDogNTAwOyBjb2xvcjogdmFyKC0tbnptLW11dGVkKTsgfQoubnptLW5hdiAud3AtYmxvY2stbmF2aWdhdGlvbl9fcmVzcG9uc2l2ZS1jb250YWluZXItb3BlbiB7IHBhZGRpbmc6IC41NXJlbTsgYm9yZGVyLXJhZGl1czogMTJweDsgYmFja2dyb3VuZDogdmFyKC0tbnptLXNreSk7IGNvbG9yOiB2YXIoLS1uem0tYmx1ZSk7IH0KLm56bS1uYXYgLndwLWJsb2NrLW5hdmlnYXRpb25fX3Jlc3BvbnNpdmUtY29udGFpbmVyLW9wZW4gc3ZnIHsgd2lkdGg6IDI2cHg7IGhlaWdodDogMjZweDsgfQovKiBzaG93IHRoZSBtZW51IGJ1dHRvbiBiZWxvdyAxMTAwcHggc28gdGhlIG1lbnUgbmV2ZXIgd3JhcHMgKi8KQG1lZGlhIChtYXgtd2lkdGg6IDEwOTlweCkgewoJLm56bS1uYXYgLndwLWJsb2NrLW5hdmlnYXRpb25fX3Jlc3BvbnNpdmUtY29udGFpbmVyLW9wZW46bm90KC5hbHdheXMtc2hvd24pIHsgZGlzcGxheTogZmxleCAhaW1wb3J0YW50OyB9CgkubnptLW5hdiAud3AtYmxvY2stbmF2aWdhdGlvbl9fcmVzcG9uc2l2ZS1jb250YWluZXI6bm90KC5oaWRkZW4tYnktZGVmYXVsdCk6bm90KC5pcy1tZW51LW9wZW4pIHsgZGlzcGxheTogbm9uZSAhaW1wb3J0YW50OyB9Cn0KLm56bS1oZWFkZXJfX2N0YSAud3AtYmxvY2stYnV0dG9uX19saW5rIHsgcGFkZGluZzogLjdyZW0gMS4yNXJlbSAhaW1wb3J0YW50OyBmb250LXNpemU6IC45NXJlbSAhaW1wb3J0YW50OyB3aGl0ZS1zcGFjZTogbm93cmFwOyB9CkBtZWRpYSAobWF4LXdpZHRoOiA2MDBweCkgeyAubnptLWhlYWRlcl9fY3RhIHsgZGlzcGxheTogbm9uZSAhaW1wb3J0YW50OyB9IH0KCi8qIC0tLS0tLS0tLS0gQnV0dG9ucyAtLS0tLS0tLS0tICovCi5uem0tYnRuLCAud3AtYmxvY2stYnV0dG9uLmlzLXN0eWxlLW91dGxpbmUgPiAud3AtYmxvY2stYnV0dG9uX19saW5rIHsgdHJhbnNpdGlvbjogdHJhbnNmb3JtIC4xNXMsIGJhY2tncm91bmQgLjE1cywgYm94LXNoYWRvdyAuMTVzOyB9Ci53cC1ibG9jay1idXR0b25fX2xpbmsgeyB0cmFuc2l0aW9uOiB0cmFuc2Zvcm0gLjE1cywgYmFja2dyb3VuZCAuMTVzLCBib3gtc2hhZG93IC4xNXM7IH0KLndwLWJsb2NrLWJ1dHRvbl9fbGluazpob3ZlciB7IHRyYW5zZm9ybTogdHJhbnNsYXRlWSgtMXB4KTsgYm94LXNoYWRvdzogMCAxMHB4IDI0cHggLTE0cHggcmdiYSgzOSwgNzEsIDE1NywgLjkpOyB9Ci53cC1ibG9jay1idXR0b24uaXMtc3R5bGUtb3V0bGluZSA+IC53cC1ibG9jay1idXR0b25fX2xpbmsgeyBib3JkZXI6IDEuNXB4IHNvbGlkIGN1cnJlbnRDb2xvcjsgYmFja2dyb3VuZDogdHJhbnNwYXJlbnQ7IGNvbG9yOiB2YXIoLS1uem0tYmx1ZSk7IH0KLndwLWJsb2NrLWJ1dHRvbi5pcy1zdHlsZS1vdXRsaW5lID4gLndwLWJsb2NrLWJ1dHRvbl9fbGluazpob3ZlciB7IGJhY2tncm91bmQ6IHZhcigtLW56bS1za3kpOyBjb2xvcjogdmFyKC0tbnptLWJsdWUtZGFyayk7IH0KLmlzLXN0eWxlLW56bS1saWdodCA+IC53cC1ibG9jay1idXR0b25fX2xpbmsgeyBiYWNrZ3JvdW5kOiAjZmZmICFpbXBvcnRhbnQ7IGNvbG9yOiB2YXIoLS1uem0tYmx1ZSkgIWltcG9ydGFudDsgfQouaXMtc3R5bGUtbnptLWdob3N0LWxpZ2h0ID4gLndwLWJsb2NrLWJ1dHRvbl9fbGluayB7IGJhY2tncm91bmQ6IHRyYW5zcGFyZW50ICFpbXBvcnRhbnQ7IGNvbG9yOiAjZmZmICFpbXBvcnRhbnQ7IGJvcmRlcjogMS41cHggc29saWQgcmdiYSgyNTUsIDI1NSwgMjU1LCAuNikgIWltcG9ydGFudDsgfQoubnptLWJ0biB7IGRpc3BsYXk6IGlubGluZS1mbGV4OyBhbGlnbi1pdGVtczogY2VudGVyOyBqdXN0aWZ5LWNvbnRlbnQ6IGNlbnRlcjsgZ2FwOiAuNXJlbTsgYmFja2dyb3VuZDogdmFyKC0tbnptLWJsdWUpOyBjb2xvcjogI2ZmZiAhaW1wb3J0YW50OyB0ZXh0LWRlY29yYXRpb246IG5vbmUgIWltcG9ydGFudDsgZm9udC13ZWlnaHQ6IDYwMDsgcGFkZGluZzogLjhyZW0gMS40cmVtOyBib3JkZXItcmFkaXVzOiA5OTlweDsgYm9yZGVyOiAxLjVweCBzb2xpZCB2YXIoLS1uem0tYmx1ZSk7IH0KLm56bS1idG46aG92ZXIgeyBiYWNrZ3JvdW5kOiB2YXIoLS1uem0tYmx1ZS1kYXJrKTsgYm9yZGVyLWNvbG9yOiB2YXIoLS1uem0tYmx1ZS1kYXJrKTsgdHJhbnNmb3JtOiB0cmFuc2xhdGVZKC0xcHgpOyB9Ci5uem0tYnRuLS1naG9zdCB7IGJhY2tncm91bmQ6IHRyYW5zcGFyZW50OyBjb2xvcjogdmFyKC0tbnptLWJsdWUpICFpbXBvcnRhbnQ7IH0KLm56bS1idG4tLWdob3N0OmhvdmVyIHsgYmFja2dyb3VuZDogdmFyKC0tbnptLXNreSk7IH0KLm56bS1idG4tLXdhIHsgYmFja2dyb3VuZDogIzFGQUY1QTsgYm9yZGVyLWNvbG9yOiAjMUZBRjVBOyB9Ci5uem0tYnRuLS13YTpob3ZlciB7IGJhY2tncm91bmQ6ICMxNjhhNDY7IGJvcmRlci1jb2xvcjogIzE2OGE0NjsgfQoKLyogLS0tLS0tLS0tLSBUeXBvZ3JhcGh5IGhlbHBlcnMgLS0tLS0tLS0tLSAqLwoubnptLWV5ZWJyb3cgeyBmb250LXNpemU6IC44cmVtICFpbXBvcnRhbnQ7IGZvbnQtd2VpZ2h0OiA3MDA7IGxldHRlci1zcGFjaW5nOiAuMTRlbTsgdGV4dC10cmFuc2Zvcm06IHVwcGVyY2FzZTsgY29sb3I6IHZhcigtLW56bS1ibHVlKSAhaW1wb3J0YW50OyBtYXJnaW4tdG9wOiAwICFpbXBvcnRhbnQ7IG1hcmdpbi1ib3R0b206IC43NXJlbSAhaW1wb3J0YW50OyB9Ci5uem0tZXllYnJvdyBhIHsgY29sb3I6IGluaGVyaXQ7IHRleHQtZGVjb3JhdGlvbjogbm9uZTsgfQoubnptLWV5ZWJyb3cgYTpob3ZlciB7IHRleHQtZGVjb3JhdGlvbjogdW5kZXJsaW5lOyB9Ci5uem0tZXllYnJvdyBzcGFuIHsgb3BhY2l0eTogLjQ1OyBtYXJnaW46IDAgLjI1cmVtOyB9Ci5uem0tbGVhZCB7IGZvbnQtc2l6ZTogY2xhbXAoMS4wNXJlbSwgMS42dncsIDEuMnJlbSkgIWltcG9ydGFudDsgY29sb3I6IHZhcigtLW56bS1tdXRlZCk7IGxpbmUtaGVpZ2h0OiAxLjY7IH0KLm56bS1tdXRlZCB7IGNvbG9yOiB2YXIoLS1uem0tbXV0ZWQpOyB9Ci5uem0tc2VjdGlvbiB7IHBhZGRpbmctdG9wOiB2YXIoLS13cC0tcHJlc2V0LS1zcGFjaW5nLS02MCkgIWltcG9ydGFudDsgcGFkZGluZy1ib3R0b206IHZhcigtLXdwLS1wcmVzZXQtLXNwYWNpbmctLTYwKSAhaW1wb3J0YW50OyB9Ci5uem0tc2VjdGlvbi0tdGlnaHQgeyBwYWRkaW5nLXRvcDogdmFyKC0td3AtLXByZXNldC0tc3BhY2luZy0tNTApICFpbXBvcnRhbnQ7IHBhZGRpbmctYm90dG9tOiB2YXIoLS13cC0tcHJlc2V0LS1zcGFjaW5nLS01MCkgIWltcG9ydGFudDsgfQoubnptLWhlYWQgeyBtYXJnaW4tYm90dG9tOiAyLjVyZW0gIWltcG9ydGFudDsgfQoubnptLWhlYWQgPiAqIHsgbWF4LXdpZHRoOiA3MjBweDsgfQoubnptLWhlYWQtLWNlbnRlciA+ICogeyBtYXJnaW4tbGVmdDogYXV0byAhaW1wb3J0YW50OyBtYXJnaW4tcmlnaHQ6IGF1dG8gIWltcG9ydGFudDsgdGV4dC1hbGlnbjogY2VudGVyOyB9Ci5uem0taGVhZCBoMiB7IG1hcmdpbi10b3A6IDA7IH0KCi8qIC0tLS0tLS0tLS0gSG9tZSBoZXJvIC0tLS0tLS0tLS0gKi8KLm56bS1oZXJvLCAubnptLXBhZ2VoZXJvLS1pbWFnZSB7IHBhZGRpbmctbGVmdDogY2xhbXAoMThweCwgNHZ3LCAzMnB4KSAhaW1wb3J0YW50OyBwYWRkaW5nLXJpZ2h0OiBjbGFtcCgxOHB4LCA0dncsIDMycHgpICFpbXBvcnRhbnQ7IH0KLm56bS1oZXJvIHsgcG9zaXRpb246IHJlbGF0aXZlOyBvdmVyZmxvdzogaGlkZGVuOyB9Ci5uem0taGVybyAud3AtYmxvY2stY292ZXJfX2lubmVyLWNvbnRhaW5lciwgLm56bS1wYWdlaGVyby0taW1hZ2UgLndwLWJsb2NrLWNvdmVyX19pbm5lci1jb250YWluZXIgeyBtYXgtd2lkdGg6IHZhcigtLW56bS1tYXgpICFpbXBvcnRhbnQ7IHdpZHRoOiAxMDAlICFpbXBvcnRhbnQ7IG1hcmdpbi1sZWZ0OiBhdXRvICFpbXBvcnRhbnQ7IG1hcmdpbi1yaWdodDogYXV0byAhaW1wb3J0YW50OyB9Ci5uem0taGVybyBoMSB7IGNvbG9yOiAjZmZmOyBtYXgtd2lkdGg6IDE1Y2g7IGZvbnQtc2l6ZTogY2xhbXAoMi40cmVtLCA1LjJ2dywgNC4xcmVtKSAhaW1wb3J0YW50OyBsZXR0ZXItc3BhY2luZzogLTAuMDNlbTsgbGluZS1oZWlnaHQ6IDEuMDQ7IH0KLm56bS1oZXJvIC5uem0tbGVhZCB7IGNvbG9yOiAjRDlFMkY3ICFpbXBvcnRhbnQ7IG1heC13aWR0aDogNTYwcHg7IH0KLm56bS1oZXJvIC5uem0tZXllYnJvdyB7IGNvbG9yOiAjOUZEM0YyICFpbXBvcnRhbnQ7IH0KLm56bS1oZXJvX19iYWRnZXMgeyBkaXNwbGF5OiBmbGV4OyBmbGV4LXdyYXA6IHdyYXA7IGdhcDogLjZyZW0gMS40cmVtOyBtYXJnaW4tdG9wOiAxLjc1cmVtOyBjb2xvcjogI0Q5RTJGNzsgZm9udC1zaXplOiAuOTRyZW07IH0KLm56bS1oZXJvX19iYWRnZXMgc3BhbiB7IGRpc3BsYXk6IGlubGluZS1mbGV4OyBhbGlnbi1pdGVtczogY2VudGVyOyBnYXA6IC40NXJlbTsgfQoubnptLWhlcm9fX2JhZGdlcyBzdmcgeyB3aWR0aDogMThweDsgaGVpZ2h0OiAxOHB4OyBmaWxsOiBub25lOyBzdHJva2U6IHZhcigtLW56bS1hY2NlbnQpOyBzdHJva2Utd2lkdGg6IDIuNDsgfQoKLyogUXVpY2sgYWN0aW9ucyBvdmVybGFwcGluZyBoZXJvICovCi5uem0tcXVpY2sgeyBwb3NpdGlvbjogcmVsYXRpdmU7IHotaW5kZXg6IDM7IG1hcmdpbi10b3A6IC02NHB4ICFpbXBvcnRhbnQ7IH0KLm56bS1xdWlja19fZ3JpZCB7IGRpc3BsYXk6IGdyaWQ7IGdyaWQtdGVtcGxhdGUtY29sdW1uczogcmVwZWF0KDQsIDFmcik7IGJhY2tncm91bmQ6ICNmZmY7IGJvcmRlci1yYWRpdXM6IHZhcigtLW56bS1yYWRpdXMpOyBib3gtc2hhZG93OiB2YXIoLS1uem0tc2hhZG93KTsgYm9yZGVyOiAxcHggc29saWQgdmFyKC0tbnptLWxpbmUpOyBvdmVyZmxvdzogaGlkZGVuOyBtYXgtd2lkdGg6IHZhcigtLW56bS1tYXgpOyBtYXJnaW46IDAgYXV0bzsgfQoubnptLXF1aWNrX19pdGVtIHsgZGlzcGxheTogZmxleDsgZ2FwOiAuOXJlbTsgYWxpZ24taXRlbXM6IGZsZXgtc3RhcnQ7IHBhZGRpbmc6IDEuNXJlbSAxLjRyZW07IHRleHQtZGVjb3JhdGlvbjogbm9uZSAhaW1wb3J0YW50OyBjb2xvcjogdmFyKC0tbnptLWluayk7IGJvcmRlci1yaWdodDogMXB4IHNvbGlkIHZhcigtLW56bS1saW5lKTsgdHJhbnNpdGlvbjogYmFja2dyb3VuZCAuMTVzOyB9Ci5uem0tcXVpY2tfX2l0ZW06bGFzdC1jaGlsZCB7IGJvcmRlci1yaWdodDogMDsgfQoubnptLXF1aWNrX19pdGVtOmhvdmVyIHsgYmFja2dyb3VuZDogdmFyKC0tbnptLXNreS0yKTsgfQoubnptLXF1aWNrX19pY29uIHsgZmxleDogMCAwIDQ2cHg7IGhlaWdodDogNDZweDsgYm9yZGVyLXJhZGl1czogMTNweDsgYmFja2dyb3VuZDogdmFyKC0tbnptLXNreSk7IGRpc3BsYXk6IGdyaWQ7IHBsYWNlLWl0ZW1zOiBjZW50ZXI7IGNvbG9yOiB2YXIoLS1uem0tYmx1ZSk7IH0KLm56bS1xdWlja19faWNvbiBzdmcgeyB3aWR0aDogMjJweDsgaGVpZ2h0OiAyMnB4OyBmaWxsOiBub25lOyBzdHJva2U6IGN1cnJlbnRDb2xvcjsgc3Ryb2tlLXdpZHRoOiAyOyBzdHJva2UtbGluZWNhcDogcm91bmQ7IHN0cm9rZS1saW5lam9pbjogcm91bmQ7IH0KLm56bS1xdWlja19faXRlbS0tZW0gLm56bS1xdWlja19faWNvbiB7IGJhY2tncm91bmQ6ICNGREVDRUU7IGNvbG9yOiAjRDMzQTRBOyB9Ci5uem0tcXVpY2tfX2l0ZW0gc3Ryb25nIHsgZGlzcGxheTogYmxvY2s7IGZvbnQtc2l6ZTogMS4wMnJlbTsgbWFyZ2luLWJvdHRvbTogLjE1cmVtOyB9Ci5uem0tcXVpY2tfX2l0ZW0gc21hbGwgeyBjb2xvcjogdmFyKC0tbnptLW11dGVkKTsgZm9udC1zaXplOiAuODhyZW07IGxpbmUtaGVpZ2h0OiAxLjQ1OyBkaXNwbGF5OiBibG9jazsgfQpAbWVkaWEgKG1heC13aWR0aDogOTYwcHgpIHsgLm56bS1xdWlja19fZ3JpZCB7IGdyaWQtdGVtcGxhdGUtY29sdW1uczogMWZyIDFmcjsgfSAubnptLXF1aWNrX19pdGVtOm50aC1jaGlsZCgyKSB7IGJvcmRlci1yaWdodDogMDsgfSAubnptLXF1aWNrX19pdGVtOm50aC1jaGlsZCgtbisyKSB7IGJvcmRlci1ib3R0b206IDFweCBzb2xpZCB2YXIoLS1uem0tbGluZSk7IH0gfQpAbWVkaWEgKG1heC13aWR0aDogNjAwcHgpIHsKCS5uem0taGVybyB7IG1pbi1oZWlnaHQ6IDAgIWltcG9ydGFudDsgcGFkZGluZy10b3A6IDNyZW0gIWltcG9ydGFudDsgcGFkZGluZy1ib3R0b206IDVyZW0gIWltcG9ydGFudDsgfQoJLm56bS1oZXJvIC53cC1ibG9jay1idXR0b25zIHsgZ2FwOiAuNnJlbSAhaW1wb3J0YW50OyB9CgkubnptLWhlcm8gLndwLWJsb2NrLWJ1dHRvbl9fbGluayB7IHBhZGRpbmc6IC43NXJlbSAxLjJyZW0gIWltcG9ydGFudDsgZm9udC1zaXplOiAuOTVyZW0gIWltcG9ydGFudDsgfQoJLm56bS1oZXJvX19iYWRnZXMgeyBkaXNwbGF5OiBub25lOyB9CgkubnptLXF1aWNrIHsgbWFyZ2luLXRvcDogLTQwcHggIWltcG9ydGFudDsgfQoJLm56bS1xdWlja19faXRlbSB7IGZsZXgtZGlyZWN0aW9uOiBjb2x1bW47IGdhcDogLjU1cmVtOyBwYWRkaW5nOiAxcmVtOyB9CgkubnptLXF1aWNrX19pY29uIHsgZmxleDogMCAwIGF1dG87IHdpZHRoOiA0MnB4OyBoZWlnaHQ6IDQycHg7IH0KCS5uem0tcXVpY2tfX2l0ZW0gc21hbGwgeyBkaXNwbGF5OiBub25lOyB9CgkubnptLXF1aWNrX19pdGVtIHN0cm9uZyB7IGZvbnQtc2l6ZTogLjk1cmVtOyBsaW5lLWhlaWdodDogMS4yNTsgfQp9CgovKiAtLS0tLS0tLS0tIFN0YXRzIC0tLS0tLS0tLS0gKi8KLm56bS1zdGF0cyB7IGRpc3BsYXk6IGdyaWQ7IGdyaWQtdGVtcGxhdGUtY29sdW1uczogcmVwZWF0KDQsIDFmcik7IGdhcDogMXJlbTsgfQoubnptLXN0YXQgeyBiYWNrZ3JvdW5kOiB2YXIoLS1uem0tc2t5LTIpOyBib3JkZXI6IDFweCBzb2xpZCB2YXIoLS1uem0tbGluZSk7IGJvcmRlci1yYWRpdXM6IHZhcigtLW56bS1yYWRpdXMtc20pOyBwYWRkaW5nOiAxLjVyZW07IH0KLm56bS1zdGF0IGIgeyBkaXNwbGF5OiBibG9jazsgZm9udC1zaXplOiBjbGFtcCgxLjlyZW0sIDMuNHZ3LCAyLjZyZW0pOyBsaW5lLWhlaWdodDogMTsgY29sb3I6IHZhcigtLW56bS1ibHVlKTsgbGV0dGVyLXNwYWNpbmc6IC0wLjAzZW07IG1hcmdpbi1ib3R0b206IC40NXJlbTsgfQoubnptLXN0YXQgc3BhbiB7IGNvbG9yOiB2YXIoLS1uem0tbXV0ZWQpOyBmb250LXNpemU6IC45NHJlbTsgfQpAbWVkaWEgKG1heC13aWR0aDogNzgxcHgpIHsgLm56bS1zdGF0cyB7IGdyaWQtdGVtcGxhdGUtY29sdW1uczogMWZyIDFmcjsgfSB9CgovKiAtLS0tLS0tLS0tIERlcGFydG1lbnQgY2FyZHMgLS0tLS0tLS0tLSAqLwoubnptLWRlcHRzIHsgZGlzcGxheTogZ3JpZDsgZ3JpZC10ZW1wbGF0ZS1jb2x1bW5zOiByZXBlYXQoYXV0by1maWxsLCBtaW5tYXgoMjYwcHgsIDFmcikpOyBnYXA6IDFyZW07IH0KLm56bS1kZXB0IHsgZGlzcGxheTogZmxleDsgZ2FwOiAxcmVtOyBhbGlnbi1pdGVtczogY2VudGVyOyBwYWRkaW5nOiAxLjFyZW0gMS4xNXJlbTsgYmFja2dyb3VuZDogI2ZmZjsgYm9yZGVyOiAxcHggc29saWQgdmFyKC0tbnptLWxpbmUpOyBib3JkZXItcmFkaXVzOiB2YXIoLS1uem0tcmFkaXVzLXNtKTsgdGV4dC1kZWNvcmF0aW9uOiBub25lICFpbXBvcnRhbnQ7IGNvbG9yOiB2YXIoLS1uem0taW5rKTsgdHJhbnNpdGlvbjogYm9yZGVyLWNvbG9yIC4xNXMsIGJveC1zaGFkb3cgLjE1cywgdHJhbnNmb3JtIC4xNXM7IH0KLm56bS1kZXB0OmhvdmVyIHsgYm9yZGVyLWNvbG9yOiAjYjljOWVjOyBib3gtc2hhZG93OiB2YXIoLS1uem0tc2hhZG93LXNtKTsgdHJhbnNmb3JtOiB0cmFuc2xhdGVZKC0ycHgpOyB9Ci5uem0tZGVwdF9faWNvbiB7IGZsZXg6IDAgMCA1NnB4OyBoZWlnaHQ6IDU2cHg7IGJvcmRlci1yYWRpdXM6IDE0cHg7IGJhY2tncm91bmQ6IHZhcigtLW56bS1za3kpOyBkaXNwbGF5OiBncmlkOyBwbGFjZS1pdGVtczogY2VudGVyOyBvdmVyZmxvdzogaGlkZGVuOyB9Ci5uem0tZGVwdF9faWNvbiBpbWcgeyB3aWR0aDogNDBweDsgaGVpZ2h0OiA0MHB4OyBvYmplY3QtZml0OiBjb250YWluOyB9Ci5uem0tZGVwdF9fbW9ubyB7IGZvbnQtd2VpZ2h0OiA3MDA7IGZvbnQtc2l6ZTogMS4zNXJlbTsgY29sb3I6IHZhcigtLW56bS1ibHVlKTsgfQoubnptLWRlcHRfX2JvZHkgeyBmbGV4OiAxOyBtaW4td2lkdGg6IDA7IH0KLm56bS1kZXB0X19ib2R5IHN0cm9uZyB7IGRpc3BsYXk6IGJsb2NrOyBmb250LXNpemU6IDFyZW07IGxpbmUtaGVpZ2h0OiAxLjM7IH0KLm56bS1kZXB0X19ib2R5IHNtYWxsIHsgZGlzcGxheTogYmxvY2s7IGNvbG9yOiB2YXIoLS1uem0tbXV0ZWQpOyBmb250LXNpemU6IC44NnJlbTsgbGluZS1oZWlnaHQ6IDEuNDsgbWFyZ2luLXRvcDogLjE1cmVtOyB9Ci5uem0tZGVwdCA+IHN2ZyB7IGZsZXg6IDAgMCAyMHB4OyB3aWR0aDogMjBweDsgaGVpZ2h0OiAyMHB4OyBmaWxsOiBub25lOyBzdHJva2U6IHZhcigtLW56bS1ibHVlKTsgc3Ryb2tlLXdpZHRoOiAyOyBvcGFjaXR5OiAuMzU7IHRyYW5zaXRpb246IG9wYWNpdHkgLjE1cywgdHJhbnNmb3JtIC4xNXM7IH0KLm56bS1kZXB0OmhvdmVyID4gc3ZnIHsgb3BhY2l0eTogMTsgdHJhbnNmb3JtOiB0cmFuc2xhdGVYKDNweCk7IH0KLm56bS1kZXB0LWdyb3VwIHsgbWFyZ2luLWJvdHRvbTogMi43NXJlbTsgfQoubnptLWRlcHQtZ3JvdXBfX3RpdGxlIHsgZm9udC1zaXplOiAxLjM1cmVtICFpbXBvcnRhbnQ7IG1hcmdpbjogMCAwIDFyZW0gIWltcG9ydGFudDsgcGFkZGluZy1ib3R0b206IC42NXJlbTsgYm9yZGVyLWJvdHRvbTogMXB4IHNvbGlkIHZhcigtLW56bS1saW5lKTsgfQoKLyogLS0tLS0tLS0tLSBGZWF0dXJlIGNhcmRzIC8gZ2VuZXJpYyBjYXJkcyAtLS0tLS0tLS0tICovCi5uem0tY2FyZCB7IGJhY2tncm91bmQ6ICNmZmY7IGJvcmRlcjogMXB4IHNvbGlkIHZhcigtLW56bS1saW5lKTsgYm9yZGVyLXJhZGl1czogdmFyKC0tbnptLXJhZGl1cyk7IHBhZGRpbmc6IGNsYW1wKDEuNHJlbSwgM3Z3LCAycmVtKSAhaW1wb3J0YW50OyB9Ci53cC1ibG9jay1jb2x1bW46aGFzKD4gLm56bS1jYXJkKSB7IGRpc3BsYXk6IGZsZXg7IGZsZXgtZGlyZWN0aW9uOiBjb2x1bW47IGdhcDogMXJlbTsgfQoud3AtYmxvY2stY29sdW1uID4gLm56bS1jYXJkIHsgZmxleDogMSAxIGF1dG87IG1hcmdpbjogMCAhaW1wb3J0YW50OyB9Ci53cC1ibG9jay1jb2x1bW4gPiAubnptLWNhcmQgKyAud3AtYmxvY2stYnV0dG9ucyB7IG1hcmdpbi10b3A6IDAgIWltcG9ydGFudDsgfQoubnptLWNhcmQgaDMgeyBmb250LXNpemU6IDEuMnJlbSAhaW1wb3J0YW50OyBtYXJnaW46IC45cmVtIDAgLjRyZW0gIWltcG9ydGFudDsgfQoubnptLWNhcmQgcCB7IGNvbG9yOiB2YXIoLS1uem0tbXV0ZWQpOyBtYXJnaW46IDA7IGZvbnQtc2l6ZTogLjk4cmVtOyB9Ci5uem0tY2FyZC0tc2t5IHsgYmFja2dyb3VuZDogdmFyKC0tbnptLXNreS0yKTsgfQoubnptLWljbyB7IHdpZHRoOiA1MnB4OyBoZWlnaHQ6IDUycHg7IGJvcmRlci1yYWRpdXM6IDE1cHg7IGJhY2tncm91bmQ6IHZhcigtLW56bS1za3kpOyBkaXNwbGF5OiBncmlkOyBwbGFjZS1pdGVtczogY2VudGVyOyBjb2xvcjogdmFyKC0tbnptLWJsdWUpOyB9Ci5uem0taWNvIHN2ZyB7IHdpZHRoOiAyNHB4OyBoZWlnaHQ6IDI0cHg7IGZpbGw6IG5vbmU7IHN0cm9rZTogY3VycmVudENvbG9yOyBzdHJva2Utd2lkdGg6IDI7IHN0cm9rZS1saW5lY2FwOiByb3VuZDsgc3Ryb2tlLWxpbmVqb2luOiByb3VuZDsgfQoubnptLWljby0tZGFyayB7IGJhY2tncm91bmQ6IHJnYmEoMjU1LCAyNTUsIDI1NSwgLjEpOyBjb2xvcjogIzlGRDNGMjsgfQoubnptLWdyaWQtY2FyZHMgeyBnYXA6IDEuMjVyZW0gIWltcG9ydGFudDsgfQoKLm56bS1pbWctcm91bmRlZCBpbWcsIC5uem0taW1nLXJvdW5kZWQgeyBib3JkZXItcmFkaXVzOiB2YXIoLS1uem0tcmFkaXVzKTsgb3ZlcmZsb3c6IGhpZGRlbjsgfQoubnptLWltZy1yb3VuZGVkIGltZyB7IHdpZHRoOiAxMDAlOyBvYmplY3QtZml0OiBjb3ZlcjsgfQoubnptLWltZy10YWxsIGltZyB7IGFzcGVjdC1yYXRpbzogNC81OyBvYmplY3QtZml0OiBjb3ZlcjsgfQpAbWVkaWEgKG1heC13aWR0aDogNzgxcHgpIHsgLm56bS1pbWctdGFsbCBpbWcgeyBhc3BlY3QtcmF0aW86IDQvMzsgfSB9Ci5uem0taW1nLXdpZGUgaW1nIHsgYXNwZWN0LXJhdGlvOiAxNi8xMDsgb2JqZWN0LWZpdDogY292ZXI7IH0KCi5uem0tY2hlY2tzIHsgbGlzdC1zdHlsZTogbm9uZTsgcGFkZGluZzogMCAhaW1wb3J0YW50OyBtYXJnaW46IDEuMjVyZW0gMCAhaW1wb3J0YW50OyBkaXNwbGF5OiBncmlkOyBnYXA6IC43cmVtOyB9Ci5uem0tY2hlY2tzIGxpIHsgcG9zaXRpb246IHJlbGF0aXZlOyBwYWRkaW5nLWxlZnQ6IDJyZW07IH0KLm56bS1jaGVja3MgbGk6OmJlZm9yZSB7IGNvbnRlbnQ6ICIiOyBwb3NpdGlvbjogYWJzb2x1dGU7IGxlZnQ6IDA7IHRvcDogLjJyZW07IHdpZHRoOiAxLjNyZW07IGhlaWdodDogMS4zcmVtOyBib3JkZXItcmFkaXVzOiA1MCU7IGJhY2tncm91bmQ6IHZhcigtLW56bS1za3kpIHVybCgiZGF0YTppbWFnZS9zdmcreG1sLCUzQ3N2ZyB4bWxucz0naHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmcnIHZpZXdCb3g9JzAgMCAyNCAyNCcgZmlsbD0nbm9uZScgc3Ryb2tlPSclMjMyNzQ3OUQnIHN0cm9rZS13aWR0aD0nMycgc3Ryb2tlLWxpbmVjYXA9J3JvdW5kJyBzdHJva2UtbGluZWpvaW49J3JvdW5kJyUzRSUzQ3BhdGggZD0nTTUgMTJsNSA1TDIwIDcnLyUzRSUzQy9zdmclM0UiKSBjZW50ZXIvNjIlIG5vLXJlcGVhdDsgfQoKLyogLS0tLS0tLS0tLSBEYXJrIGJhbmQgLyBDVEEgLS0tLS0tLS0tLSAqLwoubnptLWJhbmQgeyBiYWNrZ3JvdW5kOiB2YXIoLS1uem0tbmF2eSk7IGNvbG9yOiAjQzlENUYyOyBwb3NpdGlvbjogcmVsYXRpdmU7IG92ZXJmbG93OiBoaWRkZW47IH0KLm56bS1iYW5kOjpiZWZvcmUgeyBjb250ZW50OiAiIjsgcG9zaXRpb246IGFic29sdXRlOyBpbnNldDogYXV0byAtMTAlIC02MCUgYXV0bzsgd2lkdGg6IDYyMHB4OyBoZWlnaHQ6IDYyMHB4OyBib3JkZXItcmFkaXVzOiA1MCU7IGJhY2tncm91bmQ6IHJhZGlhbC1ncmFkaWVudChjbG9zZXN0LXNpZGUsIHJnYmEoNzUsIDE2NiwgMjIwLCAuMjgpLCB0cmFuc3BhcmVudCk7IHBvaW50ZXItZXZlbnRzOiBub25lOyB9Ci5uem0tYmFuZCBoMiwgLm56bS1iYW5kIGgzIHsgY29sb3I6ICNmZmY7IH0KLm56bS1iYW5kIC5uem0tZXllYnJvdyB7IGNvbG9yOiAjOUZEM0YyICFpbXBvcnRhbnQ7IH0KLm56bS1iYW5kIHAgeyBjb2xvcjogI0M5RDVGMjsgfQoubnptLWJhbmQgLm56bS1jYXJkIHsgYmFja2dyb3VuZDogcmdiYSgyNTUsIDI1NSwgMjU1LCAuMDUpOyBib3JkZXItY29sb3I6IHJnYmEoMjU1LCAyNTUsIDI1NSwgLjEyKTsgfQoubnptLWJhbmQgLm56bS1jYXJkIGgzIHsgY29sb3I6ICNmZmY7IH0KLm56bS1iYW5kIC5uem0tY2FyZCBwIHsgY29sb3I6ICNCOEM2RUE7IH0KLm56bS1jdGEgeyBiYWNrZ3JvdW5kOiBsaW5lYXItZ3JhZGllbnQoMTIwZGVnLCB2YXIoLS1uem0tYmx1ZSkgMCUsIHZhcigtLW56bS1ibHVlLWRhcmspIDEwMCUpOyBib3JkZXItcmFkaXVzOiBjYWxjKHZhcigtLW56bS1yYWRpdXMpICsgNnB4KTsgY29sb3I6ICNmZmY7IHBhZGRpbmc6IGNsYW1wKDJyZW0sIDV2dywgMy41cmVtKSAhaW1wb3J0YW50OyBwb3NpdGlvbjogcmVsYXRpdmU7IG92ZXJmbG93OiBoaWRkZW47IH0KLm56bS1jdGE6OmFmdGVyIHsgY29udGVudDogIiI7IHBvc2l0aW9uOiBhYnNvbHV0ZTsgcmlnaHQ6IC04MHB4OyB0b3A6IC04MHB4OyB3aWR0aDogMzIwcHg7IGhlaWdodDogMzIwcHg7IGJvcmRlci1yYWRpdXM6IDUwJTsgYm9yZGVyOiA1MHB4IHNvbGlkIHJnYmEoMjU1LCAyNTUsIDI1NSwgLjA2KTsgcG9pbnRlci1ldmVudHM6IG5vbmU7IH0KLm56bS1jdGEgaDIgeyBjb2xvcjogI2ZmZjsgbWFyZ2luLXRvcDogMDsgfQoubnptLWN0YSBwIHsgY29sb3I6ICNEOUUyRjc7IH0KCi8qIC0tLS0tLS0tLS0gR3JvdXAgZmFjaWxpdGllcyAtLS0tLS0tLS0tICovCi5uem0tZmFjIHsgZGlzcGxheTogYmxvY2s7IGJhY2tncm91bmQ6ICNmZmY7IGJvcmRlcjogMXB4IHNvbGlkIHZhcigtLW56bS1saW5lKTsgYm9yZGVyLXJhZGl1czogdmFyKC0tbnptLXJhZGl1cyk7IG92ZXJmbG93OiBoaWRkZW47IHRleHQtZGVjb3JhdGlvbjogbm9uZSAhaW1wb3J0YW50OyBjb2xvcjogdmFyKC0tbnptLWluayk7IGhlaWdodDogMTAwJTsgdHJhbnNpdGlvbjogYm94LXNoYWRvdyAuMTVzLCB0cmFuc2Zvcm0gLjE1czsgfQoubnptLWZhYzpob3ZlciB7IGJveC1zaGFkb3c6IHZhcigtLW56bS1zaGFkb3cpOyB0cmFuc2Zvcm06IHRyYW5zbGF0ZVkoLTNweCk7IH0KLm56bS1mYWMgaW1nIHsgd2lkdGg6IDEwMCU7IGFzcGVjdC1yYXRpbzogMTYvMTA7IG9iamVjdC1maXQ6IGNvdmVyOyBkaXNwbGF5OiBibG9jazsgfQoubnptLWZhYyBkaXYgeyBwYWRkaW5nOiAxLjI1cmVtIDEuNHJlbSAxLjRyZW07IH0KLm56bS1mYWMgc3Ryb25nIHsgZGlzcGxheTogYmxvY2s7IGZvbnQtc2l6ZTogMS4xcmVtOyB9Ci5uem0tZmFjIHNtYWxsIHsgY29sb3I6IHZhcigtLW56bS1tdXRlZCk7IGRpc3BsYXk6IGJsb2NrOyBtYXJnaW4tdG9wOiAuMjVyZW07IH0KLm56bS1mYWNzIHsgZGlzcGxheTogZ3JpZDsgZ3JpZC10ZW1wbGF0ZS1jb2x1bW5zOiByZXBlYXQoMywgMWZyKTsgZ2FwOiAxLjI1cmVtOyB9CkBtZWRpYSAobWF4LXdpZHRoOiA4NjBweCkgeyAubnptLWZhY3MgeyBncmlkLXRlbXBsYXRlLWNvbHVtbnM6IDFmcjsgfSB9CgovKiAtLS0tLS0tLS0tIFBvc3RzIC0tLS0tLS0tLS0gKi8KLm56bS1wb3N0cyAud3AtYmxvY2stcG9zdCB7IGJhY2tncm91bmQ6ICNmZmY7IGJvcmRlcjogMXB4IHNvbGlkIHZhcigtLW56bS1saW5lKTsgYm9yZGVyLXJhZGl1czogdmFyKC0tbnptLXJhZGl1cyk7IG92ZXJmbG93OiBoaWRkZW47IGRpc3BsYXk6IGZsZXg7IGZsZXgtZGlyZWN0aW9uOiBjb2x1bW47IH0KLm56bS1wb3N0cyAud3AtYmxvY2stcG9zdC1mZWF0dXJlZC1pbWFnZSB7IG1hcmdpbjogMCAhaW1wb3J0YW50OyB9Ci5uem0tcG9zdHMgLndwLWJsb2NrLXBvc3QtZmVhdHVyZWQtaW1hZ2UgaW1nIHsgYXNwZWN0LXJhdGlvOiAxNi8xMDsgb2JqZWN0LWZpdDogY292ZXI7IHdpZHRoOiAxMDAlOyB9Ci5uem0tcG9zdHMgLm56bS1wb3N0LWJvZHkgeyBwYWRkaW5nOiAxLjI1cmVtIDEuNHJlbSAxLjVyZW0gIWltcG9ydGFudDsgfQoubnptLXBvc3RzIC53cC1ibG9jay1wb3N0LXRpdGxlIHsgZm9udC1zaXplOiAxLjE1cmVtICFpbXBvcnRhbnQ7IG1hcmdpbjogLjM1cmVtIDAgLjVyZW0gIWltcG9ydGFudDsgfQoubnptLXBvc3RzIC53cC1ibG9jay1wb3N0LXRpdGxlIGEgeyBjb2xvcjogdmFyKC0tbnptLWluayk7IHRleHQtZGVjb3JhdGlvbjogbm9uZTsgfQoubnptLXBvc3RzIC53cC1ibG9jay1wb3N0LXRpdGxlIGE6aG92ZXIgeyBjb2xvcjogdmFyKC0tbnptLWJsdWUpOyB9Ci5uem0tcG9zdHMgLndwLWJsb2NrLXBvc3QtZGF0ZSB7IGZvbnQtc2l6ZTogLjg0cmVtOyBjb2xvcjogdmFyKC0tbnptLW11dGVkKTsgfQoubnptLXBvc3RzIC53cC1ibG9jay1wb3N0LWV4Y2VycHQgeyBjb2xvcjogdmFyKC0tbnptLW11dGVkKTsgZm9udC1zaXplOiAuOTVyZW07IH0KLm56bS1wb3N0cyAud3AtYmxvY2stcG9zdC1leGNlcnB0X19tb3JlLWxpbmsgeyBmb250LXdlaWdodDogNjAwOyB0ZXh0LWRlY29yYXRpb246IG5vbmU7IH0KLm56bS1wb3N0cyAud3AtYmxvY2stcG9zdC1mZWF0dXJlZC1pbWFnZTplbXB0eSwgLm56bS1wb3N0cyAud3AtYmxvY2stcG9zdC1mZWF0dXJlZC1pbWFnZTpub3QoOmhhcyhpbWcpKSB7IGRpc3BsYXk6IG5vbmU7IH0KCi8qIC0tLS0tLS0tLS0gUGFnZSBoZXJvIChpbm5lciBwYWdlcykgLS0tLS0tLS0tLSAqLwoubnptLXBhZ2VoZXJvIHsgYmFja2dyb3VuZDogbGluZWFyLWdyYWRpZW50KDE4MGRlZywgdmFyKC0tbnptLXNreSkgMCUsIHZhcigtLW56bS1za3ktMikgMTAwJSk7IGJvcmRlci1ib3R0b206IDFweCBzb2xpZCB2YXIoLS1uem0tbGluZSk7IHBvc2l0aW9uOiByZWxhdGl2ZTsgb3ZlcmZsb3c6IGhpZGRlbjsgfQoubnptLXBhZ2VoZXJvOjphZnRlciB7IGNvbnRlbnQ6ICIiOyBwb3NpdGlvbjogYWJzb2x1dGU7IHJpZ2h0OiAtMTIwcHg7IHRvcDogLTE2MHB4OyB3aWR0aDogNDIwcHg7IGhlaWdodDogNDIwcHg7IGJvcmRlci1yYWRpdXM6IDUwJTsgYm9yZGVyOiA3MHB4IHNvbGlkIHJnYmEoMzksIDcxLCAxNTcsIC4wNSk7IHBvaW50ZXItZXZlbnRzOiBub25lOyB9Ci5uem0tcGFnZWhlcm8gLndwLWJsb2NrLXBvc3QtdGl0bGUgeyBmb250LXNpemU6IGNsYW1wKDJyZW0sIDQuNHZ3LCAzLjJyZW0pICFpbXBvcnRhbnQ7IG1hcmdpbi10b3A6IDAgIWltcG9ydGFudDsgbWFyZ2luLWJvdHRvbTogMCAhaW1wb3J0YW50OyB9Ci5uem0tcGFnZWhlcm86bm90KC53cC1ibG9jay1jb3ZlcikgeyBwYWRkaW5nLWxlZnQ6IG1heChjbGFtcCgxOHB4LCA0dncsIDMycHgpLCBjYWxjKCgxMDAlIC0gdmFyKC0tbnptLW1heCkpIC8gMikpICFpbXBvcnRhbnQ7IHBhZGRpbmctcmlnaHQ6IG1heChjbGFtcCgxOHB4LCA0dncsIDMycHgpLCBjYWxjKCgxMDAlIC0gdmFyKC0tbnptLW1heCkpIC8gMikpICFpbXBvcnRhbnQ7IH0KLm56bS1oZXJvIC53cC1ibG9jay1jb3Zlcl9faW5uZXItY29udGFpbmVyID4gKiwgLm56bS1wYWdlaGVyby0taW1hZ2UgLndwLWJsb2NrLWNvdmVyX19pbm5lci1jb250YWluZXIgPiAqIHsgbWFyZ2luLWxlZnQ6IDAgIWltcG9ydGFudDsgbWFyZ2luLXJpZ2h0OiAwICFpbXBvcnRhbnQ7IH0KLm56bS1wYWdlaGVyb19fdGFnIHsgZm9udC1zaXplOiBjbGFtcCgxLjA1cmVtLCAxLjZ2dywgMS4ycmVtKTsgY29sb3I6IHZhcigtLW56bS1tdXRlZCk7IG1hcmdpbi10b3A6IC45cmVtICFpbXBvcnRhbnQ7IG1hcmdpbi1ib3R0b206IDAgIWltcG9ydGFudDsgbWF4LXdpZHRoOiA2NDBweDsgfQoubnptLXBhZ2VoZXJvLS1pbWFnZSB7IGJhY2tncm91bmQ6IHZhcigtLW56bS1uYXZ5KTsgYm9yZGVyLWJvdHRvbTogMDsgfQoubnptLXBhZ2VoZXJvLS1pbWFnZSAud3AtYmxvY2stY292ZXJfX2lubmVyLWNvbnRhaW5lciB7IG1heC13aWR0aDogdmFyKC0tbnptLW1heCkgIWltcG9ydGFudDsgd2lkdGg6IDEwMCU7IH0KLm56bS1wYWdlaGVyby0taW1hZ2UgLndwLWJsb2NrLXBvc3QtdGl0bGUgeyBjb2xvcjogI2ZmZjsgfQoubnptLXBhZ2VoZXJvLS1pbWFnZSAubnptLXBhZ2VoZXJvX190YWcgeyBjb2xvcjogI0Q5RTJGNzsgfQoubnptLXBhZ2VoZXJvLS1pbWFnZSAubnptLWV5ZWJyb3csIC5uem0tcGFnZWhlcm8tLWltYWdlIC5uem0tZXllYnJvdyBhIHsgY29sb3I6ICM5RkQzRjIgIWltcG9ydGFudDsgfQoKLyogLS0tLS0tLS0tLSBQYWdlIGNvbnRlbnQgKGNvbnZlcnRlZCBFbmZvbGQgY29udGVudCkgLS0tLS0tLS0tLSAqLwoubnptLWNvbnRlbnQgeyBmb250LXNpemU6IDEuMDRyZW07IH0KLm56bS1jb250ZW50ID4gKiArICogeyBtYXJnaW4tdG9wOiAxLjE1ZW07IH0KLm56bS1jb250ZW50IGgyIHsgZm9udC1zaXplOiBjbGFtcCgxLjU1cmVtLCAyLjZ2dywgMi4wNXJlbSkgIWltcG9ydGFudDsgbWFyZ2luLXRvcDogMi4yZW0gIWltcG9ydGFudDsgfQoubnptLWNvbnRlbnQgaDMgeyBmb250LXNpemU6IGNsYW1wKDEuMjVyZW0sIDJ2dywgMS40NXJlbSkgIWltcG9ydGFudDsgbWFyZ2luLXRvcDogMS44ZW0gIWltcG9ydGFudDsgfQoubnptLWNvbnRlbnQgaDQgeyBmb250LXNpemU6IDEuMTJyZW0gIWltcG9ydGFudDsgbWFyZ2luLXRvcDogMS41ZW0gIWltcG9ydGFudDsgfQoubnptLWNvbnRlbnQgPiBoMjpmaXJzdC1jaGlsZCwgLm56bS1jb250ZW50ID4gaDM6Zmlyc3QtY2hpbGQsIC5uem0tY29udGVudCA+IDpmaXJzdC1jaGlsZCB7IG1hcmdpbi10b3A6IDAgIWltcG9ydGFudDsgfQoubnptLWNvbnRlbnQgdWwsIC5uem0tY29udGVudCBvbCB7IHBhZGRpbmctbGVmdDogMS4zcmVtOyB9Ci5uem0tY29udGVudCBsaSB7IG1hcmdpbjogLjNyZW0gMDsgfQoubnptLWNvbnRlbnQgdWwgbGk6Om1hcmtlciB7IGNvbG9yOiB2YXIoLS1uem0tYmx1ZSk7IH0KLm56bS1jb250ZW50IGZpZ3VyZS53cC1ibG9jay1pbWFnZSBpbWcgeyBib3JkZXItcmFkaXVzOiB2YXIoLS1uem0tcmFkaXVzLXNtKTsgfQoubnptLWNvbnRlbnQgLndwLWJsb2NrLXRhYmxlIHsgb3ZlcmZsb3cteDogYXV0bzsgLXdlYmtpdC1vdmVyZmxvdy1zY3JvbGxpbmc6IHRvdWNoOyB9Ci5uem0tY29udGVudCAud3AtYmxvY2stdGFibGUgdGFibGU6aGFzKHRyID4gOm50aC1jaGlsZCg0KSkgeyBtaW4td2lkdGg6IDY0MHB4OyB9Ci5uem0tdGljayB7IGNvbG9yOiAjMUZBRjVBOyBmb250LXdlaWdodDogNzAwOyBmb250LXNpemU6IDEuMXJlbTsgfQoubnptLWNvbnRlbnQgLndwLWJsb2NrLXRhYmxlIHRhYmxlIHsgYm9yZGVyLWNvbGxhcHNlOiBzZXBhcmF0ZTsgYm9yZGVyLXNwYWNpbmc6IDA7IGJvcmRlcjogMXB4IHNvbGlkIHZhcigtLW56bS1saW5lKTsgYm9yZGVyLXJhZGl1czogdmFyKC0tbnptLXJhZGl1cy1zbSk7IG92ZXJmbG93OiBoaWRkZW47IHdpZHRoOiAxMDAlOyB9Ci5uem0tY29udGVudCAud3AtYmxvY2stdGFibGUgdGQsIC5uem0tY29udGVudCAud3AtYmxvY2stdGFibGUgdGggeyBib3JkZXI6IDA7IGJvcmRlci1ib3R0b206IDFweCBzb2xpZCB2YXIoLS1uem0tbGluZSk7IHBhZGRpbmc6IC43NXJlbSAxcmVtOyB0ZXh0LWFsaWduOiBsZWZ0OyB2ZXJ0aWNhbC1hbGlnbjogdG9wOyB9Ci5uem0tY29udGVudCAud3AtYmxvY2stdGFibGUgdHI6bGFzdC1jaGlsZCB0ZCB7IGJvcmRlci1ib3R0b206IDA7IH0KLm56bS1jb250ZW50IC53cC1ibG9jay10YWJsZSB0aGVhZCB0aCwgLm56bS1jb250ZW50IC53cC1ibG9jay10YWJsZSB0cjpmaXJzdC1jaGlsZCB0aCB7IGJhY2tncm91bmQ6IHZhcigtLW56bS1za3kpOyBjb2xvcjogdmFyKC0tbnptLWluayk7IGZvbnQtd2VpZ2h0OiA3MDA7IH0KLm56bS1jb250ZW50IC53cC1ibG9jay10YWJsZSB0Ym9keSB0cjpudGgtY2hpbGQoZXZlbikgdGQgeyBiYWNrZ3JvdW5kOiB2YXIoLS1uem0tc2t5LTIpOyB9Ci5uem0tY29udGVudCAud3AtYmxvY2stY29sdW1ucyB7IGdhcDogMnJlbTsgfQoubnptLWNvbnRlbnQgLndwLWJsb2NrLWdhbGxlcnkgaW1nIHsgYm9yZGVyLXJhZGl1czogMTJweDsgfQoKZGV0YWlscy53cC1ibG9jay1kZXRhaWxzIHsgYm9yZGVyOiAxcHggc29saWQgdmFyKC0tbnptLWxpbmUpOyBib3JkZXItcmFkaXVzOiB2YXIoLS1uem0tcmFkaXVzLXNtKTsgcGFkZGluZzogMCAhaW1wb3J0YW50OyBiYWNrZ3JvdW5kOiAjZmZmOyBtYXJnaW4tdG9wOiAuN3JlbSAhaW1wb3J0YW50OyBvdmVyZmxvdzogaGlkZGVuOyB9CmRldGFpbHMud3AtYmxvY2stZGV0YWlscyA+IHN1bW1hcnkgeyBjdXJzb3I6IHBvaW50ZXI7IHBhZGRpbmc6IDFyZW0gM3JlbSAxcmVtIDEuMnJlbTsgZm9udC13ZWlnaHQ6IDYwMDsgbGlzdC1zdHlsZTogbm9uZTsgcG9zaXRpb246IHJlbGF0aXZlOyB9CmRldGFpbHMud3AtYmxvY2stZGV0YWlscyA+IHN1bW1hcnk6Oi13ZWJraXQtZGV0YWlscy1tYXJrZXIgeyBkaXNwbGF5OiBub25lOyB9CmRldGFpbHMud3AtYmxvY2stZGV0YWlscyA+IHN1bW1hcnk6OmFmdGVyIHsgY29udGVudDogIiI7IHBvc2l0aW9uOiBhYnNvbHV0ZTsgcmlnaHQ6IDEuMnJlbTsgdG9wOiA1MCU7IHdpZHRoOiAxMHB4OyBoZWlnaHQ6IDEwcHg7IGJvcmRlci1yaWdodDogMnB4IHNvbGlkIHZhcigtLW56bS1ibHVlKTsgYm9yZGVyLWJvdHRvbTogMnB4IHNvbGlkIHZhcigtLW56bS1ibHVlKTsgdHJhbnNmb3JtOiB0cmFuc2xhdGVZKC03MCUpIHJvdGF0ZSg0NWRlZyk7IHRyYW5zaXRpb246IHRyYW5zZm9ybSAuMnM7IH0KZGV0YWlscy53cC1ibG9jay1kZXRhaWxzW29wZW5dID4gc3VtbWFyeTo6YWZ0ZXIgeyB0cmFuc2Zvcm06IHRyYW5zbGF0ZVkoLTMwJSkgcm90YXRlKC0xMzVkZWcpOyB9CmRldGFpbHMud3AtYmxvY2stZGV0YWlsc1tvcGVuXSA+IHN1bW1hcnkgeyBiYWNrZ3JvdW5kOiB2YXIoLS1uem0tc2t5LTIpOyBib3JkZXItYm90dG9tOiAxcHggc29saWQgdmFyKC0tbnptLWxpbmUpOyB9CmRldGFpbHMud3AtYmxvY2stZGV0YWlscyA+IDpub3Qoc3VtbWFyeSkgeyBwYWRkaW5nLWxlZnQ6IDEuMnJlbTsgcGFkZGluZy1yaWdodDogMS4ycmVtOyB9CmRldGFpbHMud3AtYmxvY2stZGV0YWlscyA+IDpub3Qoc3VtbWFyeSk6bGFzdC1jaGlsZCB7IHBhZGRpbmctYm90dG9tOiAxLjFyZW07IH0KZGV0YWlscy53cC1ibG9jay1kZXRhaWxzID4gc3VtbWFyeSArICogeyBtYXJnaW4tdG9wOiAxcmVtOyB9CgovKiB0YWJzIGNvbnZlcnRlZCBmcm9tIEVuZm9sZCB0YWIgc2VjdGlvbnMgKi8KLm56bS10YWJwYW5lbCB7IGJvcmRlci1sZWZ0OiAzcHggc29saWQgdmFyKC0tbnptLWJsdWUpOyBwYWRkaW5nLWxlZnQ6IDEuMjVyZW0gIWltcG9ydGFudDsgfQoKLyogLS0tLS0tLS0tLSBEZXBhcnRtZW50IGxheW91dCAtLS0tLS0tLS0tICovCi5uem0tZGVwdC1sYXlvdXQgeyBnYXA6IGNsYW1wKDEuNzVyZW0sIDR2dywgMy41cmVtKSAhaW1wb3J0YW50OyB9Ci5uem0tYXNpZGUgeyBwb3NpdGlvbjogc3RpY2t5OyB0b3A6IDEyMHB4OyB9CkBtZWRpYSAobWF4LXdpZHRoOiA3ODFweCkgeyAubnptLWFzaWRlIHsgcG9zaXRpb246IHN0YXRpYzsgfSB9Ci5uem0tYXNpZGVfX2NhcmQgeyBiYWNrZ3JvdW5kOiB2YXIoLS1uem0tc2t5LTIpOyBib3JkZXI6IDFweCBzb2xpZCB2YXIoLS1uem0tbGluZSk7IGJvcmRlci1yYWRpdXM6IHZhcigtLW56bS1yYWRpdXMpOyBwYWRkaW5nOiAxLjRyZW0gIWltcG9ydGFudDsgbWFyZ2luLWJvdHRvbTogMS4yNXJlbSAhaW1wb3J0YW50OyB9Ci5uem0tYXNpZGVfX2NhcmQgaDMgeyBmb250LXNpemU6IDEuMXJlbSAhaW1wb3J0YW50OyBtYXJnaW46IDAgMCAuNXJlbSAhaW1wb3J0YW50OyB9Ci5uem0tYXNpZGVfX2NhcmQgcCB7IGZvbnQtc2l6ZTogLjk0cmVtOyBjb2xvcjogdmFyKC0tbnptLW11dGVkKTsgfQoubnptLWFzaWRlX19jYXJkLS1kYXJrIHsgYmFja2dyb3VuZDogdmFyKC0tbnptLW5hdnkpOyBib3JkZXItY29sb3I6IHZhcigtLW56bS1uYXZ5KTsgY29sb3I6ICNDOUQ1RjI7IH0KLm56bS1hc2lkZV9fY2FyZC0tZGFyayBoMyB7IGNvbG9yOiAjZmZmOyB9Ci5uem0tYXNpZGVfX2NhcmQtLWRhcmsgcCB7IGNvbG9yOiAjQzlENUYyOyB9Ci5uem0tYXNpZGVfX2NhcmQgLm56bS1idG4geyB3aWR0aDogMTAwJTsgbWFyZ2luLXRvcDogLjZyZW07IH0KLm56bS1hc2lkZV9fY2FyZC0tZGFyayAubnptLWJ0bi0tZ2hvc3QgeyBjb2xvcjogI2ZmZiAhaW1wb3J0YW50OyBib3JkZXItY29sb3I6IHJnYmEoMjU1LCAyNTUsIDI1NSwgLjQ1KTsgfQoubnptLWFzaWRlX19jYXJkLS1kYXJrIC5uem0tYnRuLS1naG9zdDpob3ZlciB7IGJhY2tncm91bmQ6IHJnYmEoMjU1LCAyNTUsIDI1NSwgLjA4KTsgfQoubnptLWRlcHRuYXYgZGV0YWlscyB7IGJvcmRlci1ib3R0b206IDFweCBzb2xpZCB2YXIoLS1uem0tbGluZSk7IH0KLm56bS1kZXB0bmF2IHN1bW1hcnkgeyBjdXJzb3I6IHBvaW50ZXI7IGZvbnQtd2VpZ2h0OiA2MDA7IHBhZGRpbmc6IC43cmVtIDA7IGxpc3Qtc3R5bGU6IG5vbmU7IGRpc3BsYXk6IGZsZXg7IGp1c3RpZnktY29udGVudDogc3BhY2UtYmV0d2VlbjsgYWxpZ24taXRlbXM6IGNlbnRlcjsgZm9udC1zaXplOiAuOTZyZW07IH0KLm56bS1kZXB0bmF2IHN1bW1hcnk6Oi13ZWJraXQtZGV0YWlscy1tYXJrZXIgeyBkaXNwbGF5OiBub25lOyB9Ci5uem0tZGVwdG5hdiBzdW1tYXJ5OjphZnRlciB7IGNvbnRlbnQ6ICIrIjsgY29sb3I6IHZhcigtLW56bS1ibHVlKTsgZm9udC13ZWlnaHQ6IDUwMDsgZm9udC1zaXplOiAxLjJyZW07IH0KLm56bS1kZXB0bmF2IGRldGFpbHNbb3Blbl0gc3VtbWFyeTo6YWZ0ZXIgeyBjb250ZW50OiAi4oCTIjsgfQoubnptLWRlcHRuYXYgdWwgeyBsaXN0LXN0eWxlOiBub25lOyBtYXJnaW46IDAgMCAuN3JlbTsgcGFkZGluZzogMDsgfQoubnptLWRlcHRuYXYgbGkgYSB7IGRpc3BsYXk6IGJsb2NrOyBwYWRkaW5nOiAuMzJyZW0gLjdyZW07IGJvcmRlci1yYWRpdXM6IDhweDsgY29sb3I6IHZhcigtLW56bS1tdXRlZCk7IHRleHQtZGVjb3JhdGlvbjogbm9uZTsgZm9udC1zaXplOiAuOTNyZW07IH0KLm56bS1kZXB0bmF2IGxpIGE6aG92ZXIgeyBiYWNrZ3JvdW5kOiAjZmZmOyBjb2xvcjogdmFyKC0tbnptLWJsdWUpOyB9Ci5uem0tZGVwdG5hdiBsaSBhW2FyaWEtY3VycmVudD0icGFnZSJdIHsgYmFja2dyb3VuZDogdmFyKC0tbnptLWJsdWUpOyBjb2xvcjogI2ZmZjsgZm9udC13ZWlnaHQ6IDYwMDsgfQoubnptLWRlcHRuYXZfX2FsbCB7IGRpc3BsYXk6IGlubGluZS1ibG9jazsgbWFyZ2luLXRvcDogLjlyZW07IGZvbnQtd2VpZ2h0OiA2MDA7IGZvbnQtc2l6ZTogLjkzcmVtOyB0ZXh0LWRlY29yYXRpb246IG5vbmU7IH0KCi8qIC0tLS0tLS0tLS0gRG9jdG9ycyAtLS0tLS0tLS0tICovCi5uem0tZG9jdG9yc19fdGl0bGUgeyBmb250LXNpemU6IGNsYW1wKDEuNXJlbSwgMi42dncsIDJyZW0pICFpbXBvcnRhbnQ7IG1hcmdpbjogM3JlbSAwIDEuMjVyZW0gIWltcG9ydGFudDsgfQoubnptLWRvYy10b29scyB7IGRpc3BsYXk6IGdyaWQ7IGdhcDogMXJlbTsgbWFyZ2luLWJvdHRvbTogMS43NXJlbTsgfQoubnptLWRvYy1zZWFyY2ggeyB3aWR0aDogMTAwJTsgbWF4LXdpZHRoOiA0NjBweDsgcGFkZGluZzogLjg1cmVtIDEuMXJlbSAuODVyZW0gMi44cmVtOyBib3JkZXI6IDFweCBzb2xpZCB2YXIoLS1uem0tbGluZSk7IGJvcmRlci1yYWRpdXM6IDk5OXB4OyBmb250OiBpbmhlcml0OyBiYWNrZ3JvdW5kOiAjZmZmIHVybCgiZGF0YTppbWFnZS9zdmcreG1sLCUzQ3N2ZyB4bWxucz0naHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmcnIHZpZXdCb3g9JzAgMCAyNCAyNCcgZmlsbD0nbm9uZScgc3Ryb2tlPSclMjM1NjYxN0UnIHN0cm9rZS13aWR0aD0nMiclM0UlM0NjaXJjbGUgY3g9JzExJyBjeT0nMTEnIHI9JzcnLyUzRSUzQ3BhdGggZD0nTTIwIDIwbC0zLjUtMy41Jy8lM0UlM0Mvc3ZnJTNFIikgMXJlbSBjZW50ZXIvMThweCBuby1yZXBlYXQ7IH0KLm56bS1kb2Mtc2VhcmNoOmZvY3VzIHsgb3V0bGluZTogbm9uZTsgYm9yZGVyLWNvbG9yOiB2YXIoLS1uem0tYmx1ZSk7IGJveC1zaGFkb3c6IDAgMCAwIDRweCByZ2JhKDM5LCA3MSwgMTU3LCAuMTIpOyB9Ci5uem0tY2hpcHMgeyBkaXNwbGF5OiBmbGV4OyBmbGV4LXdyYXA6IHdyYXA7IGdhcDogLjVyZW07IH0KLm56bS1jaGlwIHsgZm9udDogaW5oZXJpdDsgZm9udC1zaXplOiAuODhyZW07IHBhZGRpbmc6IC40NXJlbSAuOTVyZW07IGJvcmRlci1yYWRpdXM6IDk5OXB4OyBib3JkZXI6IDFweCBzb2xpZCB2YXIoLS1uem0tbGluZSk7IGJhY2tncm91bmQ6ICNmZmY7IGNvbG9yOiB2YXIoLS1uem0taW5rKTsgY3Vyc29yOiBwb2ludGVyOyB0cmFuc2l0aW9uOiBhbGwgLjE1czsgfQoubnptLWNoaXA6aG92ZXIgeyBib3JkZXItY29sb3I6IHZhcigtLW56bS1ibHVlKTsgY29sb3I6IHZhcigtLW56bS1ibHVlKTsgfQoubnptLWNoaXAuaXMtYWN0aXZlIHsgYmFja2dyb3VuZDogdmFyKC0tbnptLWJsdWUpOyBib3JkZXItY29sb3I6IHZhcigtLW56bS1ibHVlKTsgY29sb3I6ICNmZmY7IH0KLm56bS1kb2MtZ3JpZCB7IGRpc3BsYXk6IGdyaWQ7IGdyaWQtdGVtcGxhdGUtY29sdW1uczogcmVwZWF0KGF1dG8tZmlsbCwgbWlubWF4KDIyMHB4LCAxZnIpKTsgZ2FwOiAxLjI1cmVtOyB9Ci5uem0tZGVwdC1sYXlvdXQgLm56bS1kb2MtZ3JpZCB7IGdyaWQtdGVtcGxhdGUtY29sdW1uczogcmVwZWF0KGF1dG8tZmlsbCwgbWlubWF4KDE5MHB4LCAxZnIpKTsgfQoubnptLWRvYyB7IGRpc3BsYXk6IGZsZXg7IGZsZXgtZGlyZWN0aW9uOiBjb2x1bW47IGJhY2tncm91bmQ6ICNmZmY7IGJvcmRlcjogMXB4IHNvbGlkIHZhcigtLW56bS1saW5lKTsgYm9yZGVyLXJhZGl1czogdmFyKC0tbnptLXJhZGl1cy1zbSk7IG92ZXJmbG93OiBoaWRkZW47IHRleHQtZGVjb3JhdGlvbjogbm9uZSAhaW1wb3J0YW50OyBjb2xvcjogdmFyKC0tbnptLWluayk7IHRyYW5zaXRpb246IGJveC1zaGFkb3cgLjE1cywgdHJhbnNmb3JtIC4xNXM7IH0KLm56bS1kb2NbaGlkZGVuXSB7IGRpc3BsYXk6IG5vbmU7IH0KLm56bS1kb2M6aG92ZXIgeyBib3gtc2hhZG93OiB2YXIoLS1uem0tc2hhZG93LXNtKTsgdHJhbnNmb3JtOiB0cmFuc2xhdGVZKC0zcHgpOyB9Ci5uem0tZG9jX19waG90byB7IGFzcGVjdC1yYXRpbzogNC81OyBiYWNrZ3JvdW5kOiBsaW5lYXItZ3JhZGllbnQoMTgwZGVnLCB2YXIoLS1uem0tc2t5KSAwJSwgI2RmZThmOCAxMDAlKTsgZGlzcGxheTogYmxvY2s7IG92ZXJmbG93OiBoaWRkZW47IH0KLm56bS1kb2NfX3Bob3RvIGltZyB7IHdpZHRoOiAxMDAlOyBoZWlnaHQ6IDEwMCU7IG9iamVjdC1maXQ6IGNvdmVyOyBvYmplY3QtcG9zaXRpb246IHRvcCBjZW50ZXI7IGRpc3BsYXk6IGJsb2NrOyB9Ci5uem0tZG9jX19wbGFjZWhvbGRlciB7IGRpc3BsYXk6IGdyaWQ7IHBsYWNlLWl0ZW1zOiBjZW50ZXI7IGhlaWdodDogMTAwJTsgfQoubnptLWRvY19fcGxhY2Vob2xkZXIgc3ZnIHsgd2lkdGg6IDQwJTsgZmlsbDogbm9uZTsgc3Ryb2tlOiAjYThiOGRkOyBzdHJva2Utd2lkdGg6IDEuNDsgfQoubnptLWRvY19fYm9keSB7IHBhZGRpbmc6IDFyZW0gMS4xcmVtIDEuMTVyZW07IGRpc3BsYXk6IGdyaWQ7IGdhcDogLjJyZW07IH0KLm56bS1kb2NfX2JvZHkgc3Ryb25nIHsgZm9udC1zaXplOiAxcmVtOyBsaW5lLWhlaWdodDogMS4zOyB9Ci5uem0tZG9jX19qb2IgeyBjb2xvcjogdmFyKC0tbnptLW11dGVkKTsgZm9udC1zaXplOiAuODhyZW07IGxpbmUtaGVpZ2h0OiAxLjQ7IH0KLm56bS1kb2NfX2RlcHQgeyBjb2xvcjogdmFyKC0tbnptLWJsdWUpOyBmb250LXNpemU6IC44cmVtOyBmb250LXdlaWdodDogNjAwOyBtYXJnaW4tdG9wOiAuMjVyZW07IH0KLm56bS1kb2MtZW1wdHksIC5uem0tZG9jLWVtcHR5LWFsbCB7IHBhZGRpbmc6IDEuNXJlbTsgYmFja2dyb3VuZDogdmFyKC0tbnptLXNreS0yKTsgYm9yZGVyLXJhZGl1czogdmFyKC0tbnptLXJhZGl1cy1zbSk7IGNvbG9yOiB2YXIoLS1uem0tbXV0ZWQpOyB9Ci5uem0tZG9jbWV0YSB7IGRpc3BsYXk6IGdyaWQ7IGdyaWQtdGVtcGxhdGUtY29sdW1uczogMjgwcHggMWZyOyBnYXA6IDJyZW07IGFsaWduLWl0ZW1zOiBzdGFydDsgbWFyZ2luLWJvdHRvbTogMnJlbTsgfQoubnptLWRvY21ldGFfX3Bob3RvIHsgYm9yZGVyLXJhZGl1czogdmFyKC0tbnptLXJhZGl1cyk7IG92ZXJmbG93OiBoaWRkZW47IGFzcGVjdC1yYXRpbzogNC81OyBiYWNrZ3JvdW5kOiB2YXIoLS1uem0tc2t5KTsgfQoubnptLWRvY21ldGFfX3Bob3RvIGltZyB7IHdpZHRoOiAxMDAlOyBoZWlnaHQ6IDEwMCU7IG9iamVjdC1maXQ6IGNvdmVyOyBvYmplY3QtcG9zaXRpb246IHRvcDsgfQoubnptLWRvY21ldGFfX2N0YSB7IGRpc3BsYXk6IGZsZXg7IGZsZXgtd3JhcDogd3JhcDsgZ2FwOiAuNnJlbTsgbWFyZ2luLXRvcDogMS4yNXJlbTsgfQoubnptLXBpbGwgeyBkaXNwbGF5OiBpbmxpbmUtYmxvY2s7IHBhZGRpbmc6IC4zNXJlbSAuODVyZW07IGJvcmRlci1yYWRpdXM6IDk5OXB4OyBiYWNrZ3JvdW5kOiB2YXIoLS1uem0tc2t5KTsgY29sb3I6IHZhcigtLW56bS1ibHVlKSAhaW1wb3J0YW50OyBmb250LXdlaWdodDogNjAwOyBmb250LXNpemU6IC44OHJlbTsgdGV4dC1kZWNvcmF0aW9uOiBub25lICFpbXBvcnRhbnQ7IG1hcmdpbjogMCAuM3JlbSAuM3JlbSAwOyB9CkBtZWRpYSAobWF4LXdpZHRoOiA2NDBweCkgeyAubnptLWRvY21ldGEgeyBncmlkLXRlbXBsYXRlLWNvbHVtbnM6IDFmcjsgfSAubnptLWRvY21ldGFfX3Bob3RvIHsgbWF4LXdpZHRoOiAyODBweDsgfSB9CgovKiAtLS0tLS0tLS0tIENvbnRhY3QgLS0tLS0tLS0tLSAqLwoubnptLWNvbnRhY3QtbGlzdCB7IGxpc3Qtc3R5bGU6IG5vbmU7IHBhZGRpbmc6IDAgIWltcG9ydGFudDsgbWFyZ2luOiAwICFpbXBvcnRhbnQ7IGRpc3BsYXk6IGdyaWQ7IGdhcDogMS4xcmVtOyB9Ci5uem0tY29udGFjdC1saXN0IGxpIHsgZGlzcGxheTogZmxleDsgZ2FwOiAuOXJlbTsgYWxpZ24taXRlbXM6IGZsZXgtc3RhcnQ7IH0KLm56bS1jb250YWN0LWxpc3QgLm56bS1pY28geyBmbGV4OiAwIDAgNDRweDsgd2lkdGg6IDQ0cHg7IGhlaWdodDogNDRweDsgYm9yZGVyLXJhZGl1czogMTJweDsgfQoubnptLWNvbnRhY3QtbGlzdCAubnptLWljbyBzdmcgeyB3aWR0aDogMjBweDsgaGVpZ2h0OiAyMHB4OyB9Ci5uem0tY29udGFjdC1saXN0IHN0cm9uZyB7IGRpc3BsYXk6IGJsb2NrOyB9Ci5uem0tY29udGFjdC1saXN0IHNwYW4sIC5uem0tY29udGFjdC1saXN0IGEgeyBjb2xvcjogdmFyKC0tbnptLW11dGVkKTsgfQoubnptLW1hcCBpZnJhbWUgeyB3aWR0aDogMTAwJTsgbWluLWhlaWdodDogMzgwcHg7IGJvcmRlcjogMDsgYm9yZGVyLXJhZGl1czogdmFyKC0tbnptLXJhZGl1cyk7IGRpc3BsYXk6IGJsb2NrOyB9Ci53cGNmNyBmb3JtIHsgZGlzcGxheTogZ3JpZDsgZ2FwOiAuNHJlbTsgfQoud3BjZjcgaW5wdXRbdHlwZT10ZXh0XSwgLndwY2Y3IGlucHV0W3R5cGU9ZW1haWxdLCAud3BjZjcgaW5wdXRbdHlwZT10ZWxdLCAud3BjZjcgaW5wdXRbdHlwZT1kYXRlXSwgLndwY2Y3IHNlbGVjdCwgLndwY2Y3IHRleHRhcmVhIHsgd2lkdGg6IDEwMCU7IHBhZGRpbmc6IC44NXJlbSAxcmVtOyBib3JkZXI6IDFweCBzb2xpZCB2YXIoLS1uem0tbGluZSk7IGJvcmRlci1yYWRpdXM6IDEycHg7IGZvbnQ6IGluaGVyaXQ7IGJhY2tncm91bmQ6ICNmZmY7IGJveC1zaXppbmc6IGJvcmRlci1ib3g7IH0KLndwY2Y3IGlucHV0OmZvY3VzLCAud3BjZjcgc2VsZWN0OmZvY3VzLCAud3BjZjcgdGV4dGFyZWE6Zm9jdXMgeyBvdXRsaW5lOiBub25lOyBib3JkZXItY29sb3I6IHZhcigtLW56bS1ibHVlKTsgYm94LXNoYWRvdzogMCAwIDAgNHB4IHJnYmEoMzksIDcxLCAxNTcsIC4xMik7IH0KLndwY2Y3IGlucHV0W3R5cGU9c3VibWl0XSB7IGJhY2tncm91bmQ6IHZhcigtLW56bS1ibHVlKTsgY29sb3I6ICNmZmY7IGJvcmRlcjogMDsgcGFkZGluZzogLjlyZW0gMS44cmVtOyBib3JkZXItcmFkaXVzOiA5OTlweDsgZm9udDogaW5oZXJpdDsgZm9udC13ZWlnaHQ6IDYwMDsgY3Vyc29yOiBwb2ludGVyOyB9Ci53cGNmNyBpbnB1dFt0eXBlPXN1Ym1pdF06aG92ZXIgeyBiYWNrZ3JvdW5kOiB2YXIoLS1uem0tYmx1ZS1kYXJrKTsgfQoKLyogLS0tLS0tLS0tLSBGb290ZXIgLS0tLS0tLS0tLSAqLwoubnptLWZvb3RlciB7IGJhY2tncm91bmQ6IHZhcigtLW56bS1uYXZ5KTsgY29sb3I6ICNCOEM2RUE7IGZvbnQtc2l6ZTogLjk1cmVtOyB9Ci5uem0tZm9vdGVyIGEgeyBjb2xvcjogI0RDRTRGMzsgdGV4dC1kZWNvcmF0aW9uOiBub25lOyB9Ci5uem0tZm9vdGVyIGE6aG92ZXIgeyBjb2xvcjogI2ZmZjsgdGV4dC1kZWNvcmF0aW9uOiB1bmRlcmxpbmU7IH0KLm56bS1mb290ZXIgaDQgeyBjb2xvcjogI2ZmZjsgZm9udC1zaXplOiAuODJyZW0gIWltcG9ydGFudDsgbGV0dGVyLXNwYWNpbmc6IC4xNGVtOyB0ZXh0LXRyYW5zZm9ybTogdXBwZXJjYXNlOyBtYXJnaW46IDAgMCAxcmVtICFpbXBvcnRhbnQ7IH0KLm56bS1mb290ZXIgdWwgeyBsaXN0LXN0eWxlOiBub25lOyBwYWRkaW5nOiAwICFpbXBvcnRhbnQ7IG1hcmdpbjogMCAhaW1wb3J0YW50OyBkaXNwbGF5OiBncmlkOyBnYXA6IC41NXJlbTsgfQoubnptLWZvb3Rlcl9fbG9nbyBpbWcgeyB3aWR0aDogMTkwcHggIWltcG9ydGFudDsgfQoubnptLWZvb3Rlcl9fYm90dG9tIHsgYm9yZGVyLXRvcDogMXB4IHNvbGlkIHJnYmEoMjU1LCAyNTUsIDI1NSwgLjEpOyBmb250LXNpemU6IC44NXJlbTsgY29sb3I6ICM4RTlDQzQ7IH0KLm56bS1mb290ZXJfX2JvdHRvbSBhIHsgY29sb3I6ICNCOEM2RUE7IH0KLm56bS1zb2NpYWwgeyBkaXNwbGF5OiBmbGV4OyBnYXA6IC41NXJlbTsgbWFyZ2luLXRvcDogMS4yNXJlbTsgfQoubnptLXNvY2lhbCBhIHsgd2lkdGg6IDQwcHg7IGhlaWdodDogNDBweDsgYm9yZGVyLXJhZGl1czogNTAlOyBiYWNrZ3JvdW5kOiByZ2JhKDI1NSwgMjU1LCAyNTUsIC4wOCk7IGRpc3BsYXk6IGdyaWQ7IHBsYWNlLWl0ZW1zOiBjZW50ZXI7IHRyYW5zaXRpb246IGJhY2tncm91bmQgLjE1czsgfQoubnptLXNvY2lhbCBhOmhvdmVyIHsgYmFja2dyb3VuZDogdmFyKC0tbnptLWJsdWUpOyB0ZXh0LWRlY29yYXRpb246IG5vbmU7IH0KLm56bS1zb2NpYWwgc3ZnIHsgd2lkdGg6IDE4cHg7IGhlaWdodDogMThweDsgZmlsbDogI2ZmZjsgfQoubnptLWZvb3Rlcl9fY29udGFjdCBsaSB7IGRpc3BsYXk6IGZsZXg7IGdhcDogLjZyZW07IH0KLm56bS1mb290ZXJfX2NvbnRhY3Qgc3ZnIHsgZmxleDogMCAwIDE4cHg7IHdpZHRoOiAxOHB4OyBoZWlnaHQ6IDE4cHg7IGZpbGw6IG5vbmU7IHN0cm9rZTogdmFyKC0tbnptLWFjY2VudCk7IHN0cm9rZS13aWR0aDogMjsgbWFyZ2luLXRvcDogLjJyZW07IH0KCi8qIEZsb2F0aW5nIFdoYXRzQXBwICovCi5uem0td2EtZmxvYXQgeyBwb3NpdGlvbjogZml4ZWQ7IHJpZ2h0OiAxOHB4OyBib3R0b206IDE4cHg7IHotaW5kZXg6IDYwOyB3aWR0aDogNThweDsgaGVpZ2h0OiA1OHB4OyBib3JkZXItcmFkaXVzOiA1MCU7IGJhY2tncm91bmQ6ICMxRkFGNUE7IGRpc3BsYXk6IGdyaWQ7IHBsYWNlLWl0ZW1zOiBjZW50ZXI7IGJveC1zaGFkb3c6IDAgMTJweCAyOHB4IC0xMHB4IHJnYmEoMCwgMCwgMCwgLjQ1KTsgdHJhbnNpdGlvbjogdHJhbnNmb3JtIC4xNXM7IH0KLm56bS13YS1mbG9hdDpob3ZlciB7IHRyYW5zZm9ybTogc2NhbGUoMS4wNik7IH0KLm56bS13YS1mbG9hdCBzdmcgeyB3aWR0aDogMzBweDsgaGVpZ2h0OiAzMHB4OyBmaWxsOiAjZmZmOyB9CgovKiAtLS0tLS0tLS0tIE1pc2MgLS0tLS0tLS0tLSAqLwoubnptLTQwNCB7IHRleHQtYWxpZ246IGNlbnRlcjsgfQoud3AtYmxvY2stc2VhcmNoX19pbnB1dCB7IGJvcmRlci1yYWRpdXM6IDk5OXB4ICFpbXBvcnRhbnQ7IGJvcmRlcjogMXB4IHNvbGlkIHZhcigtLW56bS1saW5lKSAhaW1wb3J0YW50OyBwYWRkaW5nOiAuN3JlbSAxLjFyZW0gIWltcG9ydGFudDsgfQoud3AtYmxvY2stc2VhcmNoX19idXR0b24geyBib3JkZXItcmFkaXVzOiA5OTlweCAhaW1wb3J0YW50OyB9Ci53cC1ibG9jay1xdWVyeS1wYWdpbmF0aW9uIHsgZ2FwOiAuNXJlbTsgbWFyZ2luLXRvcDogMi41cmVtICFpbXBvcnRhbnQ7IH0KLndwLWJsb2NrLXF1ZXJ5LXBhZ2luYXRpb24tbnVtYmVycyAucGFnZS1udW1iZXJzIHsgZGlzcGxheTogaW5saW5lLWdyaWQ7IHBsYWNlLWl0ZW1zOiBjZW50ZXI7IG1pbi13aWR0aDogNDBweDsgaGVpZ2h0OiA0MHB4OyBib3JkZXItcmFkaXVzOiA1MCU7IGJvcmRlcjogMXB4IHNvbGlkIHZhcigtLW56bS1saW5lKTsgdGV4dC1kZWNvcmF0aW9uOiBub25lOyB9Ci53cC1ibG9jay1xdWVyeS1wYWdpbmF0aW9uLW51bWJlcnMgLmN1cnJlbnQgeyBiYWNrZ3JvdW5kOiB2YXIoLS1uem0tYmx1ZSk7IGNvbG9yOiAjZmZmOyBib3JkZXItY29sb3I6IHZhcigtLW56bS1ibHVlKTsgfQppZnJhbWUgeyBtYXgtd2lkdGg6IDEwMCU7IH0KLm56bS12aWRlbyBpZnJhbWUsIC53cC1ibG9jay1lbWJlZCBpZnJhbWUgeyB3aWR0aDogMTAwJTsgYXNwZWN0LXJhdGlvOiAxNi85OyBoZWlnaHQ6IGF1dG87IGJvcmRlci1yYWRpdXM6IHZhcigtLW56bS1yYWRpdXMtc20pOyB9CkBtZWRpYSAobWF4LXdpZHRoOiA3ODFweCkgewoJLm56bS1oaWRlLW1vYmlsZSB7IGRpc3BsYXk6IG5vbmUgIWltcG9ydGFudDsgfQoJLndwLWJsb2NrLWNvbHVtbnMubnptLXN0YWNrLXJldmVyc2UgeyBmbGV4LWRpcmVjdGlvbjogY29sdW1uLXJldmVyc2U7IH0KfQpAbWVkaWEgKHByZWZlcnMtcmVkdWNlZC1tb3Rpb246IHJlZHVjZSkgeyAqIHsgdHJhbnNpdGlvbjogbm9uZSAhaW1wb3J0YW50OyBzY3JvbGwtYmVoYXZpb3I6IGF1dG8gIWltcG9ydGFudDsgfSB9CgovKiAtLS0tLS0tLS0tIFBob25lIHJlZmluZW1lbnRzIC0tLS0tLS0tLS0gKi8KLm56bS1uYXYgLmlzLW1lbnUtb3BlbiAud3AtYmxvY2stbmF2aWdhdGlvbl9fc3VibWVudS1jb250YWluZXIgLndwLWJsb2NrLW5hdmlnYXRpb25fX3N1Ym1lbnUtY29udGFpbmVyIHsgZGlzcGxheTogbm9uZSAhaW1wb3J0YW50OyB9Ci5uem0tbmF2IC53cC1ibG9jay1uYXZpZ2F0aW9uX19yZXNwb25zaXZlLWNvbnRhaW5lci5pcy1tZW51LW9wZW4geyBwYWRkaW5nLWxlZnQ6IDI0cHggIWltcG9ydGFudDsgcGFkZGluZy1yaWdodDogMjRweCAhaW1wb3J0YW50OyB9CkBtZWRpYSAobWF4LXdpZHRoOiA3ODFweCkgewoJLm56bS1jaGlwcyB7IGZsZXgtd3JhcDogbm93cmFwOyBvdmVyZmxvdy14OiBhdXRvOyBwYWRkaW5nLWJvdHRvbTogLjRyZW07IG1hcmdpbi1yaWdodDogY2FsYygtMSAqIGNsYW1wKDE4cHgsIDR2dywgMzJweCkpOyBzY3JvbGxiYXItd2lkdGg6IG5vbmU7IH0KCS5uem0tY2hpcHM6Oi13ZWJraXQtc2Nyb2xsYmFyIHsgZGlzcGxheTogbm9uZTsgfQoJLm56bS1jaGlwIHsgZmxleDogMCAwIGF1dG87IH0KfQpAbWVkaWEgKG1heC13aWR0aDogNjAwcHgpIHsKCS5uem0tZG9jLWdyaWQsIC5uem0tZGVwdC1sYXlvdXQgLm56bS1kb2MtZ3JpZCB7IGdyaWQtdGVtcGxhdGUtY29sdW1uczogMWZyIDFmcjsgZ2FwOiAuNzVyZW07IH0KCS5uem0tZG9jX19ib2R5IHsgcGFkZGluZzogLjc1cmVtIC44cmVtIC45cmVtOyB9CgkubnptLWRvY19fYm9keSBzdHJvbmcgeyBmb250LXNpemU6IC45MnJlbTsgfQoJLm56bS1kb2NfX2pvYiB7IGZvbnQtc2l6ZTogLjhyZW07IH0KfQoKLyogLS0tLS0tLS0tLSBTZWFyY2ggLS0tLS0tLS0tLSAqLwoubnptLXNlYXJjaC10b2dnbGUgeyBkaXNwbGF5OiBpbmxpbmUtZmxleDsgYWxpZ24taXRlbXM6IGNlbnRlcjsgZ2FwOiAuNXJlbTsgaGVpZ2h0OiA0NHB4OyBwYWRkaW5nOiAwIC45cmVtOyBib3JkZXItcmFkaXVzOiA5OTlweDsgYm9yZGVyOiAxcHggc29saWQgdmFyKC0tbnptLWxpbmUpOyBiYWNrZ3JvdW5kOiAjZmZmOyBjb2xvcjogdmFyKC0tbnptLWluayk7IGZvbnQ6IGluaGVyaXQ7IGZvbnQtc2l6ZTogLjkycmVtOyBjdXJzb3I6IHBvaW50ZXI7IHdoaXRlLXNwYWNlOiBub3dyYXA7IHRyYW5zaXRpb246IGJvcmRlci1jb2xvciAuMTVzLCBjb2xvciAuMTVzOyB9Ci5uem0tc2VhcmNoLXRvZ2dsZTpob3ZlciB7IGJvcmRlci1jb2xvcjogdmFyKC0tbnptLWJsdWUpOyBjb2xvcjogdmFyKC0tbnptLWJsdWUpOyB9Ci5uem0tc2VhcmNoLXRvZ2dsZSBzdmcgeyB3aWR0aDogMThweDsgaGVpZ2h0OiAxOHB4OyBmaWxsOiBub25lOyBzdHJva2U6IGN1cnJlbnRDb2xvcjsgc3Ryb2tlLXdpZHRoOiAyLjI7IHN0cm9rZS1saW5lY2FwOiByb3VuZDsgfQpAbWVkaWEgKG1heC13aWR0aDogMTI0MHB4KSB7IC5uem0tc2VhcmNoLXRvZ2dsZSB7IHdpZHRoOiA0NHB4OyBwYWRkaW5nOiAwOyBqdXN0aWZ5LWNvbnRlbnQ6IGNlbnRlcjsgfSAubnptLXNlYXJjaC10b2dnbGVfX2xhYmVsIHsgZGlzcGxheTogbm9uZTsgfSB9CkBtZWRpYSAobWF4LXdpZHRoOiA2MDBweCkgeyAubnptLXNlYXJjaC10b2dnbGUgeyBib3JkZXI6IDA7IGJhY2tncm91bmQ6IHZhcigtLW56bS1za3kpOyBjb2xvcjogdmFyKC0tbnptLWJsdWUpOyBib3JkZXItcmFkaXVzOiAxMnB4OyB9IH0KaHRtbC5uem0tc2VhcmNoLW9uIHsgb3ZlcmZsb3c6IGhpZGRlbjsgfQoubnptLXNlYXJjaCB7IHBvc2l0aW9uOiBmaXhlZDsgaW5zZXQ6IDA7IHotaW5kZXg6IDEwMDAwMDsgYmFja2dyb3VuZDogcmdiYSgxNywgMzEsIDY5LCAuNTUpOyBkaXNwbGF5OiBmbGV4OyBqdXN0aWZ5LWNvbnRlbnQ6IGNlbnRlcjsgYWxpZ24taXRlbXM6IGZsZXgtc3RhcnQ7IHBhZGRpbmc6IGNsYW1wKDEycHgsIDh2aCwgOTZweCkgMTZweCAxNnB4OyB9Ci5uem0tc2VhcmNoW2hpZGRlbl0geyBkaXNwbGF5OiBub25lOyB9Ci5uem0tc2VhcmNoX19wYW5lbCB7IHdpZHRoOiAxMDAlOyBtYXgtd2lkdGg6IDY4MHB4OyBiYWNrZ3JvdW5kOiAjZmZmOyBib3JkZXItcmFkaXVzOiAyMHB4OyBib3gtc2hhZG93OiAwIDMwcHggODBweCAtMjBweCByZ2JhKDE3LCAzMSwgNjksIC42KTsgb3ZlcmZsb3c6IGhpZGRlbjsgZGlzcGxheTogZmxleDsgZmxleC1kaXJlY3Rpb246IGNvbHVtbjsgbWF4LWhlaWdodDogY2FsYygxMDB2aCAtIDIgKiBjbGFtcCgxMnB4LCA4dmgsIDk2cHgpKTsgfQoubnptLXNlYXJjaF9fZm9ybSB7IGRpc3BsYXk6IGZsZXg7IGFsaWduLWl0ZW1zOiBjZW50ZXI7IGdhcDogLjc1cmVtOyBwYWRkaW5nOiAuOXJlbSAxLjFyZW07IGJvcmRlci1ib3R0b206IDFweCBzb2xpZCB2YXIoLS1uem0tbGluZSk7IH0KLm56bS1zZWFyY2hfX2Zvcm0gPiBzdmcgeyB3aWR0aDogMjJweDsgaGVpZ2h0OiAyMnB4OyBmbGV4OiAwIDAgMjJweDsgZmlsbDogbm9uZTsgc3Ryb2tlOiB2YXIoLS1uem0tYmx1ZSk7IHN0cm9rZS13aWR0aDogMi4yOyBzdHJva2UtbGluZWNhcDogcm91bmQ7IH0KLm56bS1zZWFyY2hfX2Zvcm0gaW5wdXQgeyBmbGV4OiAxOyBtaW4td2lkdGg6IDA7IGJvcmRlcjogMDsgb3V0bGluZTogbm9uZTsgZm9udDogaW5oZXJpdDsgZm9udC1zaXplOiAxLjFyZW07IHBhZGRpbmc6IC42cmVtIDA7IGJhY2tncm91bmQ6IHRyYW5zcGFyZW50OyBjb2xvcjogdmFyKC0tbnptLWluayk7IH0KLm56bS1zZWFyY2hfX2Zvcm0gaW5wdXQ6Oi13ZWJraXQtc2VhcmNoLWNhbmNlbC1idXR0b24geyBkaXNwbGF5OiBub25lOyB9Ci5uem0tc2VhcmNoX19jbG9zZSB7IGJvcmRlcjogMXB4IHNvbGlkIHZhcigtLW56bS1saW5lKTsgYmFja2dyb3VuZDogdmFyKC0tbnptLXNreS0yKTsgY29sb3I6IHZhcigtLW56bS1tdXRlZCk7IGJvcmRlci1yYWRpdXM6IDhweDsgZm9udDogaW5oZXJpdDsgZm9udC1zaXplOiAuNzhyZW07IHBhZGRpbmc6IC4zcmVtIC41NXJlbTsgY3Vyc29yOiBwb2ludGVyOyB9Ci5uem0tc2VhcmNoX19oaW50IHsgcGFkZGluZzogMXJlbSAxLjFyZW0gMS4yNXJlbTsgfQoubnptLXNlYXJjaF9faGludFtoaWRkZW5dIHsgZGlzcGxheTogbm9uZTsgfQoubnptLXNlYXJjaF9faGludCBwIHsgbWFyZ2luOiAwIDAgLjZyZW07IGZvbnQtc2l6ZTogLjc4cmVtOyBmb250LXdlaWdodDogNzAwOyBsZXR0ZXItc3BhY2luZzogLjEyZW07IHRleHQtdHJhbnNmb3JtOiB1cHBlcmNhc2U7IGNvbG9yOiB2YXIoLS1uem0tbXV0ZWQpOyB9Ci5uem0tc2VhcmNoX19oaW50IHVsIHsgbGlzdC1zdHlsZTogbm9uZTsgbWFyZ2luOiAwOyBwYWRkaW5nOiAwOyBkaXNwbGF5OiBmbGV4OyBmbGV4LXdyYXA6IHdyYXA7IGdhcDogLjVyZW07IH0KLm56bS1zZWFyY2hfX2hpbnQgYSB7IGRpc3BsYXk6IGlubGluZS1ibG9jazsgcGFkZGluZzogLjQ1cmVtIC45cmVtOyBib3JkZXItcmFkaXVzOiA5OTlweDsgYmFja2dyb3VuZDogdmFyKC0tbnptLXNreSk7IGNvbG9yOiB2YXIoLS1uem0tYmx1ZSk7IHRleHQtZGVjb3JhdGlvbjogbm9uZTsgZm9udC13ZWlnaHQ6IDUwMDsgZm9udC1zaXplOiAuOTJyZW07IH0KLm56bS1zZWFyY2hfX2hpbnQgYTpob3ZlciB7IGJhY2tncm91bmQ6IHZhcigtLW56bS1ibHVlKTsgY29sb3I6ICNmZmY7IH0KLm56bS1zZWFyY2hfX3Jlc3VsdHMgeyBsaXN0LXN0eWxlOiBub25lOyBtYXJnaW46IDA7IHBhZGRpbmc6IC40cmVtOyBvdmVyZmxvdy15OiBhdXRvOyB9Ci5uem0tc2VhcmNoX19yZXN1bHRzOmVtcHR5IHsgZGlzcGxheTogbm9uZTsgfQoubnptLXNlYXJjaF9fcmVzdWx0cyBhIHsgZGlzcGxheTogZmxleDsgYWxpZ24taXRlbXM6IGNlbnRlcjsgZ2FwOiAuOHJlbTsgcGFkZGluZzogLjc1cmVtIC44cmVtOyBib3JkZXItcmFkaXVzOiAxMnB4OyBjb2xvcjogdmFyKC0tbnptLWluayk7IHRleHQtZGVjb3JhdGlvbjogbm9uZTsgfQoubnptLXNlYXJjaF9fcmVzdWx0cyBhOmhvdmVyLCAubnptLXNlYXJjaF9fcmVzdWx0cyBhOmZvY3VzIHsgYmFja2dyb3VuZDogdmFyKC0tbnptLXNreSk7IG91dGxpbmU6IG5vbmU7IH0KLm56bS1zZWFyY2hfX3R5cGUgeyBmbGV4OiAwIDAgOTJweDsgZm9udC1zaXplOiAuNzJyZW07IGZvbnQtd2VpZ2h0OiA3MDA7IGxldHRlci1zcGFjaW5nOiAuMDZlbTsgdGV4dC10cmFuc2Zvcm06IHVwcGVyY2FzZTsgY29sb3I6IHZhcigtLW56bS1tdXRlZCk7IH0KLm56bS1zZWFyY2hfX3R5cGUtLWRlcGFydG1lbnQgeyBjb2xvcjogdmFyKC0tbnptLWJsdWUpOyB9Ci5uem0tc2VhcmNoX190eXBlLS1kb2N0b3IgeyBjb2xvcjogIzFBOEE0QTsgfQoubnptLXNlYXJjaF9fdGl0bGUgeyBmb250LXdlaWdodDogNTAwOyB9Ci5uem0tc2VhcmNoX19lbXB0eSB7IHBhZGRpbmc6IDFyZW0gLjhyZW07IGNvbG9yOiB2YXIoLS1uem0tbXV0ZWQpOyB9Ci5uem0tc2VhcmNoX19hbGwgYSB7IGNvbG9yOiB2YXIoLS1uem0tYmx1ZSk7IGZvbnQtd2VpZ2h0OiA2MDA7IGZvbnQtc2l6ZTogLjk0cmVtOyB9CkBtZWRpYSAobWF4LXdpZHRoOiA2MDBweCkgeyAubnptLXNlYXJjaCB7IHBhZGRpbmc6IDA7IH0gLm56bS1zZWFyY2hfX3BhbmVsIHsgbWF4LXdpZHRoOiBub25lOyBoZWlnaHQ6IDEwMCU7IG1heC1oZWlnaHQ6IG5vbmU7IGJvcmRlci1yYWRpdXM6IDA7IH0gLm56bS1zZWFyY2hfX3R5cGUgeyBmbGV4LWJhc2lzOiA3OHB4OyB9IH0KCi8qIC0tLS0tLS0tLS0gRG9jdG9yIHByb2ZpbGUgLS0tLS0tLS0tLSAqLwoubnptLWRvY2ZhY3RzIHsgZGlzcGxheTogZ3JpZDsgZ3JpZC10ZW1wbGF0ZS1jb2x1bW5zOiByZXBlYXQoYXV0by1maXQsIG1pbm1heCgyMDBweCwgMWZyKSk7IGdhcDogMXJlbTsgbWFyZ2luLWJvdHRvbTogMnJlbTsgfQoubnptLWRvY2ZhY3RzID4gZGl2IHsgYmFja2dyb3VuZDogdmFyKC0tbnptLXNreS0yKTsgYm9yZGVyOiAxcHggc29saWQgdmFyKC0tbnptLWxpbmUpOyBib3JkZXItcmFkaXVzOiB2YXIoLS1uem0tcmFkaXVzLXNtKTsgcGFkZGluZzogMS4xcmVtIDEuMjVyZW07IH0KLm56bS1kb2NmYWN0cyBiIHsgZGlzcGxheTogYmxvY2s7IGZvbnQtc2l6ZTogMS4xNXJlbTsgY29sb3I6IHZhcigtLW56bS1ibHVlKTsgbGluZS1oZWlnaHQ6IDEuMzsgfQoubnptLWRvY2ZhY3RzIHNwYW4geyBjb2xvcjogdmFyKC0tbnptLW11dGVkKTsgZm9udC1zaXplOiAuODVyZW07IH0KLm56bS1kb2NxdW90ZSB7IGJvcmRlci1sZWZ0OiA0cHggc29saWQgdmFyKC0tbnptLWJsdWUpICFpbXBvcnRhbnQ7IGJhY2tncm91bmQ6IHZhcigtLW56bS1za3ktMik7IGJvcmRlci1yYWRpdXM6IDAgdmFyKC0tbnptLXJhZGl1cy1zbSkgdmFyKC0tbnptLXJhZGl1cy1zbSkgMDsgcGFkZGluZzogMS4yNXJlbSAxLjVyZW0gIWltcG9ydGFudDsgZm9udC1zaXplOiAxLjA4cmVtOyBmb250LXN0eWxlOiBpdGFsaWM7IGNvbG9yOiB2YXIoLS1uem0taW5rKTsgfQoubnptLWRvY3F1b3RlIHAgeyBtYXJnaW46IDA7IH0KCi5uem0tZG9jbGF5b3V0IC5uem0tZG9jbWV0YV9fcGhvdG8geyBwb3NpdGlvbjogc3RpY2t5OyB0b3A6IDE1MHB4OyBib3JkZXItcmFkaXVzOiB2YXIoLS1uem0tcmFkaXVzKTsgb3ZlcmZsb3c6IGhpZGRlbjsgYXNwZWN0LXJhdGlvOiA0LzU7IGJhY2tncm91bmQ6IGxpbmVhci1ncmFkaWVudCgxODBkZWcsIHZhcigtLW56bS1za3kpIDAlLCAjZGZlOGY4IDEwMCUpOyB9Ci5uem0tZG9jbGF5b3V0IC5uem0tZG9jbWV0YV9fcGhvdG8gaW1nIHsgd2lkdGg6IDEwMCU7IGhlaWdodDogMTAwJTsgb2JqZWN0LWZpdDogY292ZXI7IG9iamVjdC1wb3NpdGlvbjogdG9wOyBkaXNwbGF5OiBibG9jazsgfQoubnptLWRvY2FjdGlvbnMgeyBtYXJnaW4tYm90dG9tOiAycmVtOyB9Ci5uem0tZG9jYWN0aW9uc19fcGlsbHMgeyBtYXJnaW4tYm90dG9tOiAuMjVyZW07IH0KLm56bS1kb2NhY3Rpb25zIC5uem0tZG9jbWV0YV9fY3RhIHsgbWFyZ2luLXRvcDogLjc1cmVtOyB9CkBtZWRpYSAobWF4LXdpZHRoOiA3ODFweCkgeyAubnptLWRvY2xheW91dCAubnptLWRvY21ldGFfX3Bob3RvIHsgcG9zaXRpb246IHN0YXRpYzsgbWF4LXdpZHRoOiAyNjBweDsgfSB9Cg==',
'templates/404.html' => 'PCEtLSB3cDp0ZW1wbGF0ZS1wYXJ0IHsic2x1ZyI6ImhlYWRlciIsInRhZ05hbWUiOiJoZWFkZXIifSAvLS0+Cgo8IS0tIHdwOmdyb3VwIHsidGFnTmFtZSI6Im1haW4iLCJjbGFzc05hbWUiOiJuem0tNDA0IG56bS1zZWN0aW9uIiwibGF5b3V0Ijp7InR5cGUiOiJjb25zdHJhaW5lZCIsImNvbnRlbnRTaXplIjoiNjQwcHgifX0gLS0+CjxtYWluIGNsYXNzPSJ3cC1ibG9jay1ncm91cCBuem0tNDA0IG56bS1zZWN0aW9uIj48IS0tIHdwOnBhcmFncmFwaCB7ImNsYXNzTmFtZSI6Im56bS1leWVicm93In0gLS0+CjxwIGNsYXNzPSJuem0tZXllYnJvdyI+RXJyb3IgNDA0PC9wPgo8IS0tIC93cDpwYXJhZ3JhcGggLS0+Cgo8IS0tIHdwOmhlYWRpbmcgeyJsZXZlbCI6MX0gLS0+CjxoMSBjbGFzcz0id3AtYmxvY2staGVhZGluZyI+V2UgY291bGRu4oCZdCBmaW5kIHRoYXQgcGFnZTwvaDE+CjwhLS0gL3dwOmhlYWRpbmcgLS0+Cgo8IS0tIHdwOnBhcmFncmFwaCB7ImNsYXNzTmFtZSI6Im56bS1sZWFkIn0gLS0+CjxwIGNsYXNzPSJuem0tbGVhZCI+VGhlIHBhZ2UgbWF5IGhhdmUgbW92ZWQuIFRyeSBzZWFyY2hpbmcsIG9yIGdvIGJhY2sgdG8gdGhlIGhvbWUgcGFnZS48L3A+CjwhLS0gL3dwOnBhcmFncmFwaCAtLT4KCjwhLS0gd3A6c2VhcmNoIHsibGFiZWwiOiJTZWFyY2giLCJzaG93TGFiZWwiOmZhbHNlLCJidXR0b25UZXh0IjoiU2VhcmNoIn0gLy0tPgoKPCEtLSB3cDpidXR0b25zIHsibGF5b3V0Ijp7InR5cGUiOiJmbGV4IiwianVzdGlmeUNvbnRlbnQiOiJjZW50ZXIifSwic3R5bGUiOnsic3BhY2luZyI6eyJtYXJnaW4iOnsidG9wIjoiMnJlbSJ9fX19IC0tPgo8ZGl2IGNsYXNzPSJ3cC1ibG9jay1idXR0b25zIiBzdHlsZT0ibWFyZ2luLXRvcDoycmVtIj48IS0tIHdwOmJ1dHRvbiAtLT4KPGRpdiBjbGFzcz0id3AtYmxvY2stYnV0dG9uIj48YSBjbGFzcz0id3AtYmxvY2stYnV0dG9uX19saW5rIHdwLWVsZW1lbnQtYnV0dG9uIiBocmVmPSIvIj5CYWNrIHRvIGhvbWU8L2E+PC9kaXY+CjwhLS0gL3dwOmJ1dHRvbiAtLT48L2Rpdj4KPCEtLSAvd3A6YnV0dG9ucyAtLT48L21haW4+CjwhLS0gL3dwOmdyb3VwIC0tPgoKPCEtLSB3cDp0ZW1wbGF0ZS1wYXJ0IHsic2x1ZyI6ImZvb3RlciIsInRhZ05hbWUiOiJkaXYifSAvLS0+Cg==',
'templates/archive.html' => 'PCEtLSB3cDp0ZW1wbGF0ZS1wYXJ0IHsic2x1ZyI6ImhlYWRlciIsInRhZ05hbWUiOiJoZWFkZXIifSAvLS0+Cgo8IS0tIHdwOmdyb3VwIHsidGFnTmFtZSI6Im1haW4iLCJsYXlvdXQiOnsidHlwZSI6ImRlZmF1bHQifX0gLS0+CjxtYWluIGNsYXNzPSJ3cC1ibG9jay1ncm91cCI+PCEtLSB3cDpncm91cCB7ImNsYXNzTmFtZSI6Im56bS1wYWdlaGVybyIsInN0eWxlIjp7InNwYWNpbmciOnsicGFkZGluZyI6eyJ0b3AiOiJjbGFtcCgyLjc1cmVtLDZ2dyw0Ljc1cmVtKSIsImJvdHRvbSI6ImNsYW1wKDIuNXJlbSw1dncsNHJlbSkifX19LCJsYXlvdXQiOnsidHlwZSI6ImRlZmF1bHQifX0gLS0+CjxkaXYgY2xhc3M9IndwLWJsb2NrLWdyb3VwIG56bS1wYWdlaGVybyIgc3R5bGU9InBhZGRpbmctdG9wOmNsYW1wKDIuNzVyZW0sNnZ3LDQuNzVyZW0pO3BhZGRpbmctYm90dG9tOmNsYW1wKDIuNXJlbSw1dncsNHJlbSkiPjwhLS0gd3A6cGFyYWdyYXBoIHsiY2xhc3NOYW1lIjoibnptLWV5ZWJyb3cifSAtLT4KPHAgY2xhc3M9Im56bS1leWVicm93Ij5OaXphbWl5ZSBIb3NwaXRhbDwvcD4KPCEtLSAvd3A6cGFyYWdyYXBoIC0tPgoKPCEtLSB3cDpxdWVyeS10aXRsZSB7InR5cGUiOiJhcmNoaXZlIiwic2hvd1ByZWZpeCI6ZmFsc2V9IC8tLT48L2Rpdj4KPCEtLSAvd3A6Z3JvdXAgLS0+Cgo8IS0tIHdwOmdyb3VwIHsiY2xhc3NOYW1lIjoibnptLXNlY3Rpb24tLXRpZ2h0Iiwic3R5bGUiOnsic3BhY2luZyI6eyJwYWRkaW5nIjp7ImJvdHRvbSI6InZhcjpwcmVzZXR8c3BhY2luZ3w2MCJ9fX0sImxheW91dCI6eyJ0eXBlIjoiY29uc3RyYWluZWQiLCJjb250ZW50U2l6ZSI6IjEyMDBweCJ9fSAtLT4KPGRpdiBjbGFzcz0id3AtYmxvY2stZ3JvdXAgbnptLXNlY3Rpb24tLXRpZ2h0IiBzdHlsZT0icGFkZGluZy1ib3R0b206dmFyKC0td3AtLXByZXNldC0tc3BhY2luZy0tNjApIj48IS0tIHdwOnF1ZXJ5IHsicXVlcnlJZCI6MSwicXVlcnkiOnsicGVyUGFnZSI6OSwicGFnZXMiOjAsIm9mZnNldCI6MCwicG9zdFR5cGUiOiJwb3N0Iiwib3JkZXIiOiJkZXNjIiwib3JkZXJCeSI6ImRhdGUiLCJpbmhlcml0Ijp0cnVlfSwiY2xhc3NOYW1lIjoibnptLXBvc3RzIn0gLS0+CjxkaXYgY2xhc3M9IndwLWJsb2NrLXF1ZXJ5IG56bS1wb3N0cyI+PCEtLSB3cDpwb3N0LXRlbXBsYXRlIHsibGF5b3V0Ijp7InR5cGUiOiJncmlkIiwiY29sdW1uQ291bnQiOjMsIm1pbmltdW1Db2x1bW5XaWR0aCI6IjI4MHB4In19IC0tPgo8IS0tIHdwOnBvc3QtZmVhdHVyZWQtaW1hZ2UgeyJpc0xpbmsiOnRydWV9IC8tLT4KCjwhLS0gd3A6Z3JvdXAgeyJjbGFzc05hbWUiOiJuem0tcG9zdC1ib2R5IiwibGF5b3V0Ijp7InR5cGUiOiJkZWZhdWx0In19IC0tPgo8ZGl2IGNsYXNzPSJ3cC1ibG9jay1ncm91cCBuem0tcG9zdC1ib2R5Ij48IS0tIHdwOnBvc3QtZGF0ZSAvLS0+Cgo8IS0tIHdwOnBvc3QtdGl0bGUgeyJsZXZlbCI6MywiaXNMaW5rIjp0cnVlfSAvLS0+Cgo8IS0tIHdwOnBvc3QtZXhjZXJwdCB7Im1vcmVUZXh0IjoiUmVhZCBtb3JlIOKGkiIsImV4Y2VycHRMZW5ndGgiOjI0fSAvLS0+PC9kaXY+CjwhLS0gL3dwOmdyb3VwIC0tPgo8IS0tIC93cDpwb3N0LXRlbXBsYXRlIC0tPgoKPCEtLSB3cDpxdWVyeS1wYWdpbmF0aW9uIHsibGF5b3V0Ijp7InR5cGUiOiJmbGV4IiwianVzdGlmeUNvbnRlbnQiOiJjZW50ZXIifX0gLS0+CjwhLS0gd3A6cXVlcnktcGFnaW5hdGlvbi1wcmV2aW91cyAvLS0+CjwhLS0gd3A6cXVlcnktcGFnaW5hdGlvbi1udW1iZXJzIC8tLT4KPCEtLSB3cDpxdWVyeS1wYWdpbmF0aW9uLW5leHQgLy0tPgo8IS0tIC93cDpxdWVyeS1wYWdpbmF0aW9uIC0tPgoKPCEtLSB3cDpxdWVyeS1uby1yZXN1bHRzIC0tPgo8IS0tIHdwOnBhcmFncmFwaCAtLT4KPHA+Tm90aGluZyBmb3VuZCBoZXJlIHlldC48L3A+CjwhLS0gL3dwOnBhcmFncmFwaCAtLT4KPCEtLSAvd3A6cXVlcnktbm8tcmVzdWx0cyAtLT48L2Rpdj4KPCEtLSAvd3A6cXVlcnkgLS0+PC9kaXY+CjwhLS0gL3dwOmdyb3VwIC0tPjwvbWFpbj4KPCEtLSAvd3A6Z3JvdXAgLS0+Cgo8IS0tIHdwOnRlbXBsYXRlLXBhcnQgeyJzbHVnIjoiZm9vdGVyIiwidGFnTmFtZSI6ImRpdiJ9IC8tLT4K',
'templates/department.html' => 'PCEtLSB3cDp0ZW1wbGF0ZS1wYXJ0IHsic2x1ZyI6ImhlYWRlciIsInRhZ05hbWUiOiJoZWFkZXIifSAvLS0+Cgo8IS0tIHdwOmdyb3VwIHsidGFnTmFtZSI6Im1haW4iLCJsYXlvdXQiOnsidHlwZSI6ImRlZmF1bHQifX0gLS0+CjxtYWluIGNsYXNzPSJ3cC1ibG9jay1ncm91cCI+PCEtLSB3cDpjb3ZlciB7InVzZUZlYXR1cmVkSW1hZ2UiOnRydWUsImRpbVJhdGlvIjo3MCwib3ZlcmxheUNvbG9yIjoibmF2eSIsIm1pbkhlaWdodCI6NDAwLCJjb250ZW50UG9zaXRpb24iOiJib3R0b20gbGVmdCIsImlzRGFyayI6dHJ1ZSwiY2xhc3NOYW1lIjoibnptLXBhZ2VoZXJvLS1pbWFnZSIsInN0eWxlIjp7InNwYWNpbmciOnsicGFkZGluZyI6eyJ0b3AiOiI0cmVtIiwiYm90dG9tIjoiMy4yNXJlbSJ9fX0sImxheW91dCI6eyJ0eXBlIjoiZGVmYXVsdCJ9fSAtLT4KPGRpdiBjbGFzcz0id3AtYmxvY2stY292ZXIgaXMtZGFyayBoYXMtY3VzdG9tLWNvbnRlbnQtcG9zaXRpb24gaXMtcG9zaXRpb24tYm90dG9tLWxlZnQgbnptLXBhZ2VoZXJvLS1pbWFnZSIgc3R5bGU9InBhZGRpbmctdG9wOjRyZW07cGFkZGluZy1ib3R0b206My4yNXJlbTttaW4taGVpZ2h0OjQwMHB4Ij48c3BhbiBhcmlhLWhpZGRlbj0idHJ1ZSIgY2xhc3M9IndwLWJsb2NrLWNvdmVyX19iYWNrZ3JvdW5kIGhhcy1uYXZ5LWJhY2tncm91bmQtY29sb3IgaGFzLWJhY2tncm91bmQtZGltLTcwIGhhcy1iYWNrZ3JvdW5kLWRpbSI+PC9zcGFuPjxkaXYgY2xhc3M9IndwLWJsb2NrLWNvdmVyX19pbm5lci1jb250YWluZXIiPjwhLS0gd3A6c2hvcnRjb2RlIC0tPgpbbnptX2V5ZWJyb3ddCjwhLS0gL3dwOnNob3J0Y29kZSAtLT4KCjwhLS0gd3A6cG9zdC10aXRsZSB7ImxldmVsIjoxfSAvLS0+Cgo8IS0tIHdwOnNob3J0Y29kZSAtLT4KW256bV90YWdsaW5lXQo8IS0tIC93cDpzaG9ydGNvZGUgLS0+PC9kaXY+PC9kaXY+CjwhLS0gL3dwOmNvdmVyIC0tPgoKPCEtLSB3cDpncm91cCB7InN0eWxlIjp7InNwYWNpbmciOnsicGFkZGluZyI6eyJ0b3AiOiJ2YXI6cHJlc2V0fHNwYWNpbmd8NTAiLCJib3R0b20iOiJ2YXI6cHJlc2V0fHNwYWNpbmd8NjAifX19LCJsYXlvdXQiOnsidHlwZSI6ImNvbnN0cmFpbmVkIiwiY29udGVudFNpemUiOiIxMjAwcHgifX0gLS0+CjxkaXYgY2xhc3M9IndwLWJsb2NrLWdyb3VwIiBzdHlsZT0icGFkZGluZy10b3A6dmFyKC0td3AtLXByZXNldC0tc3BhY2luZy0tNTApO3BhZGRpbmctYm90dG9tOnZhcigtLXdwLS1wcmVzZXQtLXNwYWNpbmctLTYwKSI+PCEtLSB3cDpjb2x1bW5zIHsiY2xhc3NOYW1lIjoibnptLWRlcHQtbGF5b3V0In0gLS0+CjxkaXYgY2xhc3M9IndwLWJsb2NrLWNvbHVtbnMgbnptLWRlcHQtbGF5b3V0Ij48IS0tIHdwOmNvbHVtbiB7IndpZHRoIjoiNjglIn0gLS0+CjxkaXYgY2xhc3M9IndwLWJsb2NrLWNvbHVtbiIgc3R5bGU9ImZsZXgtYmFzaXM6NjglIj48IS0tIHdwOnBvc3QtY29udGVudCB7ImNsYXNzTmFtZSI6Im56bS1jb250ZW50IiwibGF5b3V0Ijp7InR5cGUiOiJkZWZhdWx0In19IC8tLT4KCjwhLS0gd3A6c2hvcnRjb2RlIC0tPgpbbnptX2RvY3RvcnMgZGVwYXJ0bWVudD0iYXV0byIgaGVhZGluZz0iMSJdCjwhLS0gL3dwOnNob3J0Y29kZSAtLT48L2Rpdj4KPCEtLSAvd3A6Y29sdW1uIC0tPgoKPCEtLSB3cDpjb2x1bW4geyJ3aWR0aCI6IjMyJSJ9IC0tPgo8ZGl2IGNsYXNzPSJ3cC1ibG9jay1jb2x1bW4iIHN0eWxlPSJmbGV4LWJhc2lzOjMyJSI+PCEtLSB3cDp0ZW1wbGF0ZS1wYXJ0IHsic2x1ZyI6ImRlcGFydG1lbnQtc2lkZWJhciIsInRhZ05hbWUiOiJhc2lkZSJ9IC8tLT48L2Rpdj4KPCEtLSAvd3A6Y29sdW1uIC0tPjwvZGl2Pgo8IS0tIC93cDpjb2x1bW5zIC0tPjwvZGl2Pgo8IS0tIC93cDpncm91cCAtLT48L21haW4+CjwhLS0gL3dwOmdyb3VwIC0tPgoKPCEtLSB3cDp0ZW1wbGF0ZS1wYXJ0IHsic2x1ZyI6ImZvb3RlciIsInRhZ05hbWUiOiJkaXYifSAvLS0+Cg==',
'templates/doctors.html' => 'PCEtLSB3cDp0ZW1wbGF0ZS1wYXJ0IHsic2x1ZyI6ImhlYWRlciIsInRhZ05hbWUiOiJoZWFkZXIifSAvLS0+Cgo8IS0tIHdwOmdyb3VwIHsidGFnTmFtZSI6Im1haW4iLCJsYXlvdXQiOnsidHlwZSI6ImRlZmF1bHQifX0gLS0+CjxtYWluIGNsYXNzPSJ3cC1ibG9jay1ncm91cCI+PCEtLSB3cDp0ZW1wbGF0ZS1wYXJ0IHsic2x1ZyI6InBhZ2UtaGVybyIsInRhZ05hbWUiOiJzZWN0aW9uIn0gLy0tPgoKPCEtLSB3cDpncm91cCB7ImNsYXNzTmFtZSI6Im56bS1zZWN0aW9uLS10aWdodCIsInN0eWxlIjp7InNwYWNpbmciOnsicGFkZGluZyI6eyJib3R0b20iOiJ2YXI6cHJlc2V0fHNwYWNpbmd8NjAifX19LCJsYXlvdXQiOnsidHlwZSI6ImNvbnN0cmFpbmVkIiwiY29udGVudFNpemUiOiIxMjAwcHgifX0gLS0+CjxkaXYgY2xhc3M9IndwLWJsb2NrLWdyb3VwIG56bS1zZWN0aW9uLS10aWdodCIgc3R5bGU9InBhZGRpbmctYm90dG9tOnZhcigtLXdwLS1wcmVzZXQtLXNwYWNpbmctLTYwKSI+PCEtLSB3cDpwb3N0LWNvbnRlbnQgeyJjbGFzc05hbWUiOiJuem0tY29udGVudCIsImxheW91dCI6eyJ0eXBlIjoiY29uc3RyYWluZWQiLCJjb250ZW50U2l6ZSI6Ijg2MHB4Iiwid2lkZVNpemUiOiIxMjAwcHgiLCJqdXN0aWZ5Q29udGVudCI6ImxlZnQifX0gLy0tPgoKPCEtLSB3cDpzaG9ydGNvZGUgLS0+Cltuem1fZG9jdG9ycyBmaWx0ZXI9IjEiXQo8IS0tIC93cDpzaG9ydGNvZGUgLS0+PC9kaXY+CjwhLS0gL3dwOmdyb3VwIC0tPjwvbWFpbj4KPCEtLSAvd3A6Z3JvdXAgLS0+Cgo8IS0tIHdwOnRlbXBsYXRlLXBhcnQgeyJzbHVnIjoiZm9vdGVyIiwidGFnTmFtZSI6ImRpdiJ9IC8tLT4K',
'templates/front-page.html' => 'PCEtLSB3cDp0ZW1wbGF0ZS1wYXJ0IHsic2x1ZyI6ImhlYWRlciIsInRhZ05hbWUiOiJoZWFkZXIifSAvLS0+Cgo8IS0tIHdwOmdyb3VwIHsidGFnTmFtZSI6Im1haW4iLCJsYXlvdXQiOnsidHlwZSI6ImRlZmF1bHQifX0gLS0+CjxtYWluIGNsYXNzPSJ3cC1ibG9jay1ncm91cCI+PCEtLSB3cDpwb3N0LWNvbnRlbnQgeyJsYXlvdXQiOnsidHlwZSI6ImNvbnN0cmFpbmVkIiwiY29udGVudFNpemUiOiIxMjAwcHgiLCJ3aWRlU2l6ZSI6IjEyMDBweCJ9fSAvLS0+PC9tYWluPgo8IS0tIC93cDpncm91cCAtLT4KCjwhLS0gd3A6dGVtcGxhdGUtcGFydCB7InNsdWciOiJmb290ZXIiLCJ0YWdOYW1lIjoiZGl2In0gLy0tPgo=',
'templates/full-width.html' => 'PCEtLSB3cDp0ZW1wbGF0ZS1wYXJ0IHsic2x1ZyI6ImhlYWRlciIsInRhZ05hbWUiOiJoZWFkZXIifSAvLS0+Cgo8IS0tIHdwOmdyb3VwIHsidGFnTmFtZSI6Im1haW4iLCJsYXlvdXQiOnsidHlwZSI6ImRlZmF1bHQifX0gLS0+CjxtYWluIGNsYXNzPSJ3cC1ibG9jay1ncm91cCI+PCEtLSB3cDpwb3N0LWNvbnRlbnQgeyJsYXlvdXQiOnsidHlwZSI6ImNvbnN0cmFpbmVkIiwiY29udGVudFNpemUiOiIxMjAwcHgiLCJ3aWRlU2l6ZSI6IjEyMDBweCJ9fSAvLS0+PC9tYWluPgo8IS0tIC93cDpncm91cCAtLT4KCjwhLS0gd3A6dGVtcGxhdGUtcGFydCB7InNsdWciOiJmb290ZXIiLCJ0YWdOYW1lIjoiZGl2In0gLy0tPgo=',
'templates/index.html' => 'PCEtLSB3cDp0ZW1wbGF0ZS1wYXJ0IHsic2x1ZyI6ImhlYWRlciIsInRhZ05hbWUiOiJoZWFkZXIifSAvLS0+Cgo8IS0tIHdwOmdyb3VwIHsidGFnTmFtZSI6Im1haW4iLCJsYXlvdXQiOnsidHlwZSI6ImRlZmF1bHQifX0gLS0+CjxtYWluIGNsYXNzPSJ3cC1ibG9jay1ncm91cCI+PCEtLSB3cDpncm91cCB7ImNsYXNzTmFtZSI6Im56bS1wYWdlaGVybyIsInN0eWxlIjp7InNwYWNpbmciOnsicGFkZGluZyI6eyJ0b3AiOiJjbGFtcCgyLjc1cmVtLDZ2dyw0Ljc1cmVtKSIsImJvdHRvbSI6ImNsYW1wKDIuNXJlbSw1dncsNHJlbSkifX19LCJsYXlvdXQiOnsidHlwZSI6ImRlZmF1bHQifX0gLS0+CjxkaXYgY2xhc3M9IndwLWJsb2NrLWdyb3VwIG56bS1wYWdlaGVybyIgc3R5bGU9InBhZGRpbmctdG9wOmNsYW1wKDIuNzVyZW0sNnZ3LDQuNzVyZW0pO3BhZGRpbmctYm90dG9tOmNsYW1wKDIuNXJlbSw1dncsNHJlbSkiPjwhLS0gd3A6cGFyYWdyYXBoIHsiY2xhc3NOYW1lIjoibnptLWV5ZWJyb3cifSAtLT4KPHAgY2xhc3M9Im56bS1leWVicm93Ij5OaXphbWl5ZSBIb3NwaXRhbDwvcD4KPCEtLSAvd3A6cGFyYWdyYXBoIC0tPgoKPCEtLSB3cDpoZWFkaW5nIHsibGV2ZWwiOjF9IC0tPgo8aDEgY2xhc3M9IndwLWJsb2NrLWhlYWRpbmciPlN0YXkgSGVhbHRoeTwvaDE+CjwhLS0gL3dwOmhlYWRpbmcgLS0+PC9kaXY+CjwhLS0gL3dwOmdyb3VwIC0tPgoKPCEtLSB3cDpncm91cCB7ImNsYXNzTmFtZSI6Im56bS1zZWN0aW9uLS10aWdodCIsInN0eWxlIjp7InNwYWNpbmciOnsicGFkZGluZyI6eyJib3R0b20iOiJ2YXI6cHJlc2V0fHNwYWNpbmd8NjAifX19LCJsYXlvdXQiOnsidHlwZSI6ImNvbnN0cmFpbmVkIiwiY29udGVudFNpemUiOiIxMjAwcHgifX0gLS0+CjxkaXYgY2xhc3M9IndwLWJsb2NrLWdyb3VwIG56bS1zZWN0aW9uLS10aWdodCIgc3R5bGU9InBhZGRpbmctYm90dG9tOnZhcigtLXdwLS1wcmVzZXQtLXNwYWNpbmctLTYwKSI+PCEtLSB3cDpxdWVyeSB7InF1ZXJ5SWQiOjEsInF1ZXJ5Ijp7InBlclBhZ2UiOjksInBhZ2VzIjowLCJvZmZzZXQiOjAsInBvc3RUeXBlIjoicG9zdCIsIm9yZGVyIjoiZGVzYyIsIm9yZGVyQnkiOiJkYXRlIiwiaW5oZXJpdCI6dHJ1ZX0sImNsYXNzTmFtZSI6Im56bS1wb3N0cyJ9IC0tPgo8ZGl2IGNsYXNzPSJ3cC1ibG9jay1xdWVyeSBuem0tcG9zdHMiPjwhLS0gd3A6cG9zdC10ZW1wbGF0ZSB7ImxheW91dCI6eyJ0eXBlIjoiZ3JpZCIsImNvbHVtbkNvdW50IjozLCJtaW5pbXVtQ29sdW1uV2lkdGgiOiIyODBweCJ9fSAtLT4KPCEtLSB3cDpwb3N0LWZlYXR1cmVkLWltYWdlIHsiaXNMaW5rIjp0cnVlfSAvLS0+Cgo8IS0tIHdwOmdyb3VwIHsiY2xhc3NOYW1lIjoibnptLXBvc3QtYm9keSIsImxheW91dCI6eyJ0eXBlIjoiZGVmYXVsdCJ9fSAtLT4KPGRpdiBjbGFzcz0id3AtYmxvY2stZ3JvdXAgbnptLXBvc3QtYm9keSI+PCEtLSB3cDpwb3N0LWRhdGUgLy0tPgoKPCEtLSB3cDpwb3N0LXRpdGxlIHsibGV2ZWwiOjMsImlzTGluayI6dHJ1ZX0gLy0tPgoKPCEtLSB3cDpwb3N0LWV4Y2VycHQgeyJtb3JlVGV4dCI6IlJlYWQgbW9yZSDihpIiLCJleGNlcnB0TGVuZ3RoIjoyNH0gLy0tPjwvZGl2Pgo8IS0tIC93cDpncm91cCAtLT4KPCEtLSAvd3A6cG9zdC10ZW1wbGF0ZSAtLT4KCjwhLS0gd3A6cXVlcnktcGFnaW5hdGlvbiB7ImxheW91dCI6eyJ0eXBlIjoiZmxleCIsImp1c3RpZnlDb250ZW50IjoiY2VudGVyIn19IC0tPgo8IS0tIHdwOnF1ZXJ5LXBhZ2luYXRpb24tcHJldmlvdXMgLy0tPgo8IS0tIHdwOnF1ZXJ5LXBhZ2luYXRpb24tbnVtYmVycyAvLS0+CjwhLS0gd3A6cXVlcnktcGFnaW5hdGlvbi1uZXh0IC8tLT4KPCEtLSAvd3A6cXVlcnktcGFnaW5hdGlvbiAtLT4KCjwhLS0gd3A6cXVlcnktbm8tcmVzdWx0cyAtLT4KPCEtLSB3cDpwYXJhZ3JhcGggLS0+CjxwPk5vdGhpbmcgZm91bmQgaGVyZSB5ZXQuPC9wPgo8IS0tIC93cDpwYXJhZ3JhcGggLS0+CjwhLS0gL3dwOnF1ZXJ5LW5vLXJlc3VsdHMgLS0+PC9kaXY+CjwhLS0gL3dwOnF1ZXJ5IC0tPjwvZGl2Pgo8IS0tIC93cDpncm91cCAtLT48L21haW4+CjwhLS0gL3dwOmdyb3VwIC0tPgoKPCEtLSB3cDp0ZW1wbGF0ZS1wYXJ0IHsic2x1ZyI6ImZvb3RlciIsInRhZ05hbWUiOiJkaXYifSAvLS0+Cg==',
'templates/page.html' => 'PCEtLSB3cDp0ZW1wbGF0ZS1wYXJ0IHsic2x1ZyI6ImhlYWRlciIsInRhZ05hbWUiOiJoZWFkZXIifSAvLS0+Cgo8IS0tIHdwOmdyb3VwIHsidGFnTmFtZSI6Im1haW4iLCJsYXlvdXQiOnsidHlwZSI6ImRlZmF1bHQifX0gLS0+CjxtYWluIGNsYXNzPSJ3cC1ibG9jay1ncm91cCI+PCEtLSB3cDp0ZW1wbGF0ZS1wYXJ0IHsic2x1ZyI6InBhZ2UtaGVybyIsInRhZ05hbWUiOiJzZWN0aW9uIn0gLy0tPgoKPCEtLSB3cDpncm91cCB7ImNsYXNzTmFtZSI6Im56bS1zZWN0aW9uLS10aWdodCIsInN0eWxlIjp7InNwYWNpbmciOnsicGFkZGluZyI6eyJib3R0b20iOiJ2YXI6cHJlc2V0fHNwYWNpbmd8NjAifX19LCJsYXlvdXQiOnsidHlwZSI6ImNvbnN0cmFpbmVkIiwiY29udGVudFNpemUiOiI4NjBweCIsIndpZGVTaXplIjoiMTIwMHB4In19IC0tPgo8ZGl2IGNsYXNzPSJ3cC1ibG9jay1ncm91cCBuem0tc2VjdGlvbi0tdGlnaHQiIHN0eWxlPSJwYWRkaW5nLWJvdHRvbTp2YXIoLS13cC0tcHJlc2V0LS1zcGFjaW5nLS02MCkiPjwhLS0gd3A6cG9zdC1jb250ZW50IHsiY2xhc3NOYW1lIjoibnptLWNvbnRlbnQiLCJsYXlvdXQiOnsidHlwZSI6ImNvbnN0cmFpbmVkIiwiY29udGVudFNpemUiOiI4NjBweCIsIndpZGVTaXplIjoiMTIwMHB4In19IC8tLT48L2Rpdj4KPCEtLSAvd3A6Z3JvdXAgLS0+PC9tYWluPgo8IS0tIC93cDpncm91cCAtLT4KCjwhLS0gd3A6dGVtcGxhdGUtcGFydCB7InNsdWciOiJmb290ZXIiLCJ0YWdOYW1lIjoiZGl2In0gLy0tPgo=',
'templates/search.html' => 'PCEtLSB3cDp0ZW1wbGF0ZS1wYXJ0IHsic2x1ZyI6ImhlYWRlciIsInRhZ05hbWUiOiJoZWFkZXIifSAvLS0+Cgo8IS0tIHdwOmdyb3VwIHsidGFnTmFtZSI6Im1haW4iLCJsYXlvdXQiOnsidHlwZSI6ImRlZmF1bHQifX0gLS0+CjxtYWluIGNsYXNzPSJ3cC1ibG9jay1ncm91cCI+PCEtLSB3cDpncm91cCB7ImNsYXNzTmFtZSI6Im56bS1wYWdlaGVybyIsInN0eWxlIjp7InNwYWNpbmciOnsicGFkZGluZyI6eyJ0b3AiOiJjbGFtcCgyLjc1cmVtLDZ2dyw0Ljc1cmVtKSIsImJvdHRvbSI6ImNsYW1wKDIuNXJlbSw1dncsNHJlbSkifX19LCJsYXlvdXQiOnsidHlwZSI6ImRlZmF1bHQifX0gLS0+CjxkaXYgY2xhc3M9IndwLWJsb2NrLWdyb3VwIG56bS1wYWdlaGVybyIgc3R5bGU9InBhZGRpbmctdG9wOmNsYW1wKDIuNzVyZW0sNnZ3LDQuNzVyZW0pO3BhZGRpbmctYm90dG9tOmNsYW1wKDIuNXJlbSw1dncsNHJlbSkiPjwhLS0gd3A6cGFyYWdyYXBoIHsiY2xhc3NOYW1lIjoibnptLWV5ZWJyb3cifSAtLT4KPHAgY2xhc3M9Im56bS1leWVicm93Ij5OaXphbWl5ZSBIb3NwaXRhbDwvcD4KPCEtLSAvd3A6cGFyYWdyYXBoIC0tPgoKPCEtLSB3cDpxdWVyeS10aXRsZSB7InR5cGUiOiJzZWFyY2gifSAvLS0+Cgo8IS0tIHdwOnNlYXJjaCB7ImxhYmVsIjoiU2VhcmNoIiwic2hvd0xhYmVsIjpmYWxzZSwiYnV0dG9uVGV4dCI6IlNlYXJjaCIsInN0eWxlIjp7InNwYWNpbmciOnsibWFyZ2luIjp7InRvcCI6IjEuNXJlbSJ9fX19IC8tLT48L2Rpdj4KPCEtLSAvd3A6Z3JvdXAgLS0+Cgo8IS0tIHdwOmdyb3VwIHsiY2xhc3NOYW1lIjoibnptLXNlY3Rpb24tLXRpZ2h0Iiwic3R5bGUiOnsic3BhY2luZyI6eyJwYWRkaW5nIjp7ImJvdHRvbSI6InZhcjpwcmVzZXR8c3BhY2luZ3w2MCJ9fX0sImxheW91dCI6eyJ0eXBlIjoiY29uc3RyYWluZWQiLCJjb250ZW50U2l6ZSI6IjEyMDBweCJ9fSAtLT4KPGRpdiBjbGFzcz0id3AtYmxvY2stZ3JvdXAgbnptLXNlY3Rpb24tLXRpZ2h0IiBzdHlsZT0icGFkZGluZy1ib3R0b206dmFyKC0td3AtLXByZXNldC0tc3BhY2luZy0tNjApIj48IS0tIHdwOnF1ZXJ5IHsicXVlcnlJZCI6MSwicXVlcnkiOnsicGVyUGFnZSI6OSwicGFnZXMiOjAsIm9mZnNldCI6MCwicG9zdFR5cGUiOiJhbnkiLCJvcmRlciI6ImRlc2MiLCJvcmRlckJ5IjoiZGF0ZSIsImluaGVyaXQiOnRydWV9LCJjbGFzc05hbWUiOiJuem0tcG9zdHMifSAtLT4KPGRpdiBjbGFzcz0id3AtYmxvY2stcXVlcnkgbnptLXBvc3RzIj48IS0tIHdwOnBvc3QtdGVtcGxhdGUgeyJsYXlvdXQiOnsidHlwZSI6ImdyaWQiLCJjb2x1bW5Db3VudCI6MywibWluaW11bUNvbHVtbldpZHRoIjoiMjgwcHgifX0gLS0+CjwhLS0gd3A6cG9zdC1mZWF0dXJlZC1pbWFnZSB7ImlzTGluayI6dHJ1ZX0gLy0tPgoKPCEtLSB3cDpncm91cCB7ImNsYXNzTmFtZSI6Im56bS1wb3N0LWJvZHkiLCJsYXlvdXQiOnsidHlwZSI6ImRlZmF1bHQifX0gLS0+CjxkaXYgY2xhc3M9IndwLWJsb2NrLWdyb3VwIG56bS1wb3N0LWJvZHkiPjwhLS0gd3A6cG9zdC1kYXRlIC8tLT4KCjwhLS0gd3A6cG9zdC10aXRsZSB7ImxldmVsIjozLCJpc0xpbmsiOnRydWV9IC8tLT4KCjwhLS0gd3A6cG9zdC1leGNlcnB0IHsibW9yZVRleHQiOiJSZWFkIG1vcmUg4oaSIiwiZXhjZXJwdExlbmd0aCI6MjR9IC8tLT48L2Rpdj4KPCEtLSAvd3A6Z3JvdXAgLS0+CjwhLS0gL3dwOnBvc3QtdGVtcGxhdGUgLS0+Cgo8IS0tIHdwOnF1ZXJ5LXBhZ2luYXRpb24geyJsYXlvdXQiOnsidHlwZSI6ImZsZXgiLCJqdXN0aWZ5Q29udGVudCI6ImNlbnRlciJ9fSAtLT4KPCEtLSB3cDpxdWVyeS1wYWdpbmF0aW9uLXByZXZpb3VzIC8tLT4KPCEtLSB3cDpxdWVyeS1wYWdpbmF0aW9uLW51bWJlcnMgLy0tPgo8IS0tIHdwOnF1ZXJ5LXBhZ2luYXRpb24tbmV4dCAvLS0+CjwhLS0gL3dwOnF1ZXJ5LXBhZ2luYXRpb24gLS0+Cgo8IS0tIHdwOnF1ZXJ5LW5vLXJlc3VsdHMgLS0+CjwhLS0gd3A6cGFyYWdyYXBoIC0tPgo8cD5Ob3RoaW5nIGZvdW5kIGhlcmUgeWV0LjwvcD4KPCEtLSAvd3A6cGFyYWdyYXBoIC0tPgo8IS0tIC93cDpxdWVyeS1uby1yZXN1bHRzIC0tPjwvZGl2Pgo8IS0tIC93cDpxdWVyeSAtLT48L2Rpdj4KPCEtLSAvd3A6Z3JvdXAgLS0+PC9tYWluPgo8IS0tIC93cDpncm91cCAtLT4KCjwhLS0gd3A6dGVtcGxhdGUtcGFydCB7InNsdWciOiJmb290ZXIiLCJ0YWdOYW1lIjoiZGl2In0gLy0tPgo=',
'templates/single-doctor.html' => 'PCEtLSB3cDp0ZW1wbGF0ZS1wYXJ0IHsic2x1ZyI6ImhlYWRlciIsInRhZ05hbWUiOiJoZWFkZXIifSAvLS0+Cgo8IS0tIHdwOmdyb3VwIHsidGFnTmFtZSI6Im1haW4iLCJsYXlvdXQiOnsidHlwZSI6ImRlZmF1bHQifX0gLS0+CjxtYWluIGNsYXNzPSJ3cC1ibG9jay1ncm91cCI+PCEtLSB3cDp0ZW1wbGF0ZS1wYXJ0IHsic2x1ZyI6InBhZ2UtaGVybyIsInRhZ05hbWUiOiJzZWN0aW9uIn0gLy0tPgoKPCEtLSB3cDpncm91cCB7ImNsYXNzTmFtZSI6Im56bS1zZWN0aW9uLS10aWdodCIsInN0eWxlIjp7InNwYWNpbmciOnsicGFkZGluZyI6eyJib3R0b20iOiJ2YXI6cHJlc2V0fHNwYWNpbmd8NjAifX19LCJsYXlvdXQiOnsidHlwZSI6ImNvbnN0cmFpbmVkIiwiY29udGVudFNpemUiOiIxMjAwcHgifX0gLS0+CjxkaXYgY2xhc3M9IndwLWJsb2NrLWdyb3VwIG56bS1zZWN0aW9uLS10aWdodCIgc3R5bGU9InBhZGRpbmctYm90dG9tOnZhcigtLXdwLS1wcmVzZXQtLXNwYWNpbmctLTYwKSI+PCEtLSB3cDpjb2x1bW5zIHsiY2xhc3NOYW1lIjoibnptLWRvY2xheW91dCIsInN0eWxlIjp7InNwYWNpbmciOnsiYmxvY2tHYXAiOnsibGVmdCI6ImNsYW1wKDEuNzVyZW0sNHZ3LDMuNXJlbSkiLCJ0b3AiOiIxLjc1cmVtIn19fX0gLS0+CjxkaXYgY2xhc3M9IndwLWJsb2NrLWNvbHVtbnMgbnptLWRvY2xheW91dCI+PCEtLSB3cDpjb2x1bW4geyJ3aWR0aCI6IjMwJSJ9IC0tPgo8ZGl2IGNsYXNzPSJ3cC1ibG9jay1jb2x1bW4iIHN0eWxlPSJmbGV4LWJhc2lzOjMwJSI+PCEtLSB3cDpzaG9ydGNvZGUgLS0+Cltuem1fZG9jdG9yX3Bob3RvXQo8IS0tIC93cDpzaG9ydGNvZGUgLS0+PC9kaXY+CjwhLS0gL3dwOmNvbHVtbiAtLT4KCjwhLS0gd3A6Y29sdW1uIHsid2lkdGgiOiI3MCUifSAtLT4KPGRpdiBjbGFzcz0id3AtYmxvY2stY29sdW1uIiBzdHlsZT0iZmxleC1iYXNpczo3MCUiPjwhLS0gd3A6c2hvcnRjb2RlIC0tPgpbbnptX2RvY3Rvcl9hY3Rpb25zXQo8IS0tIC93cDpzaG9ydGNvZGUgLS0+Cgo8IS0tIHdwOnBvc3QtY29udGVudCB7ImNsYXNzTmFtZSI6Im56bS1jb250ZW50IiwibGF5b3V0Ijp7InR5cGUiOiJkZWZhdWx0In19IC8tLT4KCjwhLS0gd3A6aHRtbCAtLT4KPHAgc3R5bGU9Im1hcmdpbi10b3A6Mi41cmVtIj48YSBocmVmPSIvZG9jdG9ycy8iPuKGkCBBbGwgZG9jdG9yczwvYT48L3A+CjwhLS0gL3dwOmh0bWwgLS0+PC9kaXY+CjwhLS0gL3dwOmNvbHVtbiAtLT48L2Rpdj4KPCEtLSAvd3A6Y29sdW1ucyAtLT48L2Rpdj4KPCEtLSAvd3A6Z3JvdXAgLS0+PC9tYWluPgo8IS0tIC93cDpncm91cCAtLT4KCjwhLS0gd3A6dGVtcGxhdGUtcGFydCB7InNsdWciOiJmb290ZXIiLCJ0YWdOYW1lIjoiZGl2In0gLy0tPgo=',
'templates/single.html' => 'PCEtLSB3cDp0ZW1wbGF0ZS1wYXJ0IHsic2x1ZyI6ImhlYWRlciIsInRhZ05hbWUiOiJoZWFkZXIifSAvLS0+Cgo8IS0tIHdwOmdyb3VwIHsidGFnTmFtZSI6Im1haW4iLCJsYXlvdXQiOnsidHlwZSI6ImRlZmF1bHQifX0gLS0+CjxtYWluIGNsYXNzPSJ3cC1ibG9jay1ncm91cCI+PCEtLSB3cDpncm91cCB7ImNsYXNzTmFtZSI6Im56bS1wYWdlaGVybyIsInN0eWxlIjp7InNwYWNpbmciOnsicGFkZGluZyI6eyJ0b3AiOiJjbGFtcCgyLjc1cmVtLDZ2dyw0Ljc1cmVtKSIsImJvdHRvbSI6ImNsYW1wKDIuNXJlbSw1dncsNHJlbSkifX19LCJsYXlvdXQiOnsidHlwZSI6ImRlZmF1bHQifX0gLS0+CjxkaXYgY2xhc3M9IndwLWJsb2NrLWdyb3VwIG56bS1wYWdlaGVybyIgc3R5bGU9InBhZGRpbmctdG9wOmNsYW1wKDIuNzVyZW0sNnZ3LDQuNzVyZW0pO3BhZGRpbmctYm90dG9tOmNsYW1wKDIuNXJlbSw1dncsNHJlbSkiPjwhLS0gd3A6c2hvcnRjb2RlIC0tPgpbbnptX2V5ZWJyb3ddCjwhLS0gL3dwOnNob3J0Y29kZSAtLT4KCjwhLS0gd3A6cG9zdC10aXRsZSB7ImxldmVsIjoxfSAvLS0+Cgo8IS0tIHdwOnBvc3QtZGF0ZSB7ImNsYXNzTmFtZSI6Im56bS1tdXRlZCIsInN0eWxlIjp7InNwYWNpbmciOnsibWFyZ2luIjp7InRvcCI6IjFyZW0ifX19fSAvLS0+PC9kaXY+CjwhLS0gL3dwOmdyb3VwIC0tPgoKPCEtLSB3cDpncm91cCB7ImNsYXNzTmFtZSI6Im56bS1zZWN0aW9uLS10aWdodCIsInN0eWxlIjp7InNwYWNpbmciOnsicGFkZGluZyI6eyJib3R0b20iOiJ2YXI6cHJlc2V0fHNwYWNpbmd8NjAifX19LCJsYXlvdXQiOnsidHlwZSI6ImNvbnN0cmFpbmVkIiwiY29udGVudFNpemUiOiI3ODBweCIsIndpZGVTaXplIjoiMTEwMHB4In19IC0tPgo8ZGl2IGNsYXNzPSJ3cC1ibG9jay1ncm91cCBuem0tc2VjdGlvbi0tdGlnaHQiIHN0eWxlPSJwYWRkaW5nLWJvdHRvbTp2YXIoLS13cC0tcHJlc2V0LS1zcGFjaW5nLS02MCkiPjwhLS0gd3A6cG9zdC1mZWF0dXJlZC1pbWFnZSB7ImFsaWduIjoid2lkZSIsImNsYXNzTmFtZSI6Im56bS1pbWctcm91bmRlZCIsInN0eWxlIjp7InNwYWNpbmciOnsibWFyZ2luIjp7ImJvdHRvbSI6IjIuNXJlbSJ9fX19IC8tLT4KCjwhLS0gd3A6cG9zdC1jb250ZW50IHsiY2xhc3NOYW1lIjoibnptLWNvbnRlbnQiLCJsYXlvdXQiOnsidHlwZSI6ImNvbnN0cmFpbmVkIn19IC8tLT4KCjwhLS0gd3A6c2VwYXJhdG9yIHsic3R5bGUiOnsic3BhY2luZyI6eyJtYXJnaW4iOnsidG9wIjoiM3JlbSIsImJvdHRvbSI6IjEuNXJlbSJ9fX19IC0tPgo8aHIgY2xhc3M9IndwLWJsb2NrLXNlcGFyYXRvciBoYXMtYWxwaGEtY2hhbm5lbC1vcGFjaXR5IiBzdHlsZT0ibWFyZ2luLXRvcDozcmVtO21hcmdpbi1ib3R0b206MS41cmVtIi8+CjwhLS0gL3dwOnNlcGFyYXRvciAtLT4KCjwhLS0gd3A6cG9zdC1uYXZpZ2F0aW9uLWxpbmsgeyJ0eXBlIjoicHJldmlvdXMiLCJzaG93VGl0bGUiOnRydWUsImxpbmtMYWJlbCI6dHJ1ZX0gLy0tPgoKPCEtLSB3cDpwb3N0LW5hdmlnYXRpb24tbGluayB7InNob3dUaXRsZSI6dHJ1ZSwibGlua0xhYmVsIjp0cnVlfSAvLS0+PC9kaXY+CjwhLS0gL3dwOmdyb3VwIC0tPjwvbWFpbj4KPCEtLSAvd3A6Z3JvdXAgLS0+Cgo8IS0tIHdwOnRlbXBsYXRlLXBhcnQgeyJzbHVnIjoiZm9vdGVyIiwidGFnTmFtZSI6ImRpdiJ9IC8tLT4K',
'theme.json' => 'ewogICIkc2NoZW1hIjogImh0dHBzOi8vc2NoZW1hcy53cC5vcmcvdHJ1bmsvdGhlbWUuanNvbiIsCiAgInZlcnNpb24iOiAzLAogICJzZXR0aW5ncyI6IHsKICAgICJhcHBlYXJhbmNlVG9vbHMiOiB0cnVlLAogICAgInVzZVJvb3RQYWRkaW5nQXdhcmVBbGlnbm1lbnRzIjogdHJ1ZSwKICAgICJsYXlvdXQiOiB7ICJjb250ZW50U2l6ZSI6ICI3ODBweCIsICJ3aWRlU2l6ZSI6ICIxMjAwcHgiIH0sCiAgICAiY29sb3IiOiB7CiAgICAgICJkZWZhdWx0UGFsZXR0ZSI6IGZhbHNlLAogICAgICAiZGVmYXVsdEdyYWRpZW50cyI6IGZhbHNlLAogICAgICAicGFsZXR0ZSI6IFsKICAgICAgICB7ICJzbHVnIjogImJsdWUiLCAiY29sb3IiOiAiIzI3NDc5RCIsICJuYW1lIjogIk5pemFtaXllIEJsdWUiIH0sCiAgICAgICAgeyAic2x1ZyI6ICJibHVlLWRhcmsiLCAiY29sb3IiOiAiIzFDMzU3NyIsICJuYW1lIjogIkRlZXAgQmx1ZSIgfSwKICAgICAgICB7ICJzbHVnIjogIm5hdnkiLCAiY29sb3IiOiAiIzExMUY0NSIsICJuYW1lIjogIk5hdnkiIH0sCiAgICAgICAgeyAic2x1ZyI6ICJhY2NlbnQiLCAiY29sb3IiOiAiIzRCQTZEQyIsICJuYW1lIjogIlNreSBBY2NlbnQiIH0sCiAgICAgICAgeyAic2x1ZyI6ICJza3kiLCAiY29sb3IiOiAiI0VFRjNGQyIsICJuYW1lIjogIkxpZ2h0IFNreSIgfSwKICAgICAgICB7ICJzbHVnIjogInNreS0yIiwgImNvbG9yIjogIiNGNkY5RkUiLCAibmFtZSI6ICJQYWxlIFNreSIgfSwKICAgICAgICB7ICJzbHVnIjogImxpbmUiLCAiY29sb3IiOiAiI0RDRTRGMyIsICJuYW1lIjogIkxpbmUiIH0sCiAgICAgICAgeyAic2x1ZyI6ICJpbmsiLCAiY29sb3IiOiAiIzE1MjAzRCIsICJuYW1lIjogIkluayIgfSwKICAgICAgICB7ICJzbHVnIjogIm11dGVkIiwgImNvbG9yIjogIiM1NjYxN0UiLCAibmFtZSI6ICJNdXRlZCIgfSwKICAgICAgICB7ICJzbHVnIjogIndoaXRlIiwgImNvbG9yIjogIiNGRkZGRkYiLCAibmFtZSI6ICJXaGl0ZSIgfQogICAgICBdLAogICAgICAiZ3JhZGllbnRzIjogWwogICAgICAgIHsgInNsdWciOiAiaGVybyIsICJncmFkaWVudCI6ICJsaW5lYXItZ3JhZGllbnQoMTgwZGVnLCNGNkY5RkUgMCUsI0ZGRkZGRiAxMDAlKSIsICJuYW1lIjogIkhlcm8iIH0sCiAgICAgICAgeyAic2x1ZyI6ICJkZWVwIiwgImdyYWRpZW50IjogImxpbmVhci1ncmFkaWVudCgxMzVkZWcsIzExMUY0NSAwJSwjMjc0NzlEIDgwJSkiLCAibmFtZSI6ICJEZWVwIiB9CiAgICAgIF0KICAgIH0sCiAgICAidHlwb2dyYXBoeSI6IHsKICAgICAgImRlZmF1bHRGb250U2l6ZXMiOiBmYWxzZSwKICAgICAgImZsdWlkIjogdHJ1ZSwKICAgICAgImZvbnRGYW1pbGllcyI6IFsKICAgICAgICB7ICJzbHVnIjogImJvZHkiLCAibmFtZSI6ICJETSBTYW5zIiwgImZvbnRGYW1pbHkiOiAiXCJETSBTYW5zXCIsIHN5c3RlbS11aSwgLWFwcGxlLXN5c3RlbSwgXCJTZWdvZSBVSVwiLCBSb2JvdG8sIEFyaWFsLCBzYW5zLXNlcmlmIiB9CiAgICAgIF0sCiAgICAgICJmb250U2l6ZXMiOiBbCiAgICAgICAgeyAic2x1ZyI6ICJzbWFsbCIsICJzaXplIjogIjAuODc1cmVtIiwgIm5hbWUiOiAiU21hbGwiIH0sCiAgICAgICAgeyAic2x1ZyI6ICJtZWRpdW0iLCAic2l6ZSI6ICIxLjA2MjVyZW0iLCAibmFtZSI6ICJNZWRpdW0iIH0sCiAgICAgICAgeyAic2x1ZyI6ICJsYXJnZSIsICJzaXplIjogIjEuMjVyZW0iLCAibmFtZSI6ICJMYXJnZSIsICJmbHVpZCI6IHsgIm1pbiI6ICIxLjEyNXJlbSIsICJtYXgiOiAiMS4yNXJlbSIgfSB9LAogICAgICAgIHsgInNsdWciOiAieC1sYXJnZSIsICJzaXplIjogIjEuNzVyZW0iLCAibmFtZSI6ICJFeHRyYSBMYXJnZSIsICJmbHVpZCI6IHsgIm1pbiI6ICIxLjRyZW0iLCAibWF4IjogIjEuNzVyZW0iIH0gfSwKICAgICAgICB7ICJzbHVnIjogInh4LWxhcmdlIiwgInNpemUiOiAiMi43NXJlbSIsICJuYW1lIjogIkh1Z2UiLCAiZmx1aWQiOiB7ICJtaW4iOiAiMnJlbSIsICJtYXgiOiAiMi43NXJlbSIgfSB9LAogICAgICAgIHsgInNsdWciOiAiZGlzcGxheSIsICJzaXplIjogIjMuNnJlbSIsICJuYW1lIjogIkRpc3BsYXkiLCAiZmx1aWQiOiB7ICJtaW4iOiAiMi4zcmVtIiwgIm1heCI6ICIzLjZyZW0iIH0gfQogICAgICBdCiAgICB9LAogICAgInNwYWNpbmciOiB7CiAgICAgICJ1bml0cyI6IFsicHgiLCAicmVtIiwgIiUiLCAidnciXSwKICAgICAgInNwYWNpbmdTaXplcyI6IFsKICAgICAgICB7ICJzbHVnIjogIjIwIiwgInNpemUiOiAiMC41cmVtIiwgIm5hbWUiOiAiWFMiIH0sCiAgICAgICAgeyAic2x1ZyI6ICIzMCIsICJzaXplIjogIjFyZW0iLCAibmFtZSI6ICJTIiB9LAogICAgICAgIHsgInNsdWciOiAiNDAiLCAic2l6ZSI6ICIxLjVyZW0iLCAibmFtZSI6ICJNIiB9LAogICAgICAgIHsgInNsdWciOiAiNTAiLCAic2l6ZSI6ICJjbGFtcCgycmVtLDR2dywzcmVtKSIsICJuYW1lIjogIkwiIH0sCiAgICAgICAgeyAic2x1ZyI6ICI2MCIsICJzaXplIjogImNsYW1wKDNyZW0sN3Z3LDZyZW0pIiwgIm5hbWUiOiAiWEwiIH0KICAgICAgXQogICAgfSwKICAgICJjdXN0b20iOiB7ICJyYWRpdXMiOiAiMjJweCIsICJzaGFkb3ciOiAiMCAxOHB4IDUwcHggLTI0cHggcmdiYSgyMyw0NSwxMTAsLjM1KSIgfQogIH0sCiAgInN0eWxlcyI6IHsKICAgICJjb2xvciI6IHsgImJhY2tncm91bmQiOiAidmFyKC0td3AtLXByZXNldC0tY29sb3ItLXdoaXRlKSIsICJ0ZXh0IjogInZhcigtLXdwLS1wcmVzZXQtLWNvbG9yLS1pbmspIiB9LAogICAgInR5cG9ncmFwaHkiOiB7ICJmb250RmFtaWx5IjogInZhcigtLXdwLS1wcmVzZXQtLWZvbnQtZmFtaWx5LS1ib2R5KSIsICJmb250U2l6ZSI6ICJ2YXIoLS13cC0tcHJlc2V0LS1mb250LXNpemUtLW1lZGl1bSkiLCAibGluZUhlaWdodCI6ICIxLjY1IiB9LAogICAgInNwYWNpbmciOiB7CiAgICAgICJwYWRkaW5nIjogeyAibGVmdCI6ICJjbGFtcCgxOHB4LDR2dywzMnB4KSIsICJyaWdodCI6ICJjbGFtcCgxOHB4LDR2dywzMnB4KSIsICJ0b3AiOiAiMCIsICJib3R0b20iOiAiMCIgfSwKICAgICAgImJsb2NrR2FwIjogIjEuMjVyZW0iCiAgICB9LAogICAgImVsZW1lbnRzIjogewogICAgICAibGluayI6IHsgImNvbG9yIjogeyAidGV4dCI6ICJ2YXIoLS13cC0tcHJlc2V0LS1jb2xvci0tYmx1ZSkiIH0sICI6aG92ZXIiOiB7ICJjb2xvciI6IHsgInRleHQiOiAidmFyKC0td3AtLXByZXNldC0tY29sb3ItLWJsdWUtZGFyaykiIH0gfSB9LAogICAgICAiaGVhZGluZyI6IHsgInR5cG9ncmFwaHkiOiB7ICJmb250V2VpZ2h0IjogIjcwMCIsICJsaW5lSGVpZ2h0IjogIjEuMTUiLCAibGV0dGVyU3BhY2luZyI6ICItMC4wMmVtIiB9LCAiY29sb3IiOiB7ICJ0ZXh0IjogInZhcigtLXdwLS1wcmVzZXQtLWNvbG9yLS1pbmspIiB9IH0sCiAgICAgICJoMSI6IHsgInR5cG9ncmFwaHkiOiB7ICJmb250U2l6ZSI6ICJ2YXIoLS13cC0tcHJlc2V0LS1mb250LXNpemUtLWRpc3BsYXkpIiB9IH0sCiAgICAgICJoMiI6IHsgInR5cG9ncmFwaHkiOiB7ICJmb250U2l6ZSI6ICJ2YXIoLS13cC0tcHJlc2V0LS1mb250LXNpemUtLXh4LWxhcmdlKSIgfSB9LAogICAgICAiaDMiOiB7ICJ0eXBvZ3JhcGh5IjogeyAiZm9udFNpemUiOiAidmFyKC0td3AtLXByZXNldC0tZm9udC1zaXplLS14LWxhcmdlKSIgfSB9LAogICAgICAiaDQiOiB7ICJ0eXBvZ3JhcGh5IjogeyAiZm9udFNpemUiOiAidmFyKC0td3AtLXByZXNldC0tZm9udC1zaXplLS1sYXJnZSkiIH0gfSwKICAgICAgImJ1dHRvbiI6IHsKICAgICAgICAiY29sb3IiOiB7ICJiYWNrZ3JvdW5kIjogInZhcigtLXdwLS1wcmVzZXQtLWNvbG9yLS1ibHVlKSIsICJ0ZXh0IjogIiNmZmZmZmYiIH0sCiAgICAgICAgImJvcmRlciI6IHsgInJhZGl1cyI6ICI5OTlweCIgfSwKICAgICAgICAic3BhY2luZyI6IHsgInBhZGRpbmciOiB7ICJ0b3AiOiAiMC44NXJlbSIsICJib3R0b20iOiAiMC44NXJlbSIsICJsZWZ0IjogIjEuNnJlbSIsICJyaWdodCI6ICIxLjZyZW0iIH0gfSwKICAgICAgICAidHlwb2dyYXBoeSI6IHsgImZvbnRXZWlnaHQiOiAiNjAwIiwgImZvbnRTaXplIjogIjFyZW0iIH0sCiAgICAgICAgIjpob3ZlciI6IHsgImNvbG9yIjogeyAiYmFja2dyb3VuZCI6ICJ2YXIoLS13cC0tcHJlc2V0LS1jb2xvci0tYmx1ZS1kYXJrKSIsICJ0ZXh0IjogIiNmZmZmZmYiIH0gfQogICAgICB9CiAgICB9LAogICAgImJsb2NrcyI6IHsKICAgICAgImNvcmUvc2VwYXJhdG9yIjogeyAiY29sb3IiOiB7ICJ0ZXh0IjogInZhcigtLXdwLS1wcmVzZXQtLWNvbG9yLS1saW5lKSIgfSB9LAogICAgICAiY29yZS9xdW90ZSI6IHsgImJvcmRlciI6IHsgImxlZnQiOiB7ICJjb2xvciI6ICJ2YXIoLS13cC0tcHJlc2V0LS1jb2xvci0tYmx1ZSkiLCAid2lkdGgiOiAiNHB4IiB9IH0sICJzcGFjaW5nIjogeyAicGFkZGluZyI6IHsgImxlZnQiOiAiMS4yNXJlbSIgfSB9IH0KICAgIH0KICB9LAogICJ0ZW1wbGF0ZVBhcnRzIjogWwogICAgeyAibmFtZSI6ICJoZWFkZXIiLCAidGl0bGUiOiAiSGVhZGVyIiwgImFyZWEiOiAiaGVhZGVyIiB9LAogICAgeyAibmFtZSI6ICJmb290ZXIiLCAidGl0bGUiOiAiRm9vdGVyIiwgImFyZWEiOiAiZm9vdGVyIiB9LAogICAgeyAibmFtZSI6ICJwYWdlLWhlcm8iLCAidGl0bGUiOiAiUGFnZSBIZXJvIiwgImFyZWEiOiAidW5jYXRlZ29yaXplZCIgfSwKICAgIHsgIm5hbWUiOiAiZGVwYXJ0bWVudC1zaWRlYmFyIiwgInRpdGxlIjogIkRlcGFydG1lbnQgU2lkZWJhciIsICJhcmVhIjogInVuY2F0ZWdvcml6ZWQiIH0KICBdLAogICJjdXN0b21UZW1wbGF0ZXMiOiBbCiAgICB7ICJuYW1lIjogImRlcGFydG1lbnQiLCAidGl0bGUiOiAiRGVwYXJ0bWVudCBQYWdlIiwgInBvc3RUeXBlcyI6IFsicGFnZSJdIH0sCiAgICB7ICJuYW1lIjogImRvY3RvcnMiLCAidGl0bGUiOiAiRG9jdG9ycyBEaXJlY3RvcnkiLCAicG9zdFR5cGVzIjogWyJwYWdlIl0gfSwKICAgIHsgIm5hbWUiOiAiZnVsbC13aWR0aCIsICJ0aXRsZSI6ICJGdWxsIFdpZHRoIChubyB0aXRsZSkiLCAicG9zdFR5cGVzIjogWyJwYWdlIl0gfQogIF0KfQo=',
); }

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
		foreach ( array( 'About Us' => '/about-us/', 'Why Nizamiye' => '/why-nizamiye-hospital/', 'From the Medical Director' => '/from-the-medical-director/', 'Mission & Vision' => '/mission-vision/', 'Quality Policy' => '/our-quality-policy/', 'Nizamiye Cares' => '/nizamiye-cares/', 'Community Health' => '/community-health/', 'Partners' => '/partners/', 'Press' => '/about-us-2/' ) as $l => $u ) {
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
			. $this->nl( 'Stay Healthy', '/stay-healthy/' )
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
		$extra = json_decode( base64_decode( 'eyJwbGFzdGljLXN1cmdlcnkiOiAiUGxhc3RpYyBTdXJnZXJ5IiwgImxhYm9yYXRvcnkiOiAiUGF0aG9sb2d5ICYgTGFib3JhdG9yeSIsICJwaHlzaW90aGVyYXB5IjogIlBoeXNpb3RoZXJhcHkifQ==' ), true );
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
		$data = json_decode( base64_decode( 'eyJEIjogW3siaWQiOiA3ODMzLCAibmFtZSI6ICJEci4gTXVzdGFmYSBBaHNlbiIsICJkZXB0IjogWyJnZW5lcmFsLXN1cmdlcnkiXSwgImpvYiI6ICJTZW5pb3IgQ29uc3VsdGFudCBHZW5lcmFsIFN1cmdlb24iLCAieWVhcnMiOiAiMzAiLCAicHJvYyI6ICJUaG91c2FuZHMgb2Ygb3BlcmF0aW9ucyIsICJzdGF0ZW1lbnQiOiAiQmVjb21lIGEgZ29vZCBkb2N0b3IsIGFuZCBrZWVwIGNvbXBhc3Npb24gYW5kIHRydXN0IGZvciBldmVyeW9uZS4iLCAicXVhbHMiOiBbIlN1cmdlcnkgcmVzaWRlbmN5LCBFZ2UgVW5pdmVyc2l0eSBNZWRpY2FsIFNjaG9vbCwgSXptaXIsIFR1cmtleSIsICJEb2N0b3Igb2YgTWVkaWNpbmUsIEhhY2V0dGVwZSBVbml2ZXJzaXR5LCBBbmthcmEiXSwgImV4cCI6IFsiU3BlY2lhbGlzdCBHZW5lcmFsIFN1cmdlb24sIE5pemFtaXllIEhvc3BpdGFsLCBBYnVqYSAoc2luY2UgMjAxMykiLCAiTWVkaWNhbCBEaXJlY3RvciwgTml6YW1peWUgSG9zcGl0YWwsIEFidWphICgyMDEzXHUyMDEzMjAxOCkiLCAiU2VuaW9yIExlY3R1cmVyIGluIEdlbmVyYWwgU3VyZ2VyeSwgTmlsZSBVbml2ZXJzaXR5IG9mIE5pZ2VyaWEgKHNpbmNlIDIwMjApIiwgIkRlcHV0eSBNZWRpY2FsIERpcmVjdG9yLCBCYWhhciBIb3NwaXRhbCwgQnVyc2EsIFR1cmtleSAoMjAwMFx1MjAxMzIwMTEpIl0sICJtZW1iZXIiOiBbIlR1cmtpc2ggTWVkaWNhbCBBc3NvY2lhdGlvbiJdLCAiZXh0cmEiOiAiSGFzIDE1KyB5ZWFycyBvZiBleHBlcmllbmNlIGluIGhvc3BpdGFsIGFuZCBxdWFsaXR5IG1hbmFnZW1lbnQgYWxvbmdzaWRlIGhpcyBzdXJnaWNhbCBwcmFjdGljZS4ifSwgeyJpZCI6IDc4MjIsICJuYW1lIjogIkRyLiBNZWhtZXQgQWtndW4iLCAiZGVwdCI6IFsiZGVudGlzdHJ5Il0sICJqb2IiOiAiQ29uc3VsdGFudCBEZW50aXN0IFx1MjAxMyBJbXBsYW50b2xvZ3kiLCAieWVhcnMiOiAiMzUiLCAicHJvYyI6ICIzMCwwMDAiLCAiZXhwZXJ0aXNlIjogWyJEZW50YWwgaW1wbGFudG9sb2d5IiwgIkltcGxhbnQgc3VyZ2VyeSBzaW5jZSAxOTk3LCBpbmNsdWRpbmcgb3BlbiBhbmQgY2xvc2VkIHNpbnVzIGxpZnRpbmciLCAiV2lzZG9tIHRvb3RoIHN1cmdlcnkiLCAiUm9vdCBjYW5hbCB0cmVhdG1lbnQiLCAiWmlyY29uaXVtIGFuZCBtZXRhbC1jZXJhbWljIGNyb3ducywgaW5sYXlzIGFuZCBvbmxheXMiLCAiRnVsbCBhbmQgcGFydGlhbCBkZW50dXJlcyIsICJEaWdpdGFsIGludHJhb3JhbCBzY2FubmluZywgcGFub3JhbWljIGFuZCBDVCBhbmFseXNpcyJdLCAicXVhbHMiOiBbIkRvY3RvciBvZiBEZW50YWwgU3VyZ2VyeSwgR2F6aSBVbml2ZXJzaXR5IEZhY3VsdHkgb2YgRGVudGlzdHJ5LCBBbmthcmEgKDE5OTApIl0sICJleHAiOiBbIkRlbnRpc3QsIE5pemFtaXllIEhvc3BpdGFsLCBBYnVqYSAoc2luY2UgMjAxOCkiLCAiRGVudGlzdCwgU21pbGUgRGVudGFsLCBNYXB1dG8sIE1vemFtYmlxdWUgKDIwMTdcdTIwMTMyMDE4KSIsICJEZW50aXN0LCBLbGluaWthbnRhbHlhIERlbnRhbCBDbGluaWMsIEFudGFseWEsIFR1cmtleSAoMjAxMlx1MjAxMzIwMTYpIiwgIk93biBkZW50YWwgcHJhY3RpY2UsIFR1cmtleSAoMTk5MFx1MjAxMzIwMTIpIl0sICJtZW1iZXIiOiBbIkRlbGVnYXRlLCBUdXJraXNoIERlbnRhbCBBc3NvY2lhdGlvbiAoMjAwMlx1MjAxMzIwMTIpIiwgIkJvYXJkIG1lbWJlciwgQW50YWx5YSBDaGFtYmVyIG9mIERlbnRpc3RzICgyMDAyXHUyMDEzMjAxMikiXSwgImxhbmdzIjogIlR1cmtpc2gsIEVuZ2xpc2gifSwgeyJpZCI6IDc4MjEsICJuYW1lIjogIkRyLiBNYWplZCBFbHRhYmFhIFJhaG1hIiwgImRlcHQiOiBbImRlcm1hdG9sb2d5Il0sICJqb2IiOiAiQ29uc3VsdGFudCBEZXJtYXRvbG9naXN0IiwgInllYXJzIjogIjI1IiwgInByb2MiOiAiMSwwMDAiLCAiZXhwZXJ0aXNlIjogWyJNYWxlIGluZmVydGlsaXR5IiwgIlBzb3JpYXNpcyIsICJQZW1waGlndXMgdnVsZ2FyaXMiLCAiQ29tcGxpY2F0ZWQgYWNuZSIsICJBZXN0aGV0aWMgZGVybWF0b2xvZ3kgXHUyMDEzIGJvdHVsaW51bSB0b3hpbiwgZmlsbGVycywgbWVzb3RoZXJhcHksIGNoZW1pY2FsIHBlZWxzIl0sICJxdWFscyI6IFsiUmVzaWRlbmN5IGluIERlcm1hdG9sb2d5IGFuZCBWZW5lcmVvbG9neSwgUm9zdG92IFN0YXRlIE1lZGljYWwgVW5pdmVyc2l0eSwgUnVzc2lhICgxOTk4XHUyMDEzMjAwMSkiLCAiRG9jdG9yIG9mIE1lZGljaW5lIChHZW5lcmFsIE1lZGljaW5lKSwgUm9zdG92IFN0YXRlIE1lZGljYWwgVW5pdmVyc2l0eSAoMTk5OCkiLCAiQW5kcm9sb2d5LCBQb3N0Z3JhZHVhdGUgTWVkaWNhbCBBY2FkZW15LCBTdC4gUGV0ZXJzYnVyZyAoMjAyMSkiLCAiUG9zdGdyYWR1YXRlIHRyYWluaW5nIGluIGNvc21ldG9sb2d5LCBFZ3lwdCBhbmQgVUFFIl0sICJleHAiOiBbIkRlcHV0eSBIZWFkIG9mIERlcm1hdG9sb2d5LCBBbC1TaGlmYSBIb3NwaXRhbCwgR2F6YSAoMjAxMFx1MjAxMzIwMjMpIiwgIkRlcm1hdG92ZW5lcmVvbG9naXN0LCBBbC1TaGlmYSBIb3NwaXRhbCwgR2F6YSAoMjAwNlx1MjAxMzIwMjMpIiwgIkRlcm1hdG9sb2d5IGFuZCBjb3NtZXRvbG9neSBjbGluaWNzIGluIFJ1c3NpYSwgRWd5cHQgYW5kIHRoZSBVQUUiXSwgImxhbmdzIjogIkFyYWJpYywgUnVzc2lhbiwgRW5nbGlzaCJ9LCB7ImlkIjogbnVsbCwgIm5hbWUiOiAiRHIuIE11c2EgQWJ1YmFrYXIgVW1hciIsICJkZXB0IjogWyJkZXJtYXRvbG9neSJdLCAiam9iIjogIkNvbnN1bHRhbnQgRGVybWF0b2xvZ2lzdCIsICJ5ZWFycyI6ICI0IiwgInF1YWxzIjogWyJGZWxsb3dzaGlwIGluIERlcm1hdG9sb2d5IiwgIk1lbWJlcnNoaXAgaW4gSW50ZXJuYWwgTWVkaWNpbmUiLCAiTVNjIEltbXVub2xvZ3ksIEJheWVybyBVbml2ZXJzaXR5IEthbm8gKDIwMTkpIiwgIk1CQlMsIEJheWVybyBVbml2ZXJzaXR5IEthbm8gKDIwMTIpIiwgIlByb2Zlc3Npb25hbCBEaXBsb21hIGluIEVkdWNhdGlvbiwgRmVkZXJhbCBDb2xsZWdlIG9mIEVkdWNhdGlvbiwgR3VtZWwgKDIwMTkpIl0sICJleHAiOiBbIkNvbnN1bHRhbnQgRGVybWF0b2xvZ2lzdCwgTml6YW1peWUgSG9zcGl0YWwsIEFidWphIChzaW5jZSAyMDI2KSIsICJDb25zdWx0YW50IERlcm1hdG9sb2dpc3QsIE11aGFtbWFkdSBBYmR1bGxhaGkgV2FzZSBUZWFjaGluZyBIb3NwaXRhbCwgS2FubyAoMjAyNVx1MjAxMzIwMjYpIiwgIlNlbmlvciBSZWdpc3RyYXIgaW4gRGVybWF0b2xvZ3ksIEFtaW51IEthbm8gVGVhY2hpbmcgSG9zcGl0YWwgKDIwMjFcdTIwMTMyMDI1KSIsICJSZWdpc3RyYXIsIEFtaW51IEthbm8gVGVhY2hpbmcgSG9zcGl0YWwgKDIwMTdcdTIwMTMyMDIxKSIsICJNZWRpY2FsIERpcmVjdG9yLCBZYWRha3VueWEgR2VuZXJhbCBIb3NwaXRhbCwgS2FubyBTdGF0ZSAoMjAxNFx1MjAxMzIwMTcpIl0sICJsYW5ncyI6ICJFbmdsaXNoLCBIYXVzYSJ9LCB7ImlkIjogbnVsbCwgIm5hbWUiOiAiRHIuIEF6dWthIENoaW53ZW9rd3UgRXplaWtlIiwgImRlcHQiOiBbIm9ic3RldHJpY3MtZ3luYWVjb2xvZ3kiXSwgImpvYiI6ICJDb25zdWx0YW50IE9ic3RldHJpY2lhbiAmIEd5bmFlY29sb2dpc3QiLCAieWVhcnMiOiAiMTgiLCAicHJvYyI6ICIzMDAiLCAiZXhwZXJ0aXNlIjogWyJGaWJyb2lkcyIsICJQb2x5Y3lzdGljIG92YXJpYW4gc3luZHJvbWUgKFBDT1MpIiwgIk1lbnN0cnVhbCBkaXNvcmRlcnMiLCAiSW5mZXJ0aWxpdHkiLCAiRW5kb21ldHJpb3NpcyIsICJQcmVnbmFuY3kgY29tcGxpY2F0aW9ucyJdLCAic3RhdGVtZW50IjogIkkgYmVsaWV2ZSBleGNlbGxlbmNlIGlzIGEgY29udGludW91cyBqb3VybmV5IGJ1aWx0IG9uIGRpc2NpcGxpbmUsIGRpbGlnZW5jZSwgaW5ub3ZhdGlvbiwgYW5kIGFuIHVud2F2ZXJpbmcgY29tbWl0bWVudCB0byBtYWtpbmcgYSBtZWFuaW5nZnVsIGRpZmZlcmVuY2UgaW4gdGhlIGxpdmVzIG9mIG15IHBhdGllbnRzIGFuZCBjb21tdW5pdGllcy4iLCAicXVhbHMiOiBbIkZlbGxvdywgV2VzdCBBZnJpY2FuIENvbGxlZ2Ugb2YgU3VyZ2VvbnMgXHUyMDEzIE9ic3RldHJpY3MgYW5kIEd5bmFlY29sb2d5IiwgIlBvc3RncmFkdWF0ZSBkZWdyZWUgaW4gUHVibGljIEhlYWx0aCJdLCAiZXhwIjogWyJDb25zdWx0YW50IE9ic3RldHJpY2lhbiAmIEd5bmFlY29sb2dpc3QsIE5pemFtaXllIEhvc3BpdGFsLCBBYnVqYSIsICJDb25zdWx0YW50IE9ic3RldHJpY2lhbiAmIEd5bmFlY29sb2dpc3QsIE5hdGlvbmFsIEhvc3BpdGFsIEFidWphICgyMDIyXHUyMDEzMjAyNCkiLCAiQ2xpbmljYWwgU3BlY2lhbGlzdCBGZWxsb3csIE5hdGlvbmFsIEhvc3BpdGFsIEFidWphICgyMDE5XHUyMDEzMjAyMikiLCAiQ2hpZWYgUmVzaWRlbnQsIERlcGFydG1lbnQgb2YgT2JzdGV0cmljcyBhbmQgR3luYWVjb2xvZ3ksIE5hdGlvbmFsIEhvc3BpdGFsIEFidWphICgyMDE4KSJdLCAiZXh0cmEiOiAiSGFzIHRyYWluZWQgbW9yZSB0aGFuIDcwIHJlc2lkZW50IGRvY3RvcnMsIGhvdXNlIG9mZmljZXJzIGFuZCBtZWRpY2FsIHN0dWRlbnRzLiJ9LCB7ImlkIjogNzgxMSwgIm5hbWUiOiAiRHIuIE1laG1ldCBTaW5hIFlpbG1heiIsICJkZXB0IjogWyJyYWRpb2xvZ3kiXSwgImpvYiI6ICJTZW5pb3IgQ29uc3VsdGFudCBSYWRpb2xvZ2lzdCIsICJ5ZWFycyI6ICIyNCIsICJxdWFscyI6IFsiUmVzaWRlbmN5IGluIFJhZGlvbG9neSwgRXJjaXllcyBVbml2ZXJzaXR5IEZhY3VsdHkgb2YgTWVkaWNpbmUsIFR1cmtleSAoMTk5N1x1MjAxMzIwMDIpIiwgIkRvY3RvciBvZiBNZWRpY2luZSwgSXN0YW5idWwgVW5pdmVyc2l0eSBGYWN1bHR5IG9mIE1lZGljaW5lICgxOTg4KSJdLCAiZXhwIjogWyJSYWRpb2xvZ2lzdCwgTml6YW1peWUgSG9zcGl0YWwsIEFidWphIChzaW5jZSAyMDEyKSIsICJSYWRpb2xvZ2lzdCwgS2F5c2VyaSBUcmFpbmluZyBhbmQgUmVzZWFyY2ggSG9zcGl0YWwsIFR1cmtleSAoMjAwMlx1MjAxMzIwMTIpIl0sICJsYW5ncyI6ICJUdXJraXNoLCBFbmdsaXNoIn0sIHsiaWQiOiBudWxsLCAibmFtZSI6ICJQcm9mLiBEci4gT3NtYW4gS2FyYWtheWEiLCAiZGVwdCI6IFsiY2FyZGlvbG9neSJdLCAiam9iIjogIlByb2Zlc3NvciBvZiBDYXJkaW9sb2d5IiwgInllYXJzIjogIjMwIiwgInByb2MiOiAiVGVucyBvZiB0aG91c2FuZHMiLCAicXVhbHMiOiBbIlByb2Zlc3NvciBvZiBDYXJkaW9sb2d5ICgyMDEzKSIsICJBc3NvY2lhdGUgUHJvZmVzc29yIG9mIENhcmRpb2xvZ3kgKDIwMDYpIiwgIkNhcmRpb2xvZ3kgc3BlY2lhbGlzdCwgS29zdXlvbHUgSGVhcnQgRWR1Y2F0aW9uIGFuZCBSZXNlYXJjaCBIb3NwaXRhbCwgSXN0YW5idWwgKDIwMDEpIl0sICJleHAiOiBbIkZvdW5kZXIgYW5kIERpcmVjdG9yLCBDYXJkaW9sb2d5IENsaW5pYywgQmFraXJrb3kgRHIuIFNhZGkgS29udWsgRWR1Y2F0aW9uIGFuZCBSZXNlYXJjaCBIb3NwaXRhbCwgSXN0YW5idWwgKDIwMDlcdTIwMTMyMDE2KSIsICJFc3RhYmxpc2hlZCB0aGUgaW52YXNpdmUgY2FyZGlvbG9neSBkZXBhcnRtZW50LCBHb2xkZW4gTGlmZSBBbWVyaWNhbiBIb3NwaXRhbCwgQmFtYWtvLCBNYWxpICgyMDE3XHUyMDEzMjAyNCkiLCAiSW52YXNpdmUgY2FyZGlvbG9naXN0LCBBbWVyaWNhbiBIb3NwaXRhbCwgS29zb3ZvICgyMDE1XHUyMDEzMjAxNikiLCAiUHJvZmVzc29yIGFuZCBsZWN0dXJlciwgWWFsb3ZhIFVuaXZlcnNpdHkiXSwgIm1lbWJlciI6IFsiRm9ybWVyIG1lbWJlciwgU3VwcmVtZSBIZWFsdGggQ291bmNpbCBvZiB0aGUgVHVya2lzaCBNaW5pc3RyeSBvZiBIZWFsdGgiXSwgImxhbmdzIjogIlR1cmtpc2gsIEVuZ2xpc2gsIEFyYWJpYyJ9LCB7ImlkIjogbnVsbCwgIm5hbWUiOiAiRHIuIEF6aWggTm5hZW1la2EgS2Vsc2V5IiwgImRlcHQiOiBbInBlZGlhdHJpY3MiXSwgImpvYiI6ICJDb25zdWx0YW50IFBhZWRpYXRyaWNpYW4iLCAieWVhcnMiOiAiMTUgKDExIGluIHBhZWRpYXRyaWNzKSIsICJzdGF0ZW1lbnQiOiAiQWx3YXlzIGdpdmUgaXQgeW91ciBiZXN0LCBmb3IgZXZlcnkgY2hpbGQgZGVzZXJ2ZXMgdG8gbGl2ZSwgYW5kIHRvIGJlIGhlYWx0aHkgdG9vISIsICJxdWFscyI6IFsiRmVsbG93LCBXZXN0IEFmcmljYW4gQ29sbGVnZSBvZiBQaHlzaWNpYW5zIFx1MjAxMyBQYWVkaWF0cmljcyAoRldBQ1AsIDIwMjIpIiwgIk1CQlMsIEVib255aSBTdGF0ZSBVbml2ZXJzaXR5ICgyMDExKSIsICJDZXJ0aWZpY2F0ZSBpbiBMZWFkZXJzaGlwIGFuZCBNYW5hZ2VtZW50IGluIEhlYWx0aCwgVW5pdmVyc2l0eSBvZiBXYXNoaW5ndG9uIl0sICJleHAiOiBbIkNvbnN1bHRhbnQgUGFlZGlhdHJpY2lhbiBhbmQgbGVhZCBvZiB0aGUgaW1tdW5pc2F0aW9uIGNsaW5pYywgTml6YW1peWUgSG9zcGl0YWwgKHNpbmNlIDIwMjYpIiwgIlVuaXQgSGVhZCBvZiBQYWVkaWF0cmljcywgTWFyZ2FyZXQgTGF3cmVuY2UgVW5pdmVyc2l0eSBUZWFjaGluZyBIb3NwaXRhbCwgQWJ1amEgKDIwMjRcdTIwMTMyMDI2KSIsICJMZWN0dXJlciBpbiBQYWVkaWF0cmljcywgQmVudWUgU3RhdGUgVW5pdmVyc2l0eSwgYW5kIEhvbm9yYXJ5IENvbnN1bHRhbnQsIEJlbnVlIFN0YXRlIFVuaXZlcnNpdHkgVGVhY2hpbmcgSG9zcGl0YWwgKDIwMjNcdTIwMTMyMDI0KSIsICJIZWFkIG9mIFBhZWRpYXRyaWNzLCBCaXNob3AgTXVycmF5IE1lbW9yaWFsIEhvc3BpdGFsLCBNYWt1cmRpICgyMDIxXHUyMDEzMjAyNCkiXX0sIHsiaWQiOiBudWxsLCAibmFtZSI6ICJEci4gQ3lyaWwgT2twYXRhIiwgImRlcHQiOiBbIm5ldXJvc3VyZ2VyeSJdLCAiam9iIjogIlNlbmlvciBDb25zdWx0YW50IE5ldXJvc3VyZ2VvbiIsICJ5ZWFycyI6ICIxOSIsICJwcm9jIjogIjIsMDAwIiwgImV4cGVydGlzZSI6IFsiQnJhaW4gZGlzb3JkZXJzIiwgIlNwaW5lIGRpc29yZGVycyJdLCAic3RhdGVtZW50IjogIkdpdmluZyBteSBhbGwgdG8gbXkgcGF0aWVudHMgaXMgbXkgc3BlY2lhbCBwcml2aWxlZ2UuIFRoZXJlZm9yZSwgY29uc3RhbnRseSBpbXByb3ZpbmcgbXkga25vd2xlZGdlIGFuZCBza2lsbHMgaXMgbXkgbWlzc2lvbiBhbmQgdmlzaW9uISIsICJxdWFscyI6IFsiRmVsbG93LCBOYXRpb25hbCBQb3N0Z3JhZHVhdGUgTWVkaWNhbCBDb2xsZWdlIG9mIE5pZ2VyaWEgXHUyMDEzIE5ldXJvc3VyZ2VyeSAoRk1DUywgMjAyMikiLCAiTWVtYmVyLCBSb3lhbCBDb2xsZWdlIG9mIFN1cmdlb25zIG9mIEVkaW5idXJnaCAoTVJDUywgMjAyMSkiLCAiUGFydCAxLCBFdXJvcGVhbiBCb2FyZCBvZiBOZXVyb2xvZ2ljYWwgU3VyZ2VyeSIsICJSZWdpc3RlcmVkIHdpdGggdGhlIEdlbmVyYWwgTWVkaWNhbCBDb3VuY2lsLCBVSyIsICJNQkJTLCBObmFtZGkgQXppa2l3ZSBVbml2ZXJzaXR5ICgyMDA2KSJdLCAiZXhwIjogWyJDb25zdWx0YW50IE5ldXJvc3VyZ2VvbiwgTml6YW1peWUgSG9zcGl0YWwsIEFidWphIiwgIk5ldXJvc3VyZ2VyeSwgUm95YWwgSGFsbGFtc2hpcmUgSG9zcGl0YWwsIFNoZWZmaWVsZCBUZWFjaGluZyBIb3NwaXRhbHMgTkhTIFRydXN0LCBVSyIsICJOZXVyb3N1cmdlcnksIFF1ZWVuJ3MgTWVkaWNhbCBDZW50cmUsIE5vdHRpbmdoYW0gVW5pdmVyc2l0eSBIb3NwaXRhbHMgTkhTIFRydXN0LCBVSyIsICJDbGluaWNhbCBGZWxsb3cgaW4gTmV1cm9zdXJnZXJ5LCBSb3lhbCBTdXNzZXggQ291bnR5IEhvc3BpdGFsLCBVSyIsICJOZXVyb3N1cmdlcnkgcmVzaWRlbmN5LCBOYXRpb25hbCBIb3NwaXRhbCBBYnVqYSJdfSwgeyJpZCI6IG51bGwsICJuYW1lIjogIkRyLiBKZW5ueSBUZXJlc2EgU2VyYSBHYXJjaWEiLCAiZGVwdCI6IFsicGxhc3RpYy1zdXJnZXJ5Il0sICJqb2IiOiAiQ29uc3VsdGFudCBQbGFzdGljICYgQWVzdGhldGljIFN1cmdlb24iLCAieWVhcnMiOiAiOSIsICJwcm9jIjogIk92ZXIgMjAwIiwgInN0YXRlbWVudCI6ICJDb21iaW5pbmcgdmlzdWFsIGFydGlzdHJ5IHdpdGggZXZpZGVuY2UtYmFzZWQgc3VyZ2ljYWwgcHJlY2lzaW9uLCBvZmZlcmluZyBwZXJzb25hbGl6ZWQgdHJlYXRtZW50cyB0aGF0IHJlc3BlY3QgaW5kaXZpZHVhbGl0eS4iLCAicXVhbHMiOiBbIkRvY3RvciBvZiBNZWRpY2luZSB3aXRoIGhvbm91cnMsIEN1YmEgKDIwMTcpIiwgIlNwZWNpYWxpc3QgaW4gQWVzdGhldGljLCBSZWNvbnN0cnVjdGl2ZSBhbmQgT25jb2xvZ2ljIE1lZGljaW5lLCBTcGFpbiAoMjAyNikiLCAiTWFzdGVyJ3MgRGVncmVlIGluIEFlc3RoZXRpYyBNZWRpY2luZSwgQ0VNUCwgU3BhaW4gKDIwMjRcdTIwMTMyMDI1KSIsICJEaXBsb21hIGluIEZhY2lhbCBSZWNvbnN0cnVjdGl2ZSBTdXJnZXJ5LCBTcGFpbiAoMjAyMykiXSwgImV4cCI6IFsiQ29uc3VsdGFudCBQbGFzdGljIGFuZCBBZXN0aGV0aWMgU3VyZ2VvbiwgTml6YW1peWUgSG9zcGl0YWwgYW5kIE5pemFtaXllIEJlYXV0eSBDbGluaWMiLCAiU3BlY2lhbGlzdCBQaHlzaWNpYW4sIEhvc3BpdGFsIFNhbiBKdWFuIGRlIERpb3MsIEJ1cmdvcywgU3BhaW4gKDIwMjYpIiwgIkFlc3RoZXRpYyBDb25zdWx0YW50LCBBZGFyYSBDbGluaWNzLCBWYWxsYWRvbGlkLCBTcGFpbiAoMjAyNFx1MjAxMzIwMjUpIiwgIkhlYWQgb2YgRGVwYXJ0bWVudCwgRHIuIEp1YW4gQnJ1bm8gWmF5YXMgQWxmb25zbyBIb3NwaXRhbCwgQ3ViYSIsICJVbml2ZXJzaXR5IGxlY3R1cmVyIGluIEN1YmEgYW5kIEdoYW5hIl19LCB7ImlkIjogNzgyNiwgIm5hbWUiOiAiRHIuIEthbWFsIE9rYXNoYSIsICJkZXB0IjogWyJvcGh0aGFsbW9sb2d5LWV5ZS1jbGluaWMiXSwgImpvYiI6ICJTZW5pb3IgQ29uc3VsdGFudCBPcGh0aGFsbW9sb2dpc3QiLCAieWVhcnMiOiAiMjIiLCAicHJvYyI6ICIyMCwwMDAiLCAiZXhwZXJ0aXNlIjogWyJDb21wbGljYXRlZCBjYXRhcmFjdCBzdXJnZXJ5IiwgIktlcmF0b3BsYXN0eSAoY29ybmVhbCB0cmFuc3BsYW50KSJdLCAic3RhdGVtZW50IjogIkRvIHRoZSBtYXhpbXVtIHlvdSBjYW4gaW4gZXZlcnkgcGVyaW9kIG9mIHlvdXIgbGlmZS4iLCAicXVhbHMiOiBbIlBoRCBpbiBPcGh0aGFsbWljIFN1cmdlcnkgKDIwMDQpIiwgIlJlc2lkZW5jeSBpbiBPcGh0aGFsbW9sb2d5LCBTLiBOLiBGeW9kb3JvdiBFeWUgTWljcm9zdXJnZXJ5IEluc3RpdHV0ZSwgUnVzc2lhIiwgIkJhY2hlbG9yIG9mIE1lZGljaW5lIGFuZCBHZW5lcmFsIFN1cmdlcnksIERhZ2VzdGFuIE1lZGljYWwgQWNhZGVteSwgUnVzc2lhIiwgIkFkdmFuY2VkIHJldGluYWwgZGV0YWNobWVudCBzdXJnZXJ5IHdvcmtzaG9wLCBVbml2ZXJzaXR5IG9mIFRcdTAwZmNiaW5nZW4sIEdlcm1hbnkgKDIwMDIpIiwgIkdsYXVjb21hIGNvdXJzZSwgTW9vcmZpZWxkcyBFeWUgSG9zcGl0YWwsIExvbmRvbiAoMjAwOSkiXSwgImV4cCI6IFsiRm91bmRlciwgZGlyZWN0b3IgYW5kIG9waHRoYWxtaWMgc3VyZ2VvbiwgSW50ZXJuYXRpb25hbCBFeWUgQ2VudGVyLCBHYXphIiwgIkRpcmVjdG9yLCBTdCBKb2huIEV5ZSBDZW50ZXIgKDIwMTFcdTIwMTMyMDE1KSIsICJPcGh0aGFsbWljIFN1cmdlb24sIEdhemEgRXllIEhvc3BpdGFsIiwgIkhlYWQgb2YgT3BodGhhbG1vbG9neSwgQWwtTWV6YW4gU3BlY2lhbHR5IEhvc3BpdGFsLCBIZWJyb24iXX0sIHsiaWQiOiBudWxsLCAibmFtZSI6ICJEci4gTW9oYW1lZCBFbCBSYW4iLCAiZGVwdCI6IFsiZ2VuZXJhbC1zdXJnZXJ5Il0sICJqb2IiOiAiU2VuaW9yIENvbnN1bHRhbnQgR2VuZXJhbCAmIExhcGFyb3Njb3BpYyBTdXJnZW9uIiwgInllYXJzIjogIjMzIiwgInByb2MiOiAiVGhvdXNhbmRzIG9mIG9wZXJhdGlvbnMiLCAiZXhwZXJ0aXNlIjogWyJMYXBhcm9zY29waWMgc3VyZ2VyeSBmb3IgbW9yYmlkIG9iZXNpdHkiLCAiTGFwYXJvc2NvcGljIGNvbG9yZWN0YWwgc3VyZ2VyeSIsICJMYXNlciBwcm9jdG9sb2d5IiwgIkNhbmNlciBzdXJnZXJ5Il0sICJhYm91dCI6ICJUZWFtIGxlYWRlciBvZiB0aGUgbXVsdGlkaXNjaXBsaW5hcnkgKE1EVCkgY2FuY2VyIGJvYXJkIGFuZCBhbiBhZHZhbmNlZCBsYXBhcm9zY29waWMgc3VyZ2VvbiBpbiBjYW5jZXIsIGNvbG9yZWN0YWwsIG1vcmJpZCBvYmVzaXR5IHN1cmdlcnkgYW5kIGxhc2VyIHByb2N0b2xvZ3kuIEhlIGxlYWRzIHByYWN0aWNhbCB0cmFpbmluZyBpbiBtaW5pbWFsbHkgaW52YXNpdmUgYW5kIGNhbmNlciBzdXJnZXJ5LCBhbmQgY2hhbXBpb25zIGEgdGVhbS1iYXNlZCwgbXVsdGlkaXNjaXBsaW5hcnkgYXBwcm9hY2ggdG8gcGF0aWVudCBjYXJlLiIsICJxdWFscyI6IFsiRGlwbG9tYSBvZiBHZW5lcmFsIE1lZGljaW5lLCBVbml2ZXJzaXR5IG9mIEJlbGdyYWRlICgxOTkxKSIsICJSZXNpZGVuY3kgaW4gR2VuZXJhbCBTdXJnZXJ5LCBDbGluaWNhbCBDZW50ZXIgb2YgdGhlIFVuaXZlcnNpdHkgb2YgU2FyYWpldm8gKDE5OTVcdTIwMTMyMDAwKSIsICJUcmFpbmluZyBhdCBVbml2ZXJzaXR5IEhvc3BpdGFsIG9mIE5vcnRoIE5vcndheSAoVHJvbXNcdTAwZjgpIGFuZCBLYXNzZWwsIEdlcm1hbnkiXSwgImV4cCI6IFsiSGVhZCBvZiBTdXJnaWNhbCBEZXBhcnRtZW50LCBBbC1TaGlmYSBNZWRpY2FsIENvbXBsZXgsIEdhemEgKDIwMTFcdTIwMTMyMDIzKSIsICJIZWFkIG9mIERheSBTdXJnZXJ5IERlcGFydG1lbnQgKDIwMDhcdTIwMTMyMDExKSIsICJMZWN0dXJlciBpbiBHZW5lcmFsIFN1cmdlcnksIEFsLUF6aGFyIFVuaXZlcnNpdHkgYW5kIElzbGFtaWMgVW5pdmVyc2l0eSBmYWN1bHRpZXMgb2YgbWVkaWNpbmUiLCAiSGVhZCBvZiB0aGUgZ2VuZXJhbCBzdXJnZXJ5IHJlc2lkZW5jeSB0cmFpbmluZyBwcm9ncmFtbWUiXX0sIHsiaWQiOiA3ODM1LCAibmFtZSI6ICJEci4gSmFqYSBVLiBDaHJpc3RpYW4iLCAiZGVwdCI6IFsiYW5hZXN0aGVzaW9sb2d5Il0sICJqb2IiOiAiU2VuaW9yIENvbnN1bHRhbnQgQW5hZXN0aGVzaW9sb2dpc3QiLCAieWVhcnMiOiAiMjAiLCAic3RhdGVtZW50IjogIkkgYW0gYSBwYXNzaW9uYXRlIGFuZCB3ZWxsLXNraWxsZWQgYW5hZXN0aGVzaW9sb2dpc3Qgd2l0aCBhbiBvdXRzdGFuZGluZyB0cmFjayByZWNvcmQuIiwgInF1YWxzIjogWyJGZWxsb3csIFdlc3QgQWZyaWNhbiBDb2xsZWdlIG9mIFN1cmdlb25zIFx1MjAxMyBGYWN1bHR5IG9mIEFuYWVzdGhlc2lhIChGV0FDUykiLCAiTUJCUywgVW5pdmVyc2l0eSBvZiBCZW5pbiJdLCAiZXhwIjogWyJDb25zdWx0YW50IEFuYWVzdGhlc2lvbG9naXN0LCBOaXphbWl5ZSBIb3NwaXRhbCwgQWJ1amEiLCAiQ29uc3VsdGFudCBBbmFlc3RoZXNpb2xvZ2lzdCwgQ2VkYXJjcmVzdCBIb3NwaXRhbCwgQWJ1amEiLCAiU2VuaW9yIFJlZ2lzdHJhciBpbiBBbmFlc3RoZXNpYSwgVW5pdmVyc2l0eSBvZiBCZW5pbiBUZWFjaGluZyBIb3NwaXRhbCBhbmQgRmVkZXJhbCBNZWRpY2FsIENlbnRyZSBVbXVhaGlhIl0sICJleHRyYSI6ICIxNyB5ZWFycyBvZiBleHBlcmllbmNlIGluIGFuYWVzdGhlc2lhLCB3aXRoIGEgZm9jdXMgb24gcGF0aWVudCBzYWZldHkgYW5kIHF1YWxpdHkgaW1wcm92ZW1lbnQuIn0sIHsiaWQiOiA3NzkzLCAibmFtZSI6ICJEci4gSHVzc2VpbiBIYXJ1bmEiLCAiZGVwdCI6IFsiaW50ZXJuYWwtbWVkaWNpbmUiLCAibmVwaHJvbG9neSJdLCAiam9iIjogIlNlbmlvciBDb25zdWx0YW50IE5lcGhyb2xvZ2lzdCIsICJ5ZWFycyI6ICIyNCIsICJzdGF0ZW1lbnQiOiAiRG8geW91ciBiZXN0LiIsICJxdWFscyI6IFsiRmVsbG93LCBXZXN0IEFmcmljYW4gQ29sbGVnZSBvZiBQaHlzaWNpYW5zIChJbnRlcm5hbCBNZWRpY2luZSAvIE5lcGhyb2xvZ3kpIiwgIk1lbWJlciwgV2VzdCBBZnJpY2FuIENvbGxlZ2Ugb2YgUGh5c2ljaWFucyAoMjAwNikiLCAiQXNzb2NpYXRlIEZlbGxvdywgTmF0aW9uYWwgUG9zdGdyYWR1YXRlIE1lZGljYWwgQ29sbGVnZSBvZiBOaWdlcmlhIiwgIk1CQlMsIFVuaXZlcnNpdHkgb2YgSWxvcmluICgxOTk1KSIsICJMZWFkZXJzaGlwIGFuZCBNYW5hZ2VtZW50IGluIEhlYWx0aCAoMjAxOCkiXSwgImV4cCI6IFsiQ2hpZWYgQ29uc3VsdGFudCBQaHlzaWNpYW4gLyBOZXBocm9sb2dpc3QgYW5kIGhlYWQgb2YgdGhlIERpYWx5c2lzIFVuaXQsIE5pemFtaXllIEhvc3BpdGFsIChzaW5jZSAyMDIyKSIsICJIZWFkIG9mIEludGVybmFsIE1lZGljaW5lLCBOYXRpb25hbCBIb3NwaXRhbCBBYnVqYSAoMjAxN1x1MjAxMzIwMTkpIiwgIkNvbnN1bHRhbnQgUGh5c2ljaWFuIC8gTmVwaHJvbG9naXN0LCBOYXRpb25hbCBIb3NwaXRhbCBBYnVqYSIsICJFeGFtaW5lciwgV2VzdCBBZnJpY2FuIENvbGxlZ2Ugb2YgUGh5c2ljaWFucyAoc2luY2UgMjAxOSkiXSwgImV4dHJhIjogIkhhcyB0cmFpbmVkIG1hbnkgc2VuaW9yIHJlZ2lzdHJhcnMgZm9yIHRoZSBXQUNQIG5lcGhyb2xvZ3kgZmVsbG93c2hpcCBhbmQgY29vcmRpbmF0ZWQgYSBjZXJ0aWZpZWQgbmVwaHJvbG9neSBudXJzaW5nIGNvdXJzZSBhdCBOYXRpb25hbCBIb3NwaXRhbCBBYnVqYS4ifSwgeyJpZCI6IG51bGwsICJuYW1lIjogIkRyLiBBbGJlcnRvIEFudG9uaW8gUm9uZG9uIEJhcnphZ2EiLCAiZGVwdCI6IFsicGxhc3RpYy1zdXJnZXJ5IiwgImdlbmVyYWwtc3VyZ2VyeSJdLCAiam9iIjogIkNvbnN1bHRhbnQgR2VuZXJhbCBTdXJnZW9uIiwgInllYXJzIjogIjciLCAiZXhwZXJ0aXNlIjogWyJUcmF1bWEgc3VyZ2VyeSIsICJEaWdlc3RpdmUgYW5kIGhlcm5pYSBzdXJnZXJ5IiwgIlByb2N0b2xvZ2ljIHN1cmdlcnkiLCAiT25jb2xvZ2ljIHN1cmdlcnkiLCAiVmFzY3VsYXIgc3VyZ2VyeSIsICJPcmdhbiByZXRyaWV2YWwgYW5kIGtpZG5leSB0cmFuc3BsYW50IHN1cmdlcnkgKDIwMTlcdTIwMTMyMDIyLCBTYW50aWFnbyBkZSBDdWJhKSJdLCAic3RhdGVtZW50IjogIlRoZSBsZWFybmluZyBwcm9jZXNzIG5ldmVyIGVuZHMuIEtub3dsZWRnZSBpcyB0aGUgbW9zdCB2YWx1YWJsZSB0cmVhc3VyZS4iLCAicXVhbHMiOiBbIkRvY3RvciBvZiBNZWRpY2luZSAoTUQpLCBVbml2ZXJzaXR5IG9mIE1lZGljYWwgU2NpZW5jZXMgb2YgU2FudGlhZ28gZGUgQ3ViYSAoMjAxNSkiLCAiU3BlY2lhbGlzdCBpbiBHZW5lcmFsIFN1cmdlcnksIEdlbmVyYWwgVW5pdmVyc2l0eSBIb3NwaXRhbCBEci4gSnVhbiBCcnVubyBaYXlhcywgU2FudGlhZ28gZGUgQ3ViYSAoMjAxOSkiLCAiSW5zdHJ1Y3RvciBQcm9mZXNzb3IgY2VydGlmaWNhdGlvbiwgR2VuZXJhbCBVbml2ZXJzaXR5IEhvc3BpdGFsIERyLiBKdWFuIEJydW5vIFpheWFzICgyMDIyKSJdLCAiZXhwIjogWyJHZW5lcmFsIFN1cmdlb24sIFBsYXN0aWMgU3VyZ2VyeSBEZXBhcnRtZW50LCBOaXphbWl5ZSBIb3NwaXRhbCwgQWJ1amEgKHNpbmNlIDIwMjYpIiwgIkNoaWVmIG9mIEdlbmVyYWwgU3VyZ2VyeSwgTWFyZ2FyZXQgTGF3cmVuY2UgVW5pdmVyc2l0eSBUZWFjaGluZyBIb3NwaXRhbCwgQWJ1amEgKDIwMjRcdTIwMTMyMDI2KSIsICJHZW5lcmFsIFN1cmdlb24sIEhvc3BpdGFsIEdlcmFsIGRvIEx1YXUgYW5kIEhvc3BpdGFsIEdlcmFsIGRvIEx1ZW5hLCBNb3hpY28sIEFuZ29sYSAoMjAyMlx1MjAxMzIwMjQpIiwgIkdlbmVyYWwgU3VyZ2VvbiwgR2VuZXJhbCBTdXJnZXJ5IGFuZCBSZW5hbCBUcmFuc3BsYW50YXRpb24gZGVwYXJ0bWVudHMsIEdlbmVyYWwgVW5pdmVyc2l0eSBIb3NwaXRhbCBEci4gSnVhbiBCcnVubyBaYXlhcywgU2FudGlhZ28gZGUgQ3ViYSAoMjAxOVx1MjAxMzIwMjIpIiwgIkl0aW5lcmFudCBTdXJnZW9uLCBDZW50ZXIgZm9yIERpYWdub3NpcyBhbmQgUmVzZWFyY2gsIFp1bGlhLCBWZW5lenVlbGEgKDIwMTgpIl0sICJsYW5ncyI6ICJTcGFuaXNoLCBFbmdsaXNoLCBQb3J0dWd1ZXNlIn0sIHsiaWQiOiBudWxsLCAibmFtZSI6ICJEci4gQmFsbGEgWmFyYSBNdXNhIiwgImRlcHQiOiBbInJhZGlvbG9neSJdLCAiam9iIjogIkNvbnN1bHRhbnQgUmFkaW9sb2dpc3QiLCAieWVhcnMiOiAiNCIsICJleHBlcnRpc2UiOiBbIkRpYWdub3N0aWMgbWVkaWNhbCBzb25vZ3JhcGh5ICh1bHRyYXNvdW5kKSIsICJYLXJheSwgdWx0cmFzb3VuZCBhbmQgRG9wcGxlciBzdHVkaWVzIiwgIkNULCBNUkkgYW5kIG1hbW1vZ3JhcGh5IHJlcG9ydGluZyJdLCAic3RhdGVtZW50IjogIkFzIGEgY2VydGlmaWVkIGRpYWdub3N0aWMgcmFkaW9sb2dpc3QsIEkgY29tYmluZSBhZHZhbmNlZCBpbWFnaW5nIGV4cGVydGlzZSB3aXRoIGEgY29tcGFzc2lvbmF0ZSBhcHByb2FjaCB0byBwYXRpZW50IGNhcmUuIEV2ZXJ5IHJhZGlvbG9naWNhbCBpbnZlc3RpZ2F0aW9uIGlzIG1vcmUgdGhhbiBhbiBpbWFnZSBcdTIwMTMgaXRcdTIwMTlzIGFuIG9wcG9ydHVuaXR5IHRvIHByb3ZpZGUgY2xhcml0eSwgY29tZm9ydCwgYW5kIGNvbmZpZGVuY2UgdG8gdGhvc2Ugd2Ugc2VydmUuIE15IGdvYWwgaXMgdG8gZW5zdXJlIGV2ZXJ5IHBhdGllbnQgZmVlbHMgaW5mb3JtZWQsIHJlc3BlY3RlZCwgYW5kIHN1cHBvcnRlZCB0aHJvdWdob3V0IHRoZWlyIGRpYWdub3N0aWMgam91cm5leS4iLCAicXVhbHMiOiBbIkZlbGxvdywgTmF0aW9uYWwgUG9zdGdyYWR1YXRlIE1lZGljYWwgQ29sbGVnZSBvZiBOaWdlcmlhIFx1MjAxMyBSYWRpb2xvZ3kgKEZNQ1IsIDIwMjMpIiwgIkZlbGxvdywgV2VzdCBBZnJpY2FuIENvbGxlZ2Ugb2YgU3VyZ2VvbnMgKEZXQUNTLCAyMDIyKSIsICJNQkJTLCBVbml2ZXJzaXR5IG9mIE1haWR1Z3VyaSAoMjAxMikiLCAiQ291cnNlcyBpbiBjYXJkaW92YXNjdWxhciBpbWFnaW5nLCBjbGluaWNhbCBNUkksIG5ldXJvaW1hZ2luZywgaGVhZCBhbmQgbmVjayBpbWFnaW5nIGFuZCByYWRpYXRpb24gcGh5c2ljcyJdLCAiZXhwIjogWyJDb25zdWx0YW50IFJhZGlvbG9naXN0LCBOaXphbWl5ZSBFeGNsdXNpdmUgQ2xpbmljcywgQXNva29ybyAoc2luY2UgMjAyNikiLCAiQ29uc3VsdGFudCBSYWRpb2xvZ2lzdCwgTmlzYSBQcmVtaWVyIEhvc3BpdGFsLCBBYnVqYSAoMjAyNVx1MjAxMzIwMjYpIiwgIkNoaWVmIE1lZGljYWwgRGlyZWN0b3IsIEt3YWppY2FyZSBNZWRpY2FsIENvbnN1bHRzLCBKYWxpbmdvICgyMDIzXHUyMDEzMjAyNSkiLCAiSGVhZCBvZiBSYWRpb2xvZ3kgVW5pdCwgVHJ1IENhcmUgTWVkaWNhbCBDb25zdWx0cywgSm9zICgyMDE4XHUyMDEzMjAyMykiLCAiUmFkaW9sb2d5IHJlc2lkZW5jeSwgSm9zIFVuaXZlcnNpdHkgVGVhY2hpbmcgSG9zcGl0YWwgKDIwMTdcdTIwMTMyMDIzKSJdfSwgeyJpZCI6IDc4MTUsICJuYW1lIjogIlByb2YuIERyLiBNLiBTaWRkaWsgVWxnZW4iLCAiZGVwdCI6IFsiY2FyZGlvbG9neSJdLCAiam9iIjogIlByb2Zlc3NvciBvZiBDYXJkaW9sb2d5ICYgSW50ZXJ2ZW50aW9uYWwgQ2FyZGlvbG9neSIsICJ5ZWFycyI6ICIzMCIsICJxdWFscyI6IFsiRG9jdG9yIG9mIE1lZGljaW5lLCBEaWNsZSBVbml2ZXJzaXR5IFNjaG9vbCBvZiBNZWRpY2luZSwgVHVya2V5ICgxOTkxKSIsICJDYXJkaW9sb2d5IHJlc2lkZW5jeSwgU2l5YW1pIEVyc2VrIEhlYXJ0IENlbnRlciwgSXN0YW5idWwgKDE5OTFcdTIwMTMxOTk2KSJdLCAiZXhwIjogWyJQcm9mZXNzb3Igb2YgQ2FyZGlvbG9neSwgTWV2bGFuYSBVbml2ZXJzaXR5IFNjaG9vbCBvZiBNZWRpY2luZSAoMjAxM1x1MjAxMzIwMTYpIiwgIlByb2Zlc3NvciBvZiBDYXJkaW9sb2d5LCBTZWxjdWsgVW5pdmVyc2l0eSBTY2hvb2wgb2YgTWVkaWNpbmUgKDIwMDRcdTIwMTMyMDEzKSIsICJBc3NvY2lhdGUgUHJvZmVzc29yIG9mIENhcmRpb2xvZ3ksIERpY2xlIFVuaXZlcnNpdHkgKDIwMDJcdTIwMTMyMDA0KSJdLCAibWVtYmVyIjogWyJCb2FyZCBtZW1iZXIsIFR1cmtpc2ggU29jaWV0eSBvZiBDYXJkaW9sb2d5Il0sICJleHRyYSI6ICJBdXRob3Igb2YgbnVtZXJvdXMgcGVlci1yZXZpZXdlZCBwdWJsaWNhdGlvbnMgaW4gY2FyZGlvbG9neS4ifSwgeyJpZCI6IG51bGwsICJuYW1lIjogIkRyLiBMYXdhbiBNdXNhIFRhaGlyIiwgImRlcHQiOiBbInBlZGlhdHJpY3MiXSwgImpvYiI6ICJTZW5pb3IgQ29uc3VsdGFudCBQYWVkaWF0cmljaWFuIiwgInllYXJzIjogIjMwIiwgImV4cGVydGlzZSI6IFsiUHlvZGVybWEgZ2FuZ3Jlbm9zdW0iLCAiQmFydHRlciBzeW5kcm9tZSIsICJDeXN0aWMgZmlicm9zaXMiXSwgInN0YXRlbWVudCI6ICJDb250cmlidXRlIHlvdXIgcXVvdGEgdG8gbWVhbmluZ2Z1bCBodW1hbiBkZXZlbG9wbWVudC4iLCAicXVhbHMiOiBbIkZlbGxvdywgV2VzdCBBZnJpY2FuIENvbGxlZ2Ugb2YgUGh5c2ljaWFucyBcdTIwMTMgUGFlZGlhdHJpY3MgKDIwMTcpIiwgIk1CQlMsIFVuaXZlcnNpdHkgb2YgSWxvcmluICgxOTk1KSJdLCAiZXhwIjogWyJDb25zdWx0YW50IFBhZWRpYXRyaWNpYW4sIE5pemFtaXllIEhvc3BpdGFsLCBBYnVqYSAoc2luY2UgMjAxOCkiLCAiU2VuaW9yIExlY3R1cmVyLCBOaWxlIFVuaXZlcnNpdHkgb2YgTmlnZXJpYSAoc2luY2UgMjAyMCkiLCAiUGFlZGlhdHJpY3MsIE5hdGlvbmFsIEhvc3BpdGFsIEFidWphICgyMDAwXHUyMDEzMjAxNykiXSwgImV4dHJhIjogIkF1dGhvciBvZiBzZXZlcmFsIHB1Ymxpc2hlZCBjYXNlIHJlcG9ydHMgYW5kIHN0dWRpZXMsIGluY2x1ZGluZyByZXNlYXJjaCBvbiB2aXRhbWluIEQgZGVmaWNpZW5jeSBpbiBjaGlsZHJlbiBhdCBOaXphbWl5ZSBIb3NwaXRhbC4ifSwgeyJpZCI6IDc4MjksICJuYW1lIjogIkRyLiBNb2hhbW1lZCBLLiBJLiBNdXJhZCIsICJkZXB0IjogWyJlbnQiXSwgImpvYiI6ICJTZW5pb3IgQ29uc3VsdGFudCBFTlQgU3VyZ2VvbiIsICJ5ZWFycyI6ICIxNSIsICJwcm9jIjogIk1vcmUgdGhhbiA1LDAwMCIsICJleHBlcnRpc2UiOiBbIkNvbXBsaWNhdGVkIGFuZCBhZHZhbmNlZCBFTlQgY29uZGl0aW9ucyIsICJDb2NobGVhciBpbXBsYW50cyJdLCAic3RhdGVtZW50IjogIkVOVCBtYW5hZ2VtZW50IGlzIHRvIHJlc3RvcmUgZnVuY3Rpb24gYW5kIGJyaW5nIGJhY2sgdGhlIG5vcm1hbCBzZW5zZXMuIiwgInF1YWxzIjogWyJKb3JkYW5pYW4gQm9hcmQgaW4gT3Rvcmhpbm9sYXJ5bmdvbG9neSBcdTIwMTMgSGVhZCBhbmQgTmVjayBTdXJnZXJ5IiwgIlBhbGVzdGluaWFuIEJvYXJkIGluIE90b3JoaW5vbGFyeW5nb2xvZ3kiLCAiRU5UIHJlc2lkZW5jeSBhbmQgQ2hpZWYgUmVzaWRlbnQsIEtpbmcgQWJkdWxsYWggVW5pdmVyc2l0eSBIb3NwaXRhbCwgSm9yZGFuIFVuaXZlcnNpdHkgb2YgU2NpZW5jZSBhbmQgVGVjaG5vbG9neSAoMjAxMlx1MjAxMzIwMTYpIiwgIkJhY2hlbG9yIG9mIE1lZGljaW5lLCBNaXNyIFVuaXZlcnNpdHkgZm9yIFNjaWVuY2UgYW5kIFRlY2hub2xvZ3ksIEVneXB0Il0sICJleHAiOiBbIlNlbmlvciBDb25zdWx0YW50IEVOVCBTdXJnZW9uLCBOaXphbWl5ZSBIb3NwaXRhbCIsICJIZWFkIG9mIEVOVCBEZXBhcnRtZW50LCBBbC1TaGlmYSBIb3NwaXRhbCwgTWluaXN0cnkgb2YgSGVhbHRoLCBHYXphIiwgIkRpcmVjdG9yIG9mIEVOVCByZXNpZGVuY3kgYW5kIG9mIHRoZSBjb2NobGVhciBpbXBsYW50IHByb2dyYW1tZSIsICJIZWFkIG9mIHRoZSBQYWxlc3RpbmlhbiBDb2NobGVhciBJbXBsYW50IENvbW1pdHRlZSAoc2luY2UgMjAxNykiXSwgIm1lbWJlciI6IFsiSm9yZGFuaWFuIFNvY2lldHkgb2YgT3Rvcmhpbm9sYXJ5bmdvbG9neSBcdTIwMTMgSGVhZCBhbmQgTmVjayBTdXJnZXJ5IiwgIkFtZXJpY2FuIEFjYWRlbXkgb2YgT3RvbGFyeW5nb2xvZ3kgXHUyMDEzIEhlYWQgYW5kIE5lY2sgU3VyZ2VyeSJdfSwgeyJpZCI6IDc4MTYsICJuYW1lIjogIkRyLiBNdWhhbW1lZCBBYnUgTmFkYSIsICJkZXB0IjogWyJjYXJkaW9sb2d5Il0sICJqb2IiOiAiU2VuaW9yIENvbnN1bHRhbnQgSW50ZXJ2ZW50aW9uYWwgQ2FyZGlvbG9naXN0IiwgInllYXJzIjogIjI2IiwgInByb2MiOiAiTW9yZSB0aGFuIDEwLDAwMCIsICJleHBlcnRpc2UiOiBbIkludGVydmVudGlvbmFsIGNhcmRpb2xvZ3kiXSwgInN0YXRlbWVudCI6ICJRdWFsaXR5IGhlYWx0aCwgcXVhbGl0eSBsaWZlLiIsICJxdWFscyI6IFsiUGFsZXN0aW5pYW4gQm9hcmQgb2YgQ2FyZGlvbG9neSAoMjAxNikiLCAiRWd5cHRpYW4gQm9hcmQgb2YgQ2FyZGlvbG9neSAoMjAxNSkiLCAiTVNjIENhcmRpb2xvZ3ksIEFpbiBTaGFtcyBVbml2ZXJzaXR5LCBFZ3lwdCAoMjAxMSkiLCAiTWFzdGVyIG9mIFB1YmxpYyBIZWFsdGgsIEFsLVF1ZHMgVW5pdmVyc2l0eSAoMjAxOSkiLCAiQmFjaGVsb3Igb2YgTWVkaWNpbmUsIEthemFraCBTdGF0ZSBNZWRpY2FsIFVuaXZlcnNpdHkgKDE5OTkpIl0sICJleHAiOiBbIk1lZGljYWwgRGlyZWN0b3IgYW5kIEhlYWQgb2YgQ2FyZGlvbG9neSwgSW5kb25lc2lhbiBIb3NwaXRhbCwgTm9ydGggR2F6YSAoMjAxN1x1MjAxMzIwMjMpIiwgIkNhcmRpb2xvZ3kgRGVwYXJ0bWVudCwgQWwtU2hpZmEgSG9zcGl0YWwsIEdhemEgKDIwMDNcdTIwMTMyMDE3KSIsICJDYXJkaW9sb2d5IHRyYWluaW5nIHByb2dyYW1tZSwgS3VtYW1vdG8gTWVkaWNhbCBDZW50ZXIsIEphcGFuICgyMDA3KSIsICJJbnRlcnZlbnRpb25hbCBjYXJkaW9sb2d5IGZlbGxvd3MnIGNvdXJzZXMgKEVBWkkgYW5kIEVOVEVSVkVOKSwgRWd5cHQiXSwgImxhbmdzIjogIkFyYWJpYywgRW5nbGlzaCJ9LCB7ImlkIjogNzgyMCwgIm5hbWUiOiAiRHIuIE1lbGlnYSBMYXdyZW5jZSBPY2hlamUiLCAiZGVwdCI6IFsiZ2FzdHJvZW50ZXJvbG9neSJdLCAiam9iIjogIlNlbmlvciBDb25zdWx0YW50IEdhc3Ryb2VudGVyb2xvZ2lzdCAmIEhlcGF0b2xvZ2lzdCIsICJ5ZWFycyI6ICIxNyIsICJwcm9jIjogIk92ZXIgNSwwMDAgZW5kb3Njb3BpZXMiLCAiZXhwZXJ0aXNlIjogWyJBY2lkIHBlcHRpYyBkaXNvcmRlcnMiXSwgInN0YXRlbWVudCI6ICJQcmFjdGljZSBtYWtlcyBwZXJmZWN0LiBBZnRlciBhIGxvbmcgdGltZSBvZiBwcmFjdGljaW5nLCB0aGUgd29yayB3aWxsIGJlY29tZSBuYXR1cmFsLCBza2lsbGZ1bCwgc3dpZnQsIGFuZCBzdGVhZHkuIiwgInF1YWxzIjogWyJGZWxsb3csIFdlc3QgQWZyaWNhbiBDb2xsZWdlIG9mIFBoeXNpY2lhbnMgXHUyMDEzIEludGVybmFsIE1lZGljaW5lICgyMDIzKSIsICJNQkJTLCBVbml2ZXJzaXR5IG9mIE1haWR1Z3VyaSAoMjAxMCkiLCAiQWR2YW5jZWQgZW5kb3Njb3B5IGFuZCBwYW5jcmVhdG8tYmlsaWFyeSBjYW5jZXJzIHRyYWluaW5nIChTT0dISU4sIDIwMjEpIiwgIkFkdmFuY2VkIExpZmUgU3VwcG9ydCAoQUxTKSJdLCAiZXhwIjogWyJDb25zdWx0YW50IEdhc3Ryb2VudGVyb2xvZ2lzdCAmIEhlcGF0b2xvZ2lzdCwgVW5pdmVyc2l0eSBvZiBBYnVqYSBUZWFjaGluZyBIb3NwaXRhbCAoc2luY2UgMjAyMykiLCAiU2VuaW9yIFJlZ2lzdHJhciwgR2FzdHJvZW50ZXJvbG9neSBVbml0LCBVbml2ZXJzaXR5IG9mIEFidWphIFRlYWNoaW5nIEhvc3BpdGFsICgyMDE4XHUyMDEzMjAyMykiXX0sIHsiaWQiOiA3ODE3LCAibmFtZSI6ICJBc3NvYy4gUHJvZi4gRHIuIE5haW0gQWxhYSIsICJkZXB0IjogWyJjYXJkaW9sb2d5Il0sICJqb2IiOiAiQXNzb2NpYXRlIFByb2Zlc3NvciwgQ29uc3VsdGFudCAmIEludGVydmVudGlvbmFsIENhcmRpb2xvZ2lzdCIsICJ5ZWFycyI6ICIyNCIsICJwcm9jIjogIjEwLDAwMCIsICJleHBlcnRpc2UiOiBbIlRocm9tYm9zZWQgbWl0cmFsIHZhbHZlIHByb3N0aGVzaXMgdHJlYXRlZCB3aXRoIGxvdy1kb3NlIHNsb3ctaW5mdXNpb24gdGhyb21ib2x5c2lzIl0sICJzdGF0ZW1lbnQiOiAiRXZlbnQgcGx1cyByZXNwb25zZSBlcXVhbHMgb3V0Y29tZS4iLCAicXVhbHMiOiBbIlBhbGVzdGluaWFuIEJvYXJkIG9mIENhcmRpb2xvZ3kgKDIwMTQpIiwgIk1hc3RlcidzIGRlZ3JlZSBpbiBDYXJkaW9sb2d5LCBQZW9wbGVzJyBGcmllbmRzaGlwIFVuaXZlcnNpdHksIE1vc2NvdyAoMjAwMCkiLCAiTUJCUyB3aXRoIGV4Y2VsbGVuY2UsIEt1YmFuIFN0YXRlIE1lZGljYWwgQWNhZGVteSwgUnVzc2lhICgxOTk4KSIsICJBZHZhbmNlZCBhbmQgY29tcGxleCBQQ0kgdHJhaW5pbmcsIFZpdmFudGVzIEhvc3BpdGFsLCBCZXJsaW4gKDIwMTIpIiwgIlBlcmlwaGVyYWwgaW50ZXJ2ZW50aW9uIHRyYWluaW5nLCBMZWlwemlnICgyMDEyKSIsICJMVkFEIHRyYWluaW5nLCBNb25hY28gKDIwMTQpIl0sICJleHAiOiBbIkNvbnN1bHRhbnQgQ2FyZGlvbG9naXN0LCBBbC1TaGlmYSBIb3NwaXRhbCwgR2F6YSAoMjAwMlx1MjAxMzIwMjMpLCBpbmNsdWRpbmcgdGhlIGNhdGggbGFiIiwgIkFzc2lzdGFudCBQcm9mZXNzb3IsIEFsLUF6aGFyIFVuaXZlcnNpdHkgRmFjdWx0eSBvZiBNZWRpY2luZSwgR2F6YSAoMjAxMlx1MjAxMzIwMjMpIiwgIkhlYWQgb2YgQ2FyZGlvbG9neSwgSW5kb25lc2lhbiBIb3NwaXRhbCBhbmQgRXVyb3BlYW4gR2F6YSBIb3NwaXRhbCIsICJNZW1iZXIgb2YgdGhlIGNhcmRpb2xvZ3kgYm9hcmQgdHJhaW5pbmcgcHJvZ3JhbW1lIGluIEdhemEgKHNpbmNlIDIwMTgpIl19LCB7ImlkIjogbnVsbCwgIm5hbWUiOiAiRHIuIEdlcmFsZCBOZHVrYSIsICJkZXB0IjogWyJvcnRob3BhZWRpY3MtdHJhdW1hdG9sb2d5Il0sICJqb2IiOiAiQ29uc3VsdGFudCBPcnRob3BhZWRpYyAmIFRyYXVtYSBTdXJnZW9uIiwgInllYXJzIjogIjEyIiwgInByb2MiOiAiQWJvdXQgNyBvcGVyYXRpb25zIGEgd2VlayIsICJleHBlcnRpc2UiOiBbIlRyYXVtYSBhbmQgZnJhY3R1cmVzIiwgIlNwb3J0cyBpbmp1cmllcyIsICJKb2ludCByZXBsYWNlbWVudCAoaGlwIGFuZCBrbmVlIGFydGhyb3BsYXN0eSkiLCAiU3BvcnRzIG1lZGljaW5lIiwgIk11c2N1bG9za2VsZXRhbCBpbmZlY3Rpb25zIl0sICJzdGF0ZW1lbnQiOiAiSW4gYW55IHdvcmsgeW91IGZpbmQgeW91cnNlbGYgZG9pbmcsIGRvIGl0IHdpdGggYWxsIHlvdXIgaGVhcnQgYW5kIGFsbCB5b3VyIG1pbmQuIiwgInF1YWxzIjogWyJGZWxsb3csIFdlc3QgQWZyaWNhbiBDb2xsZWdlIG9mIFN1cmdlb25zIFx1MjAxMyBPcnRob3BhZWRpY3MgKEZXQUNTLCAyMDI0KSIsICJNZW1iZXIsIFdlc3QgQWZyaWNhbiBDb2xsZWdlIG9mIFN1cmdlb25zIChNV0FDUywgMjAyMCkiLCAiQWR2YW5jZWQgVHJhdW1hIExpZmUgU3VwcG9ydCAoQVRMUykiLCAiTUJCUywgVW5pdmVyc2l0eSBvZiBKb3MgKDIwMTIpIl0sICJleHAiOiBbIkNvbnN1bHRhbnQgT3J0aG9wYWVkaWMgYW5kIFRyYXVtYSBTdXJnZW9uLCBOYXRpb25hbCBPcnRob3BhZWRpYyBIb3NwaXRhbCwgSm9zICgyMDI1XHUyMDEzMjAyNikiLCAiT3J0aG9wYWVkaWNzIGFuZCBUcmF1bWEgcmVzaWRlbmN5LCBKb3MgVW5pdmVyc2l0eSBUZWFjaGluZyBIb3NwaXRhbCAoMjAxN1x1MjAxMzIwMjQpIl0sICJtZW1iZXIiOiBbIk5pZ2VyaWFuIE9ydGhvcGFlZGljIEFzc29jaWF0aW9uIl19LCB7ImlkIjogbnVsbCwgIm5hbWUiOiAiRHIuIE1vaGFtZWQgWmlkYW4iLCAiZGVwdCI6IFsiY2FyZGlvdmFzY3VsYXItc3VyZ2VyeSJdLCAiam9iIjogIkNvbnN1bHRhbnQgQ2FyZGlvdGhvcmFjaWMgU3VyZ2VvbiIsICJ5ZWFycyI6ICIxMiIsICJwcm9jIjogIjIsMDAwIiwgImV4cGVydGlzZSI6IFsiTWluaW1hbGx5IGludmFzaXZlIGNhcmRpYWMgc3VyZ2VyeSIsICJCZWF0aW5nLWhlYXJ0IGNvcm9uYXJ5IGJ5cGFzcyAobm8gaGVhcnQtbHVuZyBtYWNoaW5lKSIsICJDaGVzdCB0cmF1bWEgYW5kIHRob3JhY2ljIHN1cmdlcnkiXSwgInN0YXRlbWVudCI6ICJNeSBtaXNzaW9uIGlzIHNpbXBsZTogdG8gaGVscCB5b3UgaGVhbCBhbmQgZ2V0IGJhY2sgdG8gbGlmZSBcdTIwMTMgZmFzdGVyLiBXaXRoIG1pbmltYWxseSBpbnZhc2l2ZSBjYXJkaWFjIHN1cmdlcnksIG1vc3QgcGF0aWVudHMgY2FuIHJldHVybiB0byB0aGVpciBub3JtYWwgcm91dGluZSB3aXRoaW4gYWJvdXQgdHdvIHdlZWtzLCBhbmQgZm9yIGNvcm9uYXJ5IGJ5cGFzcyB3ZSB1c2UgdGhlIGJlYXRpbmctaGVhcnQgdGVjaG5pcXVlLCBzbyBubyBoZWFydC1sdW5nIG1hY2hpbmUgaXMgbmVlZGVkLiBPbiB0aGUgdGhvcmFjaWMgc2lkZSwgd2UgYXJlIGF2YWlsYWJsZSAyNC83IGZvciB0cmF1bWEgYW5kIGFsbCB0eXBlcyBvZiBjaGVzdCBzdXJnZXJ5IFx1MjAxMyByaWdodCBoZXJlLCBjbG9zZSB0byBob21lLCBzbyB5b3UgZG9uJ3QgaGF2ZSB0byB0cmF2ZWwgYWJyb2FkIGZvciB3b3JsZC1jbGFzcyBjYXJlLiIsICJxdWFscyI6IFsiTVNjIGluIENhcmRpb3Rob3JhY2ljIFN1cmdlcnkgKEhvbnMuKSwgQWluIFNoYW1zIFVuaXZlcnNpdHksIENhaXJvICgyMDE5KSIsICJNRCBpbiBDYXJkaW90aG9yYWNpYyBTdXJnZXJ5IChQYXJ0IDEpLCBBcm1lZCBGb3JjZXMgRmFjdWx0eSBvZiBNZWRpY2luZSwgQ2Fpcm8iLCAiTUJCQ2ggKEhvbnMuKSwgTWluaWEgVW5pdmVyc2l0eSwgRWd5cHQgKDIwMTMpIl0sICJleHAiOiBbIkNvbnN1bHRhbnQgb2YgQ2FyZGlhYyBTdXJnZXJ5IGFuZCBjb29yZGluYXRvciBvZiB0aGUgY2FyZGlvdGhvcmFjaWMgZGVwYXJ0bWVudCwgRHJlYW0gSG9zcGl0YWwsIENhaXJvIiwgIkhlYWQgb2YgQ2FyZGlhYyBTdXJnZXJ5LCBBbCBGYXlvdW0gSW50ZXJuYXRpb25hbCBIb3NwaXRhbCwgRWd5cHQiLCAiQ2FyZGlvdGhvcmFjaWMgc3VyZ2VvbiwgQ29sbGVnZSBIb3NwaXRhbCBMb25kb24sIEFidWphIl19LCB7ImlkIjogbnVsbCwgIm5hbWUiOiAiQXNzb2MuIFByb2YuIERyLiBUZXdmaXEgVGltdXIiLCAiZGVwdCI6IFsicGVkaWF0cmljcyIsICJjYXJkaW9sb2d5Il0sICJqb2IiOiAiQXNzb2NpYXRlIFByb2Zlc3NvciBvZiBQYWVkaWF0cmljIENhcmRpb2xvZ3kiLCAieWVhcnMiOiAiMjAiLCAicHJvYyI6ICIxNTAiLCAiZXhwZXJ0aXNlIjogWyJFbGVjdHJvcGh5c2lvbG9neSBzdHVkaWVzIChFUFMpIGFuZCBhYmxhdGlvbiBmb3IgYXJyaHl0aG1pYXMiXX0sIHsiaWQiOiBudWxsLCAibmFtZSI6ICJQcm9mLiBEci4gTWVobWV0IEF0ZXMiLCAiZGVwdCI6IFsiY2FyZGlvdmFzY3VsYXItc3VyZ2VyeSJdLCAiam9iIjogIlByb2Zlc3NvciBvZiBDYXJkaW92YXNjdWxhciBTdXJnZXJ5IiwgInllYXJzIjogIjM2IiwgInByb2MiOiAiOCwwMDBcdTIwMTMxMCwwMDAgb3BlcmF0aW9ucyIsICJleHBlcnRpc2UiOiBbIkNhcmRpb3Zhc2N1bGFyIHN1cmdlcnkiLCAiQW9ydGljIHN1cmdlcnkiXSwgInN0YXRlbWVudCI6ICJJIGJlbGlldmUgdGhhdCBtZWRpY2luZSBpcyBub3Qgb25seSBhYm91dCB0cmVhdGluZyBkaXNlYXNlLCBidXQgYWxzbyBhYm91dCB1bmRlcnN0YW5kaW5nIHRoZSBodW1hbiBiZWluZyBhcyBhIHdob2xlLiBUaHJvdWdob3V0IG15IGNhcmVlciBhcyBhIGNhcmRpb3Zhc2N1bGFyIHN1cmdlb24sIGFjYWRlbWljaWFuLCBhbmQgZWR1Y2F0b3IsIEkgaGF2ZSB0cmllZCB0byBjb21iaW5lIHNjaWVudGlmaWMga25vd2xlZGdlLCBwcm9mZXNzaW9uYWwgcmVzcG9uc2liaWxpdHksIGNvbXBhc3Npb24sIGFuZCBsaWZlbG9uZyBsZWFybmluZy4gTXkgcGVyc29uYWwgcGhpbG9zb3BoeSBpcyB0byBzZXJ2ZSBwZW9wbGUgd2l0aCBpbnRlZ3JpdHksIHRvIHJlbWFpbiBvcGVuIHRvIG5ldyBrbm93bGVkZ2UsIGFuZCB0byBsZWF2ZSBhIG1lYW5pbmdmdWwgY29udHJpYnV0aW9uIHRvIGJvdGggbWVkaWNpbmUgYW5kIHNvY2lldHkuIiwgInF1YWxzIjogWyJTcGVjaWFsaXN0IGluIENhcmRpb3Zhc2N1bGFyIFN1cmdlcnksIFNpeWFtaSBFcnNlayBUaG9yYWNpYyBhbmQgQ2FyZGlvdmFzY3VsYXIgU3VyZ2VyeSBDZW50ZXIsIElzdGFuYnVsICgxOTk3KSIsICJEb2N0b3Igb2YgTWVkaWNpbmUsIElzdGFuYnVsIFVuaXZlcnNpdHkgU2Nob29sIG9mIE1lZGljaW5lICgxOTkwKSIsICJMaWNlbnNlZCB0byBwcmFjdGlzZSBpbiBHcmVlY2UsIFBhbmhlbGxlbmljIE1lZGljYWwgQXNzb2NpYXRpb24gKDIwMjIpIl0sICJleHAiOiBbIkNhcmRpYWMgc3VyZ2VvbiwgTWl0ZXJhIEhvc3BpdGFsLCBBdGhlbnMsIEdyZWVjZSAoc2luY2UgMjAyMykiLCAiVmlzaXRpbmcgUHJvZmVzc29yLCBEZXBhcnRtZW50IG9mIENhcmRpb3Zhc2N1bGFyIFN1cmdlcnksIFVuaXZlcnNpdHkgb2YgSGVpZGVsYmVyZywgR2VybWFueSAoMjAyMCkiLCAiUmVjdG9yLCBTaWZhIFVuaXZlcnNpdHksIEl6bWlyLCBUdXJrZXkgKDIwMTRcdTIwMTMyMDE2KSwgYW5kIENsaW5pY2FsIENoaWVmIG9mIGl0cyBBb3J0aWMgYW5kIENhcmRpb3Zhc2N1bGFyIFN1cmdlcnkgQ2xpbmljIiwgIkhlYWQgb2YgQ2FyZGlvdmFzY3VsYXIgU3VyZ2VyeSwgU2lmYSBIb3NwaXRhbCBHcm91cCwgSXptaXIgKDIwMDlcdTIwMTMyMDEwKSIsICJDbGluaWNhbCBDaGllZiwgU2l5YW1pIEVyc2VrIFRob3JhY2ljIGFuZCBDYXJkaW92YXNjdWxhciBTdXJnZXJ5IENlbnRlciwgSXN0YW5idWwgKDIwMDhcdTIwMTMyMDA5KTsgaGVhcnQgc3VyZ2VvbiB0aGVyZSBmcm9tIDE5OTciLCAiVmlzaXRpbmcgc3VyZ2VvbiBwcm9ncmFtbWVzIGluIGFvcnRpYyBhbmQgZW5kb3Zhc2N1bGFyIHN1cmdlcnksIFRleGFzIEhlYXJ0IEluc3RpdHV0ZSBhbmQgTWVtb3JpYWwgSGVybWFubiBIb3NwaXRhbCwgSG91c3RvbiwgYW5kIEJyaWdoYW0gYW5kIFdvbWVuJ3MgSG9zcGl0YWwsIEJvc3RvbiAoMjAwNSkiXSwgImxhbmdzIjogIlR1cmtpc2gsIEdyZWVrLCBFbmdsaXNoLCBBcmFiaWMiLCAiZXh0cmEiOiAiSGUgaGFzIHBlcmZvcm1lZCBtb3JlIHRoYW4gNjUwIGFvcnRpYyBvcGVyYXRpb25zIGZvciBhb3J0aWMgZGlzc2VjdGlvbiBhbmQgYW5ldXJ5c20sIGFuZCBoYXMgcHVibGlzaGVkIG1vcmUgdGhhbiAxMzAgbWVkaWNhbCBhcnRpY2xlcy4ifSwgeyJpZCI6IG51bGwsICJuYW1lIjogIkRyLiBGYWV6IFplZGFuIiwgImRlcHQiOiBbInVyb2xvZ3kiXSwgImpvYiI6ICJDb25zdWx0YW50IFVyb2xvZ2lzdCIsICJ5ZWFycyI6ICIyNSIsICJwcm9jIjogIjMzLDYwMCIsICJleHBlcnRpc2UiOiBbIkJlbmlnbiBwcm9zdGF0aWMgaHlwZXJwbGFzaWEgKEJQSCkiLCAiTGFwYXJvc2NvcGljIGFuZCBlbmRvc2NvcGljIHVyb2xvZ3kiLCAiS2lkbmV5IHRyYW5zcGxhbnRhdGlvbiJdLCAic3RhdGVtZW50IjogIkV2ZXJ5IG1hbiBvdmVyIDQ1IHNob3VsZCBjaGVjayBoaXMgUFNBIChwcm9zdGF0ZS1zcGVjaWZpYyBhbnRpZ2VuKSByZWd1bGFybHkuIiwgInF1YWxzIjogWyJQaEQgaW4gTWVkaWNpbmUgKFVyb2xvZ3kpLCBTYWludCBQZXRlcnNidXJnIFN0YXRlIE1lZGljYWwgVW5pdmVyc2l0eSAoMjAwNSkiLCAiRGlwbG9tYSBpbiBHZW5lcmFsIE1lZGljaW5lICgxOTk4KSIsICJDZXJ0aWZpZWQgaW4gbGFwYXJvc2NvcGljIGFuZCBlbmRvc2NvcGljIHVyb2xvZ3kiLCAiQ291cnNlcyBpbiBwYWVkaWF0cmljIHVyb2xvZ3kiXSwgImV4cCI6IFsiSGVhZCBvZiBVcm9sb2d5IERlcGFydG1lbnQsIEFsLVNoaWZhIEhvc3BpdGFsLCBHYXphICgyMDEzXHUyMDEzcHJlc2VudCksIHdpdGggMTYrIHllYXJzIG9mIGV4cGVyaWVuY2UiLCAiSGVhZCBvZiBLaWRuZXkgVHJhbnNwbGFudGF0aW9uIFVuaXQsIEFsLVNoaWZhIEhvc3BpdGFsICgyMDIyXHUyMDEzcHJlc2VudCkiLCAiSGVhZCBvZiBVcm9sb2d5LCBBbC1BcXNhIFNodWhhZGEgSG9zcGl0YWwsIERlaXIgQWwtQmFsYWggKDIwMDdcdTIwMTMyMDEzKSIsICJMZWN0dXJlciwgSXNsYW1pYyBVbml2ZXJzaXR5IFNjaG9vbCBvZiBNZWRpY2luZSwgR2F6YSJdLCAibWVtYmVyIjogWyJDby1mb3VuZGVyIGFuZCBwcmVzaWRlbnQsIFBhbGVzdGluaWFuIEJvYXJkIFNjaWVudGlmaWMgQ29tbWl0dGVlIG9mIFVyb2xvZ3kiXX0sIHsiaWQiOiA3ODI1LCAibmFtZSI6ICJEci4gTW9oYW1tYWQgQWwtV2FsaWQiLCAiZGVwdCI6IFsib3BodGhhbG1vbG9neS1leWUtY2xpbmljIl0sICJqb2IiOiAiQ29uc3VsdGFudCBPcGh0aGFsbW9sb2dpc3QiLCAieWVhcnMiOiAiMjAiLCAicHJvYyI6ICJNb3JlIHRoYW4gMTAsMDAwIiwgImV4cGVydGlzZSI6IFsiRGlhZ25vc2lzIGFuZCBtYW5hZ2VtZW50IG9mIGNvbXBsZXggYW5kIHJhcmUgZXllIGNvbmRpdGlvbnMiLCAiR2xhdWNvbWEgc3VyZ2VyeSIsICJDYXRhcmFjdCBzdXJnZXJ5Il0sICJzdGF0ZW1lbnQiOiAiQ29tbWl0dGVkIHRvIGV4Y2VsbGVuY2UgaW4gZXllIGNhcmUsIHByZWNpc2lvbiBpbiBkaWFnbm9zaXMsIGlubm92YXRpb24gaW4gdHJlYXRtZW50LCBhbmQgdGhlIHByZXNlcnZhdGlvbiBvZiBzaWdodC4iLCAicXVhbHMiOiBbIkRvY3RvciBvZiBNZWRpY2luZSIsICJQaEQgaW4gT3BodGhhbG1vbG9neSwgU3QuIFBldGVyc2J1cmcgTWVkaWNhbCBBY2FkZW15IG9mIFBvc3RncmFkdWF0ZSBTdHVkaWVzIiwgIkNsaW5pY2FsIHJlc2lkZW5jeSBpbiBPcGh0aGFsbW9sb2d5LCBTdC4gUGV0ZXJzYnVyZyIsICJHbGF1Y29tYSBGZWxsb3dzaGlwLCBBcmF2aW5kIEV5ZSBIb3NwaXRhbCwgSW5kaWEiXSwgImV4cCI6IFsiQW50ZXJpb3Igc2VnbWVudCBhbmQgZ2xhdWNvbWEgY29uc3VsdGFudCwgU3QuIEpvaG4gRXllIEhvc3BpdGFsLCBHYXphIiwgIk9waHRoYWxtaWMgc3VyZ2VvbiBcdTIwMTMgY2F0YXJhY3QgYW5kIGdsYXVjb21hLCBJbnRlcm5hdGlvbmFsIEV5ZSBIb3NwaXRhbCJdfSwgeyJpZCI6IG51bGwsICJuYW1lIjogIlByb2YuIERyLiBIYWNlciBIYWx0YXMiLCAiZGVwdCI6IFsibGFib3JhdG9yeSJdLCAiam9iIjogIlByb2Zlc3NvciBvZiBQYXRob2xvZ3kiLCAieWVhcnMiOiAiMjIiLCAiZXhwZXJ0aXNlIjogWyJDb21wbGV4IHN1cmdpY2FsIHBhdGhvbG9neSIsICJSYXJlIGFuZCB1bnVzdWFsIHR1bW91cnMiLCAiR3luYWVjb2xvZ2ljYWwgYW5kIGJyZWFzdCBwYXRob2xvZ3kiLCAiR2FzdHJvaW50ZXN0aW5hbCBhbmQgaGVwYXRvYmlsaWFyeSBwYXRob2xvZ3kiLCAiSGFlbWF0b3BhdGhvbG9neSIsICJJbW11bm9oaXN0b2NoZW1pc3RyeS1iYXNlZCB0dW1vdXIgZGlhZ25vc2lzIiwgIk1ldGFzdGF0aWMgdHVtb3VyIGV2YWx1YXRpb24iLCAiRGlmZmljdWx0IGhpc3RvcGF0aG9sb2dpY2FsIGRpYWdub3NlcyJdLCAic3RhdGVtZW50IjogIk15IHByb2Zlc3Npb25hbCBqb3VybmV5IGluIHBhdGhvbG9neSBoYXMgYmVlbiBndWlkZWQgYnkgYSBwYXNzaW9uIGZvciBkaWFnbm9zdGljIG1lZGljaW5lLCBhY2FkZW1pYyBleGNlbGxlbmNlLCBhbmQgbGlmZWxvbmcgbGVhcm5pbmcuIEkgYmVsaWV2ZSB0aGF0IHBhdGhvbG9neSBpcyBub3QgbWVyZWx5IGFib3V0IGlkZW50aWZ5aW5nIGRpc2Vhc2UgYnV0IGFib3V0IHByb3ZpZGluZyBtZWFuaW5nZnVsIGFuc3dlcnMgdGhhdCBndWlkZSBjbGluaWNhbCBkZWNpc2lvbnMgYW5kIGltcHJvdmUgcGF0aWVudCBjYXJlLiBJIHZhbHVlIHNjaWVudGlmaWMgaW50ZWdyaXR5LCB0ZWFtd29yaywgbWVudG9yc2hpcCwgYW5kIHRoZSBjb250aW51b3VzIGRldmVsb3BtZW50IG9mIHBhdGhvbG9neSBzZXJ2aWNlcy4iLCAicXVhbHMiOiBbIlJlc2lkZW5jeSBpbiBQYXRob2xvZ3ksIElub251IFVuaXZlcnNpdHkgRmFjdWx0eSBvZiBNZWRpY2luZSwgVHVya2V5ICgxOTk5XHUyMDEzMjAwNCkiLCAiRG9jdG9yIG9mIE1lZGljaW5lLCBTZWxjdWsgVW5pdmVyc2l0eSBGYWN1bHR5IG9mIE1lZGljaW5lLCBLb255YSAoMTk5OSkiXSwgImV4cCI6IFsiQ29uc3VsdGFudCBQYXRob2xvZ2lzdCwgTml6YW1peWUgSG9zcGl0YWwgUGF0aG9sb2d5IExhYm9yYXRvcnkgKHNpbmNlIDIwMjQpIiwgIlByb2Zlc3NvciBhbmQgRGVhbiBvZiBCYXNpYyBDbGluaWNhbCBTY2llbmNlcywgTmlsZSBVbml2ZXJzaXR5IG9mIE5pZ2VyaWEgQ29sbGVnZSBvZiBIZWFsdGggU2NpZW5jZXMgKDIwMTdcdTIwMTMyMDIyKSIsICJQcm9mZXNzb3IsIFRpc2hrIEludGVybmF0aW9uYWwgVW5pdmVyc2l0eSwgRXJiaWwiLCAiRmFjdWx0eSBvZiBNZWRpY2luZSwgRmF0aWggVW5pdmVyc2l0eSwgSXN0YW5idWwgYW5kIFR1cmd1dCBPemFsIFVuaXZlcnNpdHksIEFua2FyYSAoMjAwN1x1MjAxMzIwMTYpIl19LCB7ImlkIjogNzgyMywgIm5hbWUiOiAiRHIuIFJhd2FuZCBNLiBSLiBBampvdXIiLCAiZGVwdCI6IFsiZGVudGlzdHJ5Il0sICJqb2IiOiAiQ29uc3VsdGFudCBEZW50aXN0IiwgInllYXJzIjogIjEyIiwgImV4cGVydGlzZSI6IFsiRnVsbC1tb3V0aCByZWhhYmlsaXRhdGlvbiIsICJSZXRyaWV2YWwgb2YgYnJva2VuIGVuZG9kb250aWMgZmlsZXMiLCAiRGlnaXRhbCBpbXBsYW50IHBsYW5uaW5nIiwgIlJlc3RvcmF0aXZlIGRlbnRpc3RyeSBhbmQgZW5kb2RvbnRpY3MiLCAiRGlnaXRhbCBkZW50aXN0cnkiXSwgInN0YXRlbWVudCI6ICJNeSBwaGlsb3NvcGh5IGlzIHRvIGxpc3RlbiBtb3JlLCBvYnNlcnZlIGtlZW5seSwgc3BlYWsgd2lzZWx5LCBhbmQgbGVhcm4gY29udGludW91c2x5LiIsICJxdWFscyI6IFsiQmFjaGVsb3Igb2YgRGVudGFsIFN1cmdlcnkgKEJEUyksIE1TQSBVbml2ZXJzaXR5LCBFZ3lwdCAoMjAxMSkiLCAiTVNjIGluIERpZ2l0YWwgSGVhbHRoICgyMDI0KSIsICJEaXBsb21hIGluIERpZ2l0YWwgSW1wbGFudG9sb2d5ICgyMDI1XHUyMDEzMjAyNikiLCAiTVNjIGluIE9ydGhvZG9udGljcyAoaW4gcHJvZ3Jlc3MpIl0sICJleHAiOiBbIkRlbnRpc3Qgd2l0aCBtb3JlIHRoYW4gYSBkZWNhZGUgb2YgY2xpbmljYWwgZXhwZXJpZW5jZSIsICJEZW50YWwgY2xpbmljIG93bmVyIGFuZCBwcmFjdGl0aW9uZXIgKDIwMTNcdTIwMTMyMDIxKSJdfSwgeyJpZCI6IG51bGwsICJuYW1lIjogIkRyLiBXaXNzYW0gU2hhaGVlbiIsICJkZXB0IjogWyJvYnN0ZXRyaWNzLWd5bmFlY29sb2d5Il0sICJqb2IiOiAiQ29uc3VsdGFudCBPYnN0ZXRyaWNpYW4gJiBHeW5hZWNvbG9naXN0IiwgInllYXJzIjogIjI1IiwgInF1YWxzIjogWyJNYXN0ZXIncyBpbiBPYnN0ZXRyaWNzIGFuZCBHeW5hZWNvbG9neSwgUnVzc2lhbiBOYXRpb25hbCBSZXNlYXJjaCBNZWRpY2FsIFVuaXZlcnNpdHkgKDIwMTYpIiwgIk1hc3RlciBvZiBQdWJsaWMgSGVhbHRoLCBBbC1RdWRzIFVuaXZlcnNpdHkgKDIwMTIpIiwgIkJhY2hlbG9yIG9mIEdlbmVyYWwgTWVkaWNpbmUsIEFsZ2VyaWEgKDIwMDApIl0sICJleHAiOiBbIk9ic3RldHJpY3MgYW5kIEd5bmFlY29sb2d5LCBBbC1TaGlmYSBIb3NwaXRhbCwgR2F6YSAoc2luY2UgMjAwMCkiLCAiT2JzdGV0cmljcyBhbmQgR3luYWVjb2xvZ3ksIEVsIFNhaGFiYSBIb3NwaXRhbCwgR2F6YSAoc2luY2UgMjAwOCkiXX0sIHsiaWQiOiBudWxsLCAibmFtZSI6ICJEci4gRXplIEtlbmVjaHVrd3UgQ2Vsc3VzIiwgImRlcHQiOiBbIm5ldXJvbG9neSJdLCAiam9iIjogIkNvbnN1bHRhbnQgTmV1cm9sb2dpc3QiLCAieWVhcnMiOiAiMTgiLCAicXVhbHMiOiBbIkZlbGxvdywgV2VzdCBBZnJpY2FuIENvbGxlZ2Ugb2YgUGh5c2ljaWFucyAoTmV1cm9sb2d5KSIsICJNZW1iZXIsIFdlc3QgQWZyaWNhbiBDb2xsZWdlIG9mIFBoeXNpY2lhbnMgKEludGVybmFsIE1lZGljaW5lKSIsICJNQkJTLCBVbml2ZXJzaXR5IG9mIEJlbmluICgyMDA4KSIsICJCYXNpYyBhbmQgQWR2YW5jZWQgQ2FyZGlhYyBMaWZlIFN1cHBvcnQgKEJMUywgQUNMUykiXSwgImV4cCI6IFsiQ29uc3VsdGFudCBQaHlzaWNpYW4gYW5kIE5ldXJvbG9naXN0LCBGb3Jlc2lnaHQgSG9zcGl0YWxzLCBTb2tvdG8iLCAiU2VuaW9yIFJlZ2lzdHJhciBpbiBOZXVyb2xvZ3ksIFVzbWFudSBEYW5mb2RpeW8gVW5pdmVyc2l0eSBUZWFjaGluZyBIb3NwaXRhbCwgU29rb3RvICgyMDE3XHUyMDEzMjAyNSkiLCAiTGVjdHVyZXIgaW4gQ2xpbmljYWwgTmV1cm9sb2d5LCBVc21hbnUgRGFuZm9kaXlvIFVuaXZlcnNpdHkiXX0sIHsiaWQiOiA3ODEyLCAibmFtZSI6ICJEci4gS2FpbmF0IEZheXlheiIsICJkZXB0IjogWyJwaHlzaW90aGVyYXB5Il0sICJqb2IiOiAiQ29uc3VsdGFudCBQaHlzaW90aGVyYXBpc3QiLCAieWVhcnMiOiAiMi41IiwgInByb2MiOiAiNCw1MDBcdTIwMTM1LDUwMCBzZXNzaW9ucyIsICJleHBlcnRpc2UiOiBbIk11c2N1bG9za2VsZXRhbCBhbmQgb3J0aG9wYWVkaWMgY29uZGl0aW9ucyIsICJMb3cgYmFjayBwYWluIiwgIkNlcnZpY2FsIGFuZCBsdW1iYXIgZGlzYyBkaXNvcmRlcnMiLCAiU2NpYXRpY2EiLCAiUG9zdC1vcGVyYXRpdmUgcmVoYWJpbGl0YXRpb24iLCAiT3N0ZW9hcnRocml0aXMiLCAiS25lZSBhbmQgc2hvdWxkZXIgaW5qdXJpZXMiLCAiU3Ryb2tlIGFuZCBvdGhlciBuZXVyb2xvZ2ljYWwgY29uZGl0aW9ucyIsICJSZWhhYmlsaXRhdGlvbiBhZnRlciBqb2ludCByZXBsYWNlbWVudCJdLCAic3RhdGVtZW50IjogIk15IHBoaWxvc29waHkgaXMgdG8gcHJvdmlkZSBwYXRpZW50LWNlbnRlcmVkLCBldmlkZW5jZS1iYXNlZCBwaHlzaW90aGVyYXB5IGZvY3VzZWQgb24gaW1wcm92aW5nIG1vYmlsaXR5LCByZWR1Y2luZyBwYWluLCBhbmQgcmVzdG9yaW5nIGZ1bmN0aW9uYWwgaW5kZXBlbmRlbmNlLiBJIGJlbGlldmUgaW4gaW5kaXZpZHVhbGl6ZWQgdHJlYXRtZW50IHBsYW5zLCBjb21wYXNzaW9uYXRlIGNhcmUsIHBhdGllbnQgZWR1Y2F0aW9uLCBhbmQgZW1wb3dlcmluZyBwYXRpZW50cyB0byBhY3RpdmVseSBwYXJ0aWNpcGF0ZSBpbiB0aGVpciByZWNvdmVyeS4iLCAicXVhbHMiOiBbIkRvY3RvciBvZiBQaHlzaW90aGVyYXB5IChEUFQpLCBTaGVpa2ggWmF5ZWQgTWVkaWNhbCBDb2xsZWdlLCBSYWhpbSBZYXIgS2hhbiwgUGFraXN0YW4iXSwgImV4cCI6IFsiUGh5c2lvdGhlcmFwaXN0LCBOaXphbWl5ZSBIb3NwaXRhbCwgQWJ1amEiLCAiUGh5c2lvdGhlcmFwaXN0LCBCYWtodGF3YXIgQW1pbiBNZW1vcmlhbCBIb3NwaXRhbCwgTXVsdGFuICgyMDIzXHUyMDEzMjAyNCkiXX0sIHsiaWQiOiBudWxsLCAibmFtZSI6ICJCZWxsbyBHaWRhZG8iLCAiZGVwdCI6IFsicGh5c2lvdGhlcmFweSJdLCAiam9iIjogIkNvbnN1bHRhbnQgUGh5c2lvdGhlcmFwaXN0IiwgInllYXJzIjogIjIuNSIsICJleHBlcnRpc2UiOiBbIk5ldXJvbG9naWNhbCBwaHlzaW90aGVyYXB5IFx1MjAxMyBzdHJva2UsIHNwaW5hbCBjb3JkIGluanVyeSwgbmV1cm9wYXRoeSwgR0JTLCBmb290IGRyb3AiLCAiTXVzY3Vsb3NrZWxldGFsIGFuZCBvcnRob3BhZWRpYyBwaHlzaW90aGVyYXB5IFx1MjAxMyBmcmFjdHVyZXMsIGxpZ2FtZW50IGFuZCBtZW5pc2NhbCBpbmp1cmllcywgYmFjayBhbmQgbmVjayBwYWluLCBvc3Rlb2FydGhyaXRpcywgZnJvemVuIHNob3VsZGVyIiwgIlBhZWRpYXRyaWMgcGh5c2lvdGhlcmFweSBcdTIwMTMgZGV2ZWxvcG1lbnRhbCBkZWxheSwgY2VyZWJyYWwgcGFsc3ksIG11c2N1bGFyIGR5c3Ryb3BoeSwgY2x1YmZvb3QiLCAiQ2FyZGlvcHVsbW9uYXJ5IHBoeXNpb3RoZXJhcHkgXHUyMDEzIENPUEQsIHBuZXVtb25pYSwgSUNVLWFjcXVpcmVkIHdlYWtuZXNzIiwgIlBlbHZpYyBhbmQgd29tZW5cdTIwMTlzIGhlYWx0aCBwaHlzaW90aGVyYXB5Il0sICJzdGF0ZW1lbnQiOiAiSSBhbSBjb21taXR0ZWQgdG8gZXZpZGVuY2UtZHJpdmVuIG11bHRpZGlzY2lwbGluYXJ5IGhlYWx0aGNhcmUgcHJhY3RpY2Ugd2l0aCBhIHBhdGllbnQtY2VudGVyZWQgYXBwcm9hY2ggXHUyMDEzIGZyaWVuZGx5IGFuZCBwcm9mZXNzaW9uYWwgd2l0aCBwYXRpZW50cyBhbmQgY2FyZWdpdmVycywgZGVkaWNhdGVkIHRvIHNlcnZpbmcgaHVtYW5pdHksIG1ha2luZyBhIHBvc2l0aXZlIGltcGFjdCBvbiBzb2NpZXR5LCBhbmQgY29udGludW91c2x5IGV4cGFuZGluZyBteSBwcm9mZXNzaW9uYWwga25vd2xlZGdlLiIsICJxdWFscyI6IFsiQmFjaGVsb3Igb2YgTWVkaWNhbCBSZWhhYmlsaXRhdGlvbiAoUGh5c2lvdGhlcmFweSksIFVuaXZlcnNpdHkgb2YgTWFpZHVndXJpIiwgIlJlZ2lzdGVyZWQgd2l0aCB0aGUgTWVkaWNhbCBSZWhhYmlsaXRhdGlvbiBUaGVyYXBpc3RzIFJlZ2lzdHJhdGlvbiBCb2FyZCBvZiBOaWdlcmlhIChNUlRCTikiXSwgImV4cCI6IFsiUGh5c2lvdGhlcmFwaXN0LCBOaXphbWl5ZSBIb3NwaXRhbCwgQWJ1amEiLCAiUGh5c2lvdGhlcmFwaXN0LCBNdWhhbW1hZHUgQnVoYXJpIFBvbGljZSBIb3NwaXRhbCwgQWJ1amEiLCAiSW50ZXJuc2hpcCwgQWJ1YmFrYXIgVGFmYXdhIEJhbGV3YSBVbml2ZXJzaXR5IFRlYWNoaW5nIEhvc3BpdGFsLCBCYXVjaGkiXSwgImxhbmdzIjogIkVuZ2xpc2gsIEhhdXNhLCBGdWxmdWxkZSJ9LCB7ImlkIjogbnVsbCwgIm5hbWUiOiAiRHIuIFJvbmFsIE9ydGl6IFJpb3MiLCAiZGVwdCI6IFsicGh5c2lvdGhlcmFweSJdLCAiam9iIjogIlNwZWNpYWxpc3QgaW4gUGh5c2ljYWwgTWVkaWNpbmUgJiBSZWhhYmlsaXRhdGlvbiIsICJ5ZWFycyI6ICIxMSIsICJleHBlcnRpc2UiOiBbIkNvbXBsZXggbmV1cm9sb2dpY2FsIGFuZCBtdXNjdWxvc2tlbGV0YWwgY29uZGl0aW9ucyIsICJTdHJva2UgcmVoYWJpbGl0YXRpb24iLCAiU3BpbmFsIGNvcmQgaW5qdXJpZXMiLCAiQ2hyb25pYyBwYWluIHN5bmRyb21lcyIsICJEZWdlbmVyYXRpdmUgc3BpbmFsIGRpc29yZGVycyIsICJQb3N0LXRyYXVtYXRpYyBhbmQgcG9zdC1vcGVyYXRpdmUgcmVoYWJpbGl0YXRpb24iLCAiQ2FyZGlvdmFzY3VsYXIgYW5kIHJlc3BpcmF0b3J5IHJlaGFiaWxpdGF0aW9uIiwgIlJlaGFiaWxpdGF0aW9uIGFmdGVyIHBsYXN0aWMgYW5kIHJlY29uc3RydWN0aXZlIHN1cmdlcnkiLCAiVGhlcmFwZXV0aWMgaHlkcm90aGVyYXB5Il0sICJzdGF0ZW1lbnQiOiAiQ2xpbmljYWwgZXhjZWxsZW5jZSwgZXZpZGVuY2UtYmFzZWQgcHJhY3RpY2UsIGNvbXBhc3Npb25hdGUgcGF0aWVudCBjYXJlLCBhbmQgYSBzdHJvbmcgY29tbWl0bWVudCB0byByZXN0b3JpbmcgZnVuY3Rpb24sIHByb21vdGluZyBpbmRlcGVuZGVuY2UgYW5kIGltcHJvdmluZyBxdWFsaXR5IG9mIGxpZmUuIiwgInF1YWxzIjogWyJEb2N0b3Igb2YgTWVkaWNpbmUgKE1EKSwgQ3ViYSAoMjAwNSkiLCAiU3BlY2lhbGlzdCBpbiBQaHlzaWNhbCBNZWRpY2luZSBhbmQgUmVoYWJpbGl0YXRpb24sIFVuaXZlcnNpdHkgb2YgTWVkaWNhbCBTY2llbmNlcyBvZiBIYXZhbmEgKDIwMTUpIiwgIlNwZWNpYWxpc3QgaW4gQ29tcHJlaGVuc2l2ZSBHZW5lcmFsIE1lZGljaW5lLCBGYWN1bHR5IG9mIE1lZGljYWwgU2NpZW5jZXMgb2YgTWF0YW56YXMgKDIwMTApIiwgIk1hc3RlcidzIGluIENsaW5pY2FsIE51dHJpdGlvbiBhbmQgUHVibGljIEhlYWx0aCwgVW5pdmVyc2l0eSBvZiBNZWRpY2FsIFNjaWVuY2VzIG9mIEhhdmFuYSAoMjAxOSkiLCAiUG9zdGdyYWR1YXRlIERpcGxvbWEgaW4gTWVkaWNhbCBIeWRyb2xvZ3kgKDIwMTcpIl0sICJleHAiOiBbIkhlYWQgb2YgdGhlIFBoeXNpb3RoZXJhcHkgVW5pdCwgTWFyZ2FyZXQgTGF3cmVuY2UgVW5pdmVyc2l0eSBUZWFjaGluZyBIb3NwaXRhbCwgQWJ1amEiLCAiU3BlY2lhbGlzdCBpbiBQaHlzaWNhbCBNZWRpY2luZSBhbmQgUmVoYWJpbGl0YXRpb24sIE5hdGlvbmFsIFJlaGFiaWxpdGF0aW9uIEhvc3BpdGFsIFx1MjAxY0p1bGlvIERcdTAwZWRhelx1MjAxZCwgSGF2YW5hIl0sICJsb29rdXAiOiBbIlJvbmFsIE9ydGl6IFJpb3MiXX0sIHsiaWQiOiBudWxsLCAibmFtZSI6ICJPbGFkYXBvIFNhbXVlbCBPbGFuaXlpIiwgImRlcHQiOiBbInBoeXNpb3RoZXJhcHkiXSwgImpvYiI6ICJDb25zdWx0YW50IFBoeXNpb3RoZXJhcGlzdCIsICJ5ZWFycyI6ICI1KyIsICJleHBlcnRpc2UiOiBbIk5ldXJvbG9naWNhbCBjb25kaXRpb25zIiwgIk11c2N1bG9za2VsZXRhbCBhbmQgb3J0aG9wYWVkaWMgY29uZGl0aW9ucyIsICJDYXJkaW9wdWxtb25hcnkgYW5kIHJlc3BpcmF0b3J5IGNvbmRpdGlvbnMiLCAiUGFlZGlhdHJpYyBjb25kaXRpb25zIl0sICJzdGF0ZW1lbnQiOiAiSSBiZWxpZXZlIHBoeXNpb3RoZXJhcHkgaXMgdGhlIGFydCBhbmQgc2NpZW5jZSBvZiByZXN0b3JpbmcgaHVtYW4gcG90ZW50aWFsIHRocm91Z2ggbW92ZW1lbnQuIE15IHB1cnBvc2UgaXMgbm90IHNpbXBseSB0byB0cmVhdCBjb25kaXRpb25zLCBidXQgdG8gaGVscCBwZW9wbGUgcmVnYWluIGZ1bmN0aW9uLCBwcmVzZXJ2ZSBpbmRlcGVuZGVuY2UsIHJlc3RvcmUgY29uZmlkZW5jZSBhbmQgbGl2ZSB3aXRoIGRpZ25pdHkuIEkgYW0gY29tbWl0dGVkIHRvIHBhdGllbnQtY2VudHJlZCwgZXZpZGVuY2UtYmFzZWQgcHJhY3RpY2UgdGhhdCByZWNvZ25pc2VzIHRoZSBpbmRpdmlkdWFsIGJleW9uZCB0aGUgZGlhZ25vc2lzIGFuZCBzZWVzIGV2ZXJ5IHN0ZXAgdG93YXJkcyByZWNvdmVyeSBhcyBhbiBvcHBvcnR1bml0eSB0byB0cmFuc2Zvcm0gYSBsaWZlLiIsICJxdWFscyI6IFsiQmFjaGVsb3Igb2YgTWVkaWNhbCBSZWhhYmlsaXRhdGlvbiAoUGh5c2lvdGhlcmFweSksIE9iYWZlbWkgQXdvbG93byBVbml2ZXJzaXR5LCBJbGUtSWZlICgyMDIwKSJdLCAiZXhwIjogWyJQaHlzaW90aGVyYXBpc3QsIE5pemFtaXllIEhvc3BpdGFsIChzaW5jZSAyMDIzKSIsICJQaHlzaW90aGVyYXBpc3QsIFN0YXRlIEhvdXNlIENsaW5pYywgQWJ1amEgKE5ZU0MpIiwgIkludGVybnNoaXAsIEpvcyBVbml2ZXJzaXR5IFRlYWNoaW5nIEhvc3BpdGFsIl0sICJleHRyYSI6ICJDby1hdXRob3Igb2YgcHVibGlzaGVkIHJlc2VhcmNoIG9uIGNocm9uaWMgbG93IGJhY2sgcGFpbiBpbiBvdXRwYXRpZW50IHBoeXNpb3RoZXJhcHkuIn0sIHsiaWQiOiBudWxsLCAibmFtZSI6ICJUb2NodWt3dSBHcmFjZSBJZ3dlIiwgImRlcHQiOiBbInBoeXNpb3RoZXJhcHkiXSwgImpvYiI6ICJDb25zdWx0YW50IFBoeXNpb3RoZXJhcGlzdCIsICJ5ZWFycyI6ICI2IiwgImV4cGVydGlzZSI6IFsiTmV1cm9sb2dpY2FsIGNvbmRpdGlvbnMiLCAiTXVzY3Vsb3NrZWxldGFsIGFuZCBvcnRob3BhZWRpYyBjb25kaXRpb25zIiwgIlBvc3Qtc3VyZ2ljYWwgcmVoYWJpbGl0YXRpb24iLCAiQ2FyZGlvcmVzcGlyYXRvcnkgY29uZGl0aW9ucyIsICJQYWVkaWF0cmljIGNvbmRpdGlvbnMiXSwgInN0YXRlbWVudCI6ICJJIGJlbGlldmUgaW4gYXBwcm9hY2hpbmcgbGlmZSB3aXRoIGludGVudGlvbiwgcHVyc3VpbmcgZXhjZWxsZW5jZSB3aXRob3V0IGxvc2luZyBteSBodW1hbml0eSwgcmVtYWluaW5nIGN1cmlvdXMgZW5vdWdoIHRvIGtlZXAgbGVhcm5pbmcsIGFuZCBiZWluZyBjb3VyYWdlb3VzIGVub3VnaCB0byBvdXRncm93IHRoZSBsaW1pdGF0aW9ucyBvZiBteSBjaXJjdW1zdGFuY2VzLiIsICJxdWFscyI6IFsiQmFjaGVsb3Igb2YgTWVkaWNhbCBSZWhhYmlsaXRhdGlvbiAoUGh5c2lvdGhlcmFweSksIE5uYW1kaSBBemlraXdlIFVuaXZlcnNpdHkgKDIwMTkpIiwgIlJlZ2lzdGVyZWQgd2l0aCB0aGUgTWVkaWNhbCBSZWhhYmlsaXRhdGlvbiBUaGVyYXBpc3RzIEJvYXJkIG9mIE5pZ2VyaWEgKE1SVEIpIl0sICJleHAiOiBbIlBoeXNpb3RoZXJhcGlzdCwgTml6YW1peWUgSG9zcGl0YWwgKHNpbmNlIDIwMjIpIiwgIlBoeXNpb3RoZXJhcGlzdCwgTmF0aW9uYWwgSG9zcGl0YWwgQWJ1amEgKDIwMjFcdTIwMTMyMDIyKSJdfSwgeyJpZCI6IG51bGwsICJuYW1lIjogIkRyLiBIXHUwMGZjc2V5aW4gQWthIiwgImRlcHQiOiBbImludGVybmFsLW1lZGljaW5lIiwgIm5lcGhyb2xvZ3kiXSwgImpvYiI6ICJDb25zdWx0YW50IEludGVybmFsIE1lZGljaW5lICYgRGlhbHlzaXMiLCAieWVhcnMiOiAiNDArIiwgInByb2MiOiAiNjAwKyIsICJleHBlcnRpc2UiOiBbIkRpYWJldGVzIiwgIkh5cGVybGlwaWRhZW1pYSJdLCAic3RhdGVtZW50IjogIkNvbXBhc3Npb25hdGUgY2FyZSwgY29udGludW91cyBsZWFybmluZy4ifSwgeyJpZCI6IG51bGwsICJuYW1lIjogIlByb2YuIERyLiBBaG1ldCBEYW5hbGlvZ2x1IiwgImRlcHQiOiBbImdhc3Ryb2VudGVyb2xvZ3kiXSwgImpvYiI6ICJQcm9mZXNzb3Igb2YgR2FzdHJvZW50ZXJvbG9neSIsICJ5ZWFycyI6ICIyNSIsICJwcm9jIjogIkh1bmRyZWRzIGV2ZXJ5IHllYXIiLCAiZXhwZXJ0aXNlIjogWyJWaXJhbCBhbmQgbm9uLXZpcmFsIGxpdmVyIGRpc2Vhc2VzIiwgIlBhbmNyZWF0aWMgYW5kIGJpbGlhcnkgZGlzZWFzZXMsIGluY2x1ZGluZyBjb21wbGV4IGJpbGlhcnkgc3RyaWN0dXJlcyIsICJHYXN0cm9pbnRlc3RpbmFsIGNhbmNlcnMiLCAiR2FzdHJvaW50ZXN0aW5hbCBibGVlZGluZyIsICJBY2hhbGFzaWEgYW5kIGdhc3Ryb2ludGVzdGluYWwgc3RyaWN0dXJlcyIsICJJbmZsYW1tYXRvcnkgYm93ZWwgZGlzZWFzZSIsICJBZHZhbmNlZCB0aGVyYXBldXRpYyBlbmRvc2NvcHkgKEVSQ1AgYW5kIEVVUykiXSwgInN0YXRlbWVudCI6ICJJIGFtIGNvbW1pdHRlZCB0byBwcm92aWRpbmcgcGF0aWVudC1jZW50ZXJlZCwgZXZpZGVuY2UtYmFzZWQgZ2FzdHJvZW50ZXJvbG9naWNhbCBjYXJlLCB3aXRoIGEgcGFydGljdWxhciBmb2N1cyBvbiBhZHZhbmNlZCBkaWFnbm9zdGljIGFuZCB0aGVyYXBldXRpYyBlbmRvc2NvcHkuIE15IHBoaWxvc29waHkgaXMgdG8gYWNoaWV2ZSB0aGUgYmVzdCBwb3NzaWJsZSBjbGluaWNhbCBvdXRjb21lcyB0aHJvdWdoIG1pbmltYWxseSBpbnZhc2l2ZSB0ZWNobmlxdWVzLCBwYXRpZW50IHNhZmV0eSwgY29udGludW91cyBwcm9mZXNzaW9uYWwgZGV2ZWxvcG1lbnQsIGFuZCBtZWRpY2FsIGVkdWNhdGlvbi4ifSwgeyJpZCI6IG51bGwsICJuYW1lIjogIkRyLiBBYmR1bG11bWluaSBNb2hhbW1lZCIsICJkZXB0IjogWyJkZW50aXN0cnkiXSwgImpvYiI6ICJDb25zdWx0YW50IFJlc3RvcmF0aXZlIERlbnRpc3QiLCAieWVhcnMiOiAiMTUiLCAicHJvYyI6ICJIdW5kcmVkcyBvZiByb290IGNhbmFscywgY3Jvd25zIGFuZCBpbXBsYW50cyIsICJleHBlcnRpc2UiOiBbIkZ1bGwtbW91dGggcmVoYWJpbGl0YXRpb24gd2l0aCBjcm93bnMsIGJyaWRnZXMgYW5kIGRlbnRhbCBpbXBsYW50cyIsICJFbmRvZG9udGljcyAocm9vdCBjYW5hbCB0cmVhdG1lbnQpIiwgIkRlbnRhbCBpbXBsYW50b2xvZ3kiXSwgInN0YXRlbWVudCI6ICJBIHNwZWNpYWxpc3QgcmVzdG9yYXRpdmUgZGVudGlzdCB3aXRoIGEgcGFzc2lvbiBmb3Igc2F2aW5nIG5hdHVyYWwgdGVldGggYW5kIHJlc3RvcmluZyBzbWlsZXMgdXNpbmcgZXZpZGVuY2UtYmFzZWQsIGNvbnRlbXBvcmFyeSBhcHByb2FjaGVzLCB3aXRoIHNwZWNpYWwgaW50ZXJlc3RzIGluIGVuZG9kb250aWNzIGFuZCBkZW50YWwgaW1wbGFudG9sb2d5LiBNeSBvdGhlciBhY3Rpdml0aWVzIGluY2x1ZGUgdGVhY2hpbmcsIHJlc2VhcmNoIGFuZCBvcmFsIGhlYWx0aCBwcm9tb3Rpb24uIEEgdGVhbSBwbGF5ZXIgZm9yIGVmZmljaWVudCBhbmQgZWZmZWN0aXZlIGhlYWx0aCBjYXJlIGRlbGl2ZXJ5LiIsICJxdWFscyI6IFsiRmVsbG93LCBOYXRpb25hbCBQb3N0Z3JhZHVhdGUgTWVkaWNhbCBDb2xsZWdlIG9mIE5pZ2VyaWEgXHUyMDEzIFJlc3RvcmF0aXZlIERlbnRpc3RyeSAoRk1DRFMpIiwgIk1hc3RlcidzIGluIEVuZG9kb250aWNzIGFuZCBBcGljYWwgTWljcm9zdXJnZXJ5ICgyMDIzKSIsICJQb3N0Z3JhZHVhdGUgRGlwbG9tYSBpbiBEZW50YWwgSW1wbGFudG9sb2d5LCBMb25kb24iLCAiQmFjaGVsb3Igb2YgRGVudGFsIFN1cmdlcnkgKEJEUyksIFVuaXZlcnNpdHkgb2YgTWFpZHVndXJpICgyMDExKSIsICJDZXJ0aWZpY2F0ZSBpbiBMZWFkZXJzaGlwIGFuZCBNYW5hZ2VtZW50IGluIEhlYWx0aCJdLCAiZXhwIjogWyJDb25zdWx0YW50IFJlc3RvcmF0aXZlIERlbnRpc3QgLyBFbmRvZG9udGlzdCwgTml6YW1peWUgRXhjbHVzaXZlIENsaW5pY3MiLCAiUmVzaWRlbmN5IGluIFJlc3RvcmF0aXZlIERlbnRpc3RyeSwgVW5pdmVyc2l0eSBvZiBNYWlkdWd1cmkgVGVhY2hpbmcgSG9zcGl0YWwiLCAiQ2hpZWYgUmVzaWRlbnQsIERlcGFydG1lbnQgb2YgRGVudGFsIFN1cmdlcnksIFVuaXZlcnNpdHkgb2YgTWFpZHVndXJpIFRlYWNoaW5nIEhvc3BpdGFsICgyMDE5KSJdfV0sICJUUkFTSCI6IFs3ODA5LCA3ODA4LCA3ODA2LCA3ODA1LCA3ODA0LCA3ODAzLCA3ODAyXSwgIkZJWCI6IHsiNzgwNyI6IHsiam9iIjogIk9ydGhvcGFlZGljIFN1cmdlb24ifSwgIjc4MDEiOiB7Im5hbWUiOiAiUHJvZi4gQWJkdWxrYWRpciBHYXplbGxlIiwgImRlcHQiOiBbInVyb2xvZ3kiXX0sICI3Nzk5IjogeyJkZXB0IjogWyJvcGh0aGFsbW9sb2d5LWV5ZS1jbGluaWMiXX19fQ==' ), true );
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
<h2 class="wp-block-heading">More ways to receive our care</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"nzm-lead"} -->
<p class="nzm-lead">Nizamiye Hospital is part of a growing family of hospitals and clinics in Nigeria, Uganda and Kenya.</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:html -->
<div class="nzm-facs"><a class="nzm-fac" href="https://nizamiye.group/"><img src="<?php echo $up; ?>2025/10/main_asokoro2-1000x430-1.avif" alt="" loading="lazy"><div><strong>Nizamiye Exclusive Clinics</strong><small>129 Yakubu Gowon Crescent, Asokoro, Abuja · +234 813 147 5461</small></div></a><a class="nzm-fac" href="https://beauty.nizamiye.ng/"><img src="<?php echo $up; ?>2025/10/main_beauty-1000x430-1.avif" alt="" loading="lazy"><div><strong>Nizamiye Beauty Clinic</strong><small>Aesthetic and dermatology care, Abuja · +234 912 333 3376</small></div></a><a class="nzm-fac" href="https://andersonshospital.com/"><img src="<?php echo $up; ?>2025/10/anderson_nizamiye_hospital.avif" alt="" loading="lazy"><div><strong>Anderson’s Hospital</strong><small>3-5 Amaji Street, New GRA, Port Harcourt · +234 813 182 1516</small></div></a></div>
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
