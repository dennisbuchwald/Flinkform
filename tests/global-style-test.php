#!/usr/bin/env php
<?php
/**
 * ButtonStyles::global_style() (1.16.0): a missing branch is [], never the
 * whole styles tree. Core's wp_get_global_styles( $path ) returns the whole
 * tree for a path that does not exist, which handed the page's root padding
 * and typography to the button and fields as if they were theirs.
 *
 * Run:  php tests/global-style-test.php
 */

declare( strict_types = 1 );

define( 'ABSPATH', __DIR__ . '/../' );

// Stub with core's behaviour: _wp_array_get( $styles, $path, $styles ).
function wp_get_global_styles( array $path = [] ) {
	$styles = [
		'spacing'    => [ 'padding' => [ 'top' => '0px', 'right' => '2rem', 'bottom' => '0px', 'left' => '2rem' ] ],
		'typography' => [ 'fontSize' => 'var(--wp--preset--font-size--large)' ],
		'elements'   => [ 'button' => [ 'color' => [ 'background' => '#000', 'text' => '#fff' ] ] ],
	];
	$value = $styles;
	foreach ( $path as $key ) {
		if ( ! is_array( $value ) || ! array_key_exists( $key, $value ) ) {
			return $styles;
		}
		$value = $value[ $key ];
	}
	return $value;
}

require __DIR__ . '/../includes/Theme/ButtonStyles.php';
require __DIR__ . '/../includes/Theme/FieldStyles.php';

use Flinkform\Theme\ButtonStyles;
use Flinkform\Theme\FieldStyles;

$passed = 0;
$failed = 0;
function check( string $name, bool $ok, $detail = '' ): void {
	global $passed, $failed;
	if ( $ok ) { $passed++; return; }
	$failed++;
	echo "FAIL  $name" . ( '' !== $detail ? '  → ' . json_encode( $detail ) : '' ) . "\n";
}

check( 'stub reproduces core: missing path → whole tree', isset( wp_get_global_styles( [ 'elements', 'textInput' ] )['spacing'] ) );
check( 'missing element → []', [] === ButtonStyles::global_style( [ 'elements', 'textInput' ] ) );
check( 'missing block → []', [] === ButtonStyles::global_style( [ 'blocks', 'core/button' ] ) );
check( 'existing branch returned', '#000' === ( ButtonStyles::global_style( [ 'elements', 'button' ] )['color']['background'] ?? '' ) );
check( 'no field CSS from root styles', '' === FieldStyles::css(), FieldStyles::css() );

echo ( $failed ? "FAILED: $failed, " : '' ) . "$passed passed\n";
exit( $failed ? 1 : 0 );
