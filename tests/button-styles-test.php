#!/usr/bin/env php
<?php
/**
 * Theme button styles → tokens (1.15.3): real theme.json button entries,
 * core defaults ignored, colours only in pairs, pill radii kept off the
 * fields, and nothing that could break out of the <style> element.
 *
 * Run:  php tests/button-styles-test.php
 */

declare( strict_types = 1 );

define( 'ABSPATH', __DIR__ . '/../' );
require __DIR__ . '/../includes/Theme/ButtonStyles.php';

use Flinkform\Theme\ButtonStyles;

$passed = 0;
$failed = 0;
function check( string $name, bool $ok, $detail = '' ): void {
	global $passed, $failed;
	if ( $ok ) { $passed++; return; }
	$failed++;
	echo "FAIL  $name" . ( '' !== $detail ? '  → ' . ( is_string( $detail ) ? $detail : json_encode( $detail ) ) : '' ) . "\n";
}

// WordPress' own default (wp-includes/theme.json), as get_core_data() returns it.
$core = [
	'color'      => [ 'text' => '#fff', 'background' => '#32373c' ],
	'spacing'    => [ 'padding' => [ 'top' => 'calc(0.667em + 2px)', 'right' => 'calc(1.333em + 2px)', 'bottom' => 'calc(0.667em + 2px)', 'left' => 'calc(1.333em + 2px)' ] ],
	'typography' => [ 'fontSize' => 'inherit', 'fontFamily' => 'inherit', 'fontStyle' => 'inherit', 'fontWeight' => 'inherit', 'letterSpacing' => 'inherit', 'textTransform' => 'inherit', 'lineHeight' => 'inherit', 'textDecoration' => 'none' ],
	'border'     => [ 'width' => '0' ],
];

// Twenty Twenty-Five (merged, as measured in Playground 07.12.2026).
$tt5 = $core;
$tt5['color']      = [ 'text' => 'var(--wp--preset--color--base)', 'background' => 'var(--wp--preset--color--contrast)' ];
$tt5['spacing']    = [ 'padding' => [ 'top' => '1rem', 'right' => '2.25rem', 'bottom' => '1rem', 'left' => '2.25rem' ] ];
$tt5['typography']['fontSize'] = 'var(--wp--preset--font-size--medium)';
$t = ButtonStyles::tokens_from( $tt5, $core );
check( 'TT5 primary = theme button background', ( $t['--flinkform-theme-primary'] ?? '' ) === 'var(--wp--preset--color--contrast)', $t );
check( 'TT5 on-primary = theme button text', ( $t['--flinkform-theme-on-primary'] ?? '' ) === 'var(--wp--preset--color--base)' );
check( 'TT5 padding shorthand', ( $t['--flinkform-theme-button-padding'] ?? '' ) === '1rem 2.25rem 1rem 2.25rem' );
check( 'TT5 font size', ( $t['--flinkform-theme-button-font-size'] ?? '' ) === 'var(--wp--preset--font-size--medium)' );
check( 'TT5 no radius in theme.json → core button pill 9999px', ( $t['--flinkform-theme-button-radius'] ?? '' ) === '9999px' );
check( 'TT5 pill not carried to fields', ! isset( $t['--flinkform-theme-radius'] ) );
check( 'TT5 inherit values skipped', ! isset( $t['--flinkform-theme-button-font-weight'] ) );

// Twenty Twenty-Four: radius .33rem carries to fields, weight 500.
$tt4 = $tt5;
$tt4['border'] = [ 'width' => '0', 'radius' => '.33rem' ];
$tt4['typography']['fontWeight'] = '500';
$t = ButtonStyles::tokens_from( $tt4, $core );
check( 'TT4 button radius', ( $t['--flinkform-theme-button-radius'] ?? '' ) === '.33rem' );
check( 'TT4 field radius too (moderate)', ( $t['--flinkform-theme-radius'] ?? '' ) === '.33rem' );
check( 'TT4 font weight', ( $t['--flinkform-theme-button-font-weight'] ?? '' ) === '500' );

