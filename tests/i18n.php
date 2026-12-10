<?php
/**
 * The de_CH translation is complete. Run: php tests/i18n.php
 *
 * Reads the gettext calls with PHP's tokenizer (multi-line calls, _x, _n),
 * so a new string without a German translation, a call with the wrong text
 * domain, or an "ß" fails CI.
 *
 * @package EightamOgImage
 */

// phpcs:ignoreFile

const ROOT = __DIR__ . '/..';

/** Function => positions of msgid, plural, context, domain. */
const GETTEXT = [
	'__'         => [ 0, null, null, 1 ],
	'_e'         => [ 0, null, null, 1 ],
	'esc_html__' => [ 0, null, null, 1 ],
	'esc_html_e' => [ 0, null, null, 1 ],
	'esc_attr__' => [ 0, null, null, 1 ],
	'esc_attr_e' => [ 0, null, null, 1 ],
	'translate'  => [ 0, null, null, 1 ],
	'_x'         => [ 0, null, 1, 2 ],
	'_ex'        => [ 0, null, 1, 2 ],
	'esc_html_x' => [ 0, null, 1, 2 ],
	'esc_attr_x' => [ 0, null, 1, 2 ],
	'_n'         => [ 0, 1, null, 3 ],
	'_nx'        => [ 0, 1, 3, 4 ],
	'_n_noop'    => [ 0, 1, null, 2 ],
	'_nx_noop'   => [ 0, 1, 2, 3 ],
];

/**
 * PHP files of one package. The root package skips the bundled plugins.
 *
 * @return string[]
 */
function package_files( string $dir, bool $root ): array {
	$out = [];
	$it  = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $it as $file ) {
		$path = str_replace( '\\', '/', $file->getPathname() );
		$rel  = substr( $path, strlen( $dir ) + 1 );
		if ( ! str_ends_with( $path, '.php' ) || preg_match( '#(^|/)(vendor|node_modules|tests|languages|\.git)/#', $rel ) ) {
			continue;
		}
		$out[] = $path;
	}
	sort( $out );
	return $out;
}

/** A string literal (or literals joined with "."), else null. */
function literal( array $tokens ): ?string {
	if ( ! $tokens ) {
		return null;
	}
	$s = '';
	foreach ( $tokens as $t ) {
		if ( '.' === $t ) {
			continue;
		}
		if ( ! is_array( $t ) || T_CONSTANT_ENCAPSED_STRING !== $t[0] ) {
			return null;
		}
		$raw = $t[1];
		if ( "'" === $raw[0] ) {
			$s .= str_replace( [ "\\'", '\\\\' ], [ "'", '\\' ], substr( $raw, 1, -1 ) );
		} else {
			$s .= stripcslashes( substr( $raw, 1, -1 ) );
		}
	}
	return $s;
}

/**
 * Translation keys used by a package, in the .l10n.php key format.
 *
 * @return array{0: array<string, string>, 1: string[]} keys => first reference, problems
 */
