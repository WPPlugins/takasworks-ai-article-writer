<?php
/**
 * Table of contents.
 *
 * @package TWAW
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Give h2/h3 headings ids and put a table of contents before the first heading.
 *
 * @param string $html  Article HTML.
 * @param string $label Heading of the box, in the article's language.
 * @return string
 */
function twaw_add_toc( $html, $label = '' ) {
	if ( '' === $label ) {
		$label = __( 'Contents', 'takasworks-ai-article-writer' );
	}
	$items = array();
	$count = 0;

	$html = preg_replace_callback(
		'/<h([23])(\s[^>]*)?>(.*?)<\/h\1>/is',
		function ( $m ) use ( &$items, &$count ) {
			$attrs = isset( $m[2] ) ? $m[2] : '';
			if ( preg_match( '/\sid\s*=\s*["\']([^"\']+)["\']/i', $attrs, $id_match ) ) {
				$id = $id_match[1];
			} else {
				++$count;
				$id     = 'twaw-h-' . $count;
				$attrs .= ' id="' . $id . '"';
			}
			$items[] = array(
				'level' => (int) $m[1],
				'id'    => $id,
				'text'  => wp_strip_all_tags( $m[3] ),
			);
			return '<h' . $m[1] . $attrs . '>' . $m[3] . '</h' . $m[1] . '>';
		},
		$html
	);

	if ( count( $items ) < 2 ) {
		return $html;
	}

	$toc  = '<nav class="twaw-toc" aria-label="' . esc_attr( $label ) . '">';
	$toc .= '<p class="twaw-toc-title"><strong>' . esc_html( $label ) . '</strong></p><ul>';
	foreach ( $items as $item ) {
		$class = 3 === $item['level'] ? ' class="twaw-toc-sub" style="margin-left:1.5em"' : '';
		$toc  .= '<li' . $class . '><a href="#' . esc_attr( $item['id'] ) . '">' . esc_html( $item['text'] ) . '</a></li>';
	}
	$toc .= '</ul></nav>';

	$toc = apply_filters( 'twaw_toc_html', $toc, $items );

	$pos = stripos( $html, '<h2' );
	if ( false === $pos ) {
		$pos = stripos( $html, '<h3' );
	}
	return substr( $html, 0, $pos ) . $toc . "\n" . substr( $html, $pos );
}