// Twenty Twenty-Three: square buttons, radius 0 is a real value.
$tt3 = $core;
$tt3['color']  = [ 'text' => 'var(--wp--preset--color--contrast)', 'background' => 'var(--wp--preset--color--primary)' ];
$tt3['border'] = [ 'width' => '0', 'radius' => '0' ];
$t = ButtonStyles::tokens_from( $tt3, $core );
check( 'TT3 radius 0 kept', ( $t['--flinkform-theme-button-radius'] ?? null ) === '0' && ( $t['--flinkform-theme-radius'] ?? null ) === '0', $t );
check( 'TT3 dark text on light green', ( $t['--flinkform-theme-on-primary'] ?? '' ) === 'var(--wp--preset--color--contrast)' );
check( 'TT3 keeps core padding (its buttons render with it)', ( $t['--flinkform-theme-button-padding'] ?? '' ) === 'calc(0.667em + 2px) calc(1.333em + 2px) calc(0.667em + 2px) calc(1.333em + 2px)', $t );

// Classic theme: WordPress answers with its own defaults → nothing.
check( 'classic theme (core defaults only) → no tokens', [] === ButtonStyles::tokens_from( $core, $core ) );

// Kadence/Blocksy report `false` for everything.
$kadence = [ 'color' => [ 'text' => false, 'background' => false ], 'spacing' => [ 'padding' => false ], 'typography' => [ 'fontSize' => false, 'fontWeight' => 'inherit' ], 'border' => [ 'width' => false ] ];
check( 'false values → no tokens', [] === ButtonStyles::tokens_from( $kadence, $core ) );

// Colours only in pairs.
$half = $core;
$half['color'] = [ 'background' => '#ff0', 'text' => '#fff' ]; // text equals core, still what the button shows
$t = ButtonStyles::tokens_from( $half, $core );
check( 'own background + core text → pair taken as rendered', ( $t['--flinkform-theme-primary'] ?? '' ) === '#ff0' && ( $t['--flinkform-theme-on-primary'] ?? '' ) === '#fff', $t );
$nobg = $core;
unset( $nobg['color']['background'] );
$nobg['typography']['fontWeight'] = '600';
$t = ButtonStyles::tokens_from( $nobg, $core );
check( 'background missing → no colour tokens', ! isset( $t['--flinkform-theme-primary'] ) && ! isset( $t['--flinkform-theme-on-primary'] ), $t );
$corners = $core;
$corners['border'] = [ 'radius' => [ 'topLeft' => '4px', 'topRight' => '4px' ] ];
$t = ButtonStyles::tokens_from( $corners, $core );
check( 'per-corner radius → no token, no forced pill', ! isset( $t['--flinkform-theme-button-radius'] ), $t );

// Pill radius stays on the button only.
$pill = $core;
$pill['border'] = [ 'radius' => '9999px' ];
$t = ButtonStyles::tokens_from( $pill, $core );
check( 'pill: button gets it', ( $t['--flinkform-theme-button-radius'] ?? '' ) === '9999px' );
check( 'pill: fields do not', ! isset( $t['--flinkform-theme-radius'] ) );
foreach ( [ '9999px' => true, '100px' => true, '25px' => true, '24px' => false, '5px' => false, '0' => false, '.33rem' => false, '2rem' => true, '50%' => true, '10%' => false, 'calc(1px + 1rem)' => true, '4px 8px' => true ] as $r => $expect ) {
	check( "is_pill($r)", ButtonStyles::is_pill( (string) $r ) === $expect );
}

// Preset shorthand from raw theme data.
check( 'var: shorthand', ButtonStyles::clean( 'var:preset|color|accent-1' ) === 'var(--wp--preset--color--accent-1)' );
check( 'color-mix allowed', ButtonStyles::clean( 'color-mix(in srgb, var(--wp--preset--color--contrast) 85%, transparent)' ) !== '' );
check( 'font stack with quotes allowed', ButtonStyles::clean( '"Inter", sans-serif' ) === '"Inter", sans-serif' );