function collect( string $dir, string $domain, bool $root ): array {
	$keys = [];
	$bad  = [];
	foreach ( package_files( $dir, $root ) as $file ) {
		$t = token_get_all( file_get_contents( $file ) );
		$n = count( $t );
		for ( $i = 0; $i < $n; $i++ ) {
			if ( ! is_array( $t[ $i ] ) || T_STRING !== $t[ $i ][0] || ! isset( GETTEXT[ $t[ $i ][1] ] ) ) {
				continue;
			}
			$p = $i - 1;
			while ( $p >= 0 && is_array( $t[ $p ] ) && T_WHITESPACE === $t[ $p ][0] ) {
				$p--;
			}
			if ( $p >= 0 && is_array( $t[ $p ] ) && in_array( $t[ $p ][0], [ T_FUNCTION, T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_NULLSAFE_OBJECT_OPERATOR, T_NEW ], true ) ) {
				continue;
			}
			$j = $i + 1;
			while ( $j < $n && is_array( $t[ $j ] ) && T_WHITESPACE === $t[ $j ][0] ) {
				$j++;
			}
			if ( '(' !== ( $t[ $j ] ?? null ) ) {
				continue;
			}
			$args  = [];
			$cur   = [];
			$depth = 0;
			for ( $k = $j + 1; $k < $n; $k++ ) {
				$tok = $t[ $k ];
				if ( in_array( $tok, [ '(', '[', '{' ], true ) || ( is_array( $tok ) && in_array( $tok[0], [ T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ], true ) ) ) {
					$depth++;
				} elseif ( in_array( $tok, [ ')', ']', '}' ], true ) ) {
					if ( 0 === $depth ) {
						$args[] = $cur;
						break;
					}
					$depth--;
				} elseif ( ',' === $tok && 0 === $depth ) {
					$args[] = $cur;
					$cur    = [];
					continue;
				}
				if ( is_array( $tok ) && in_array( $tok[0], [ T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ], true ) ) {
					continue;
				}
				$cur[] = $tok;
			}
			[ $si, $pi, $ci, $di ] = GETTEXT[ $t[ $i ][1] ];
			$ref = substr( $file, strlen( ROOT ) + 1 ) . ':' . $t[ $i ][2];
			$dom = literal( $args[ $di ] ?? [] );
			$msg = literal( $args[ $si ] ?? [] );
			if ( 'translate' === $t[ $i ][1] && null === $msg ) {
				continue; // translate( $id, … ) over a list of literals, e.g. Snippets' editor strings.
			}
			if ( $dom !== $domain ) {
				$bad[] = "$ref: text domain " . var_export( $dom, true ) . ", expected '$domain'";
				continue;
			}
			if ( null === $msg ) {
				$bad[] = "$ref: msgid is not a string literal";
				continue;
			}
			$plural = null !== $pi ? literal( $args[ $pi ] ?? [] ) : null;
			$ctx    = null !== $ci ? literal( $args[ $ci ] ?? [] ) : null;
			$key    = ( null !== $ctx ? $ctx . "\4" : '' ) . $msg . ( null !== $plural ? "\0" . $plural : '' );
			$keys[ $key ] ??= $ref;
		}
	}
	return [ $keys, $bad ];
}

const DOMAIN = 'eightam-og-image';

$fails = 0;
function check( string $name, bool $ok ): void {
	global $fails;
	echo ( $ok ? '  ok   ' : '  FAIL ' ) . $name . "\n";
	$fails += $ok ? 0 : 1;
}

$l10n = require ROOT . '/languages/' . DOMAIN . '-de_CH.l10n.php';
$de   = array_filter( $l10n['messages'], 'strlen' );
[ $keys, $bad ] = collect( ROOT, DOMAIN, false );

// JavaScript: __( 'text', 'domain' ) and _x( 'text', 'context', 'domain' ).
foreach ( glob( ROOT . '/assets/{,*/,*/*/}*.js', GLOB_BRACE ) as $js ) {
	$src = file_get_contents( $js );
	$str = "'((?:[^'\\\\]|\\\\.)*)'";
	preg_match_all( "/(?<![\\w.])__\\(\\s*$str\\s*,\\s*'" . DOMAIN . "'\\s*\\)/", $src, $m );
	foreach ( $m[1] as $msg ) {
		$keys[ stripslashes( $msg ) ] ??= substr( $js, strlen( ROOT ) + 1 );
	}
	preg_match_all( "/(?<![\\w.])_x\\(\\s*$str\\s*,\\s*$str\\s*,\\s*'" . DOMAIN . "'\\s*\\)/", $src, $m, PREG_SET_ORDER );
	foreach ( $m as $x ) {
		$keys[ stripslashes( $x[2] ) . "\4" . stripslashes( $x[1] ) ] ??= substr( $js, strlen( ROOT ) + 1 );
	}
}

$missing = array_diff_key( $keys, $de );
foreach ( $bad as $b ) {
	echo "         $b\n";
}
foreach ( $missing as $k => $ref ) {
	echo '         untranslated: ' . str_replace( [ "\4", "\0" ], [ ' | ', ' || ' ], $k ) . " ($ref)\n";
}
check( 'every gettext call uses the ' . DOMAIN . ' text domain', ! $bad );
check( 'every string has a de_CH translation (' . count( $keys ) . ')', ! $missing );
check( 'no ß in de_CH (Swiss spelling)', ! str_contains( implode( '', $de ), 'ß' ) );
check( 'domain matches', DOMAIN === $l10n['domain'] );

exit( $fails ? 1 : 0 );