// Injection attempts.
$bad = [
	'red;}body{display:none',
	'red</style><script>alert(1)</script>',
	'url(https://evil.example/x.png)',
	'expression(alert(1))',
	'"unclosed',
	'var(--x',
	'red\\3b',
	'@import "x"',
	'red /* comment */',
	'var:preset|color|a;b',
	str_repeat( 'a', 201 ),
];
foreach ( $bad as $v ) {
	check( 'rejected: ' . substr( $v, 0, 30 ), '' === ButtonStyles::clean( $v ) );
}
$evil = $core;
$evil['color'] = [ 'background' => 'red;}body{display:none', 'text' => 'blue' ];
$t = ButtonStyles::tokens_from( $evil, $core );
check( 'malicious background drops the pair', ! isset( $t['--flinkform-theme-primary'] ) && ! isset( $t['--flinkform-theme-on-primary'] ), $t );

// Review cases (1.15.3).
foreach ( [ 'image-set("//evil.example/t.png" 1x)', '-webkit-image-set(x)', 'src("//e.x")', '-moz-element(#a)', "\"a\nb\"", "\"a\fb\"", 'red)(', ')red(' ] as $v ) {
	check( 'rejected: ' . json_encode( $v ), '' === ButtonStyles::clean( $v ) );
}
foreach ( [ 'calc(0.667em + 2px)', 'var(--wp--preset--color--contrast)', 'color-mix(in srgb, red 50%, blue)', '"Inter", sans-serif', 'clamp(1rem, 2vw, 2rem)' ] as $v ) {
	check( 'allowed: ' . $v, $v === ButtonStyles::clean( $v ) );
}
foreach ( [ 'transparent', 'rgba(0,0,0,0)', 'rgb(0 0 0 / 0)', '#fff0', '#ffffff00', 'currentColor' ] as $v ) {
	$x = $core;
	$x['color'] = [ 'background' => $v, 'text' => '#111' ];
	$t = ButtonStyles::tokens_from( $x, $core );
	check( 'see-through background → no pair: ' . $v, ! isset( $t['--flinkform-theme-primary'] ), $t );
}
$x = $core;
$x['color'] = [ 'background' => '#fff', 'text' => '#111', 'gradient' => 'linear-gradient(red, blue)' ];
check( 'gradient button → no pair', ! isset( ButtonStyles::tokens_from( $x, $core )['--flinkform-theme-primary'] ) );
$x = $core;
$x['color']  = [ 'background' => 'var:preset|color|base', 'text' => 'var:preset|color|contrast' ];
$x['border'] = [ 'width' => '2px' ];
check( 'outline button with border → no pair', ! isset( ButtonStyles::tokens_from( $x, $core )['--flinkform-theme-primary'] ) );
$x = $core;
$x[':hover'] = [ 'color' => [ 'background' => '#000' ] ];
check( 'hover-only theme → no tokens', [] === ButtonStyles::tokens_from( $x, $core ) );
$x = $core;
$x['border'] = [ 'radius' => false ];
$x['typography']['fontWeight'] = '700';
check( 'radius false → no forced pill', ! isset( ButtonStyles::tokens_from( $x, $core )['--flinkform-theme-button-radius'] ) );
$x = $core;
$x['typography']['fontWeight'] = '700';
$t = ButtonStyles::tokens_from( $x, $core, [ 'border' => [ 'radius' => '4px' ] ] );
check( 'button block radius used when element has none', ( $t['--flinkform-theme-button-radius'] ?? '' ) === '4px', $t );
$x = $core;
$x['spacing'] = [ 'padding' => [ 'top' => 10, 'right' => '1em', 'bottom' => 10, 'left' => '1em' ] ];
check( 'integer padding sides accepted', ( ButtonStyles::tokens_from( $x, $core )['--flinkform-theme-button-padding'] ?? '' ) === '10px 1em 10px 1em' );

echo ( $failed ? "FAILED: $failed, " : '' ) . "$passed passed\n";
exit( $failed ? 1 : 0 );
