#!/usr/bin/env php
<?php
/**
 * Theme form element styles → field tokens (1.16.0): text input, select
 * and label entries from theme.json, colours only in pairs, nothing that
 * makes a field or its focus ring vanish, nothing that breaks out of the
 * <style> element.
 *
 * Run:  php tests/field-styles-test.php
 */

declare( strict_types = 1 );

define( 'ABSPATH', __DIR__ . '/../' );
require __DIR__ . '/../includes/Theme/ButtonStyles.php';
require __DIR__ . '/../includes/Theme/FieldStyles.php';

use Flinkform\Theme\FieldStyles;

$passed = 0;
$failed = 0;
function check( string $name, bool $ok, $detail = '' ): void {
	global $passed, $failed;
	if ( $ok ) { $passed++; return; }
	$failed++;
	echo "FAIL  $name" . ( '' !== $detail ? '  → ' . ( is_string( $detail ) ? $detail : json_encode( $detail ) ) : '' ) . "\n";
}

// Nothing described: nothing printed (classic themes, every theme before 6.9).
check( 'empty → no CSS', '' === FieldStyles::css_from( [], [], [] ) );
check( 'false/empty values → no CSS', '' === FieldStyles::css_from( [ 'border' => [ 'radius' => false, 'color' => '' ] ], [], [ 'typography' => [ 'fontSize' => 'inherit' ] ] ) );

// A full block-theme text input.
$input = [
	'color'      => [ 'background' => 'var:preset|color|base', 'text' => 'var:preset|color|contrast' ],
	'border'     => [ 'color' => 'var:preset|color|accent-6', 'width' => '1px', 'style' => 'solid', 'radius' => '4px' ],
	'spacing'    => [ 'padding' => [ 'top' => '0.7rem', 'right' => '1rem', 'bottom' => '0.7rem', 'left' => '1rem' ] ],
	'typography' => [ 'fontSize' => 'var:preset|font-size|medium', 'fontFamily' => 'inherit', 'lineHeight' => '1.4' ],
	':focus'     => [ 'border' => [ 'color' => 'var:preset|color|contrast' ], 'outline' => [ 'color' => 'var:preset|color|contrast', 'width' => '2px', 'style' => 'solid', 'offset' => '2px' ] ],
	'::placeholder' => [ 'color' => [ 'text' => '#999' ] ],
	':user-invalid' => [ 'border' => [ 'color' => 'red' ] ],
];
$t = FieldStyles::control_tokens( $input );
check( 'bg pair', ( $t['--flinkform-theme-input-bg'] ?? '' ) === 'var(--wp--preset--color--base)' && ( $t['--flinkform-theme-input-color'] ?? '' ) === 'var(--wp--preset--color--contrast)', $t );
check( 'border colour', ( $t['--flinkform-theme-input-border-color'] ?? '' ) === 'var(--wp--preset--color--accent-6)' );
check( 'border width/style', ( $t['--flinkform-theme-input-border-width'] ?? '' ) === '1px' && ( $t['--flinkform-theme-input-border-style'] ?? '' ) === 'solid' );
check( 'radius', ( $t['--flinkform-theme-input-radius'] ?? '' ) === '4px' );
check( 'padding shorthand', ( $t['--flinkform-theme-input-padding'] ?? '' ) === '0.7rem 1rem 0.7rem 1rem' );
check( 'font size preset', ( $t['--flinkform-theme-input-font-size'] ?? '' ) === 'var(--wp--preset--font-size--medium)' );
check( 'inherit skipped', ! isset( $t['--flinkform-theme-input-font-family'] ) );
check( 'line height', ( $t['--flinkform-theme-input-line-height'] ?? '' ) === '1.4' );
check( 'focus border', ( $t['--flinkform-theme-input-focus-border-color'] ?? '' ) === 'var(--wp--preset--color--contrast)' );
check( 'focus outline shorthand', ( $t['--flinkform-theme-input-focus-outline'] ?? '' ) === '2px solid var(--wp--preset--color--contrast)', $t );
check( 'focus outline offset', ( $t['--flinkform-theme-input-focus-outline-offset'] ?? '' ) === '2px' );
check( 'validity states ignored', ! in_array( 'red', $t, true ) );
check( 'placeholder not printed (WordPress already does)', ! in_array( '#999', $t, true ) );

$t = FieldStyles::control_tokens( [ 'spacing' => [ 'padding' => '0.5rem' ] ] );
check( 'padding without line height → browser line height', ( $t['--flinkform-theme-input-line-height'] ?? '' ) === 'normal', $t );
$t = FieldStyles::control_tokens( [ 'border' => [ 'radius' => '3px' ] ] );
check( 'no padding → our line height stays', ! isset( $t['--flinkform-theme-input-line-height'] ), $t );

// Pair rule.
$t = FieldStyles::control_tokens( [ 'color' => [ 'background' => '#f5f5f5' ] ] );
check( 'background alone → applied (Site Editor sets one at a time)', ( $t['--flinkform-theme-input-bg'] ?? '' ) === '#f5f5f5', $t );
$css = FieldStyles::css_from( [ 'color' => [ 'background' => '#f5f5f5' ] ], [], [] );
check( 'background alone → dropped on dark sections', str_contains( $css, '--on-dark{--flinkform-theme-input-bg:initial}' ), $css );
$t = FieldStyles::control_tokens( [ 'color' => [ 'text' => '#111' ] ] );
check( 'text alone → applied', ( $t['--flinkform-theme-input-color'] ?? '' ) === '#111', $t );
$css = FieldStyles::css_from( [ 'color' => [ 'background' => '#fff', 'text' => '#111' ] ], [], [] );
check( 'pair → kept on dark sections', ! str_contains( $css, 'on-dark' ), $css );
$t = FieldStyles::control_tokens( [ 'color' => [ 'background' => 'transparent', 'text' => '#111' ] ] );
check( 'see-through background → no pair', ! isset( $t['--flinkform-theme-input-bg'] ), $t );
$t = FieldStyles::control_tokens( [ 'color' => [ 'background' => '#fff', 'text' => '#111', 'gradient' => 'linear-gradient(red,blue)' ] ] );
check( 'gradient → no pair', ! isset( $t['--flinkform-theme-input-bg'] ), $t );

// Borderless fields.
$t = FieldStyles::control_tokens( [ 'border' => [ 'width' => '0' ] ] );
check( 'border 0 alone → dropped (field would vanish)', ! isset( $t['--flinkform-theme-input-border-width'] ), $t );
$t = FieldStyles::control_tokens( [ 'border' => [ 'style' => 'none' ] ] );
check( 'border none alone → dropped', ! isset( $t['--flinkform-theme-input-border-style'] ), $t );
$t = FieldStyles::control_tokens( [ 'border' => [ 'width' => '0' ], 'color' => [ 'background' => '#eee', 'text' => '#111' ] ] );
check( 'border 0 with filled background → kept, as 0px', ( $t['--flinkform-theme-input-border-width'] ?? '' ) === '0px', $t );
check( 'kept borderless field → error line token', ( $t['--flinkform-theme-input-error-width'] ?? '' ) === '1px' && ( $t['--flinkform-theme-input-error-style'] ?? '' ) === 'solid', $t );
$t = FieldStyles::control_tokens( [ 'border' => [ 'width' => '0' ], 'color' => [ 'background' => '#eee' ] ] );
check( 'border 0 with background but no text colour → dropped (fill goes on dark)', ! isset( $t['--flinkform-theme-input-border-width'] ), $t );
$t = FieldStyles::control_tokens( [ 'border' => [ 'width' => 0 ], 'shadow' => 'var:preset|shadow|natural' ] );
check( 'border 0 with shadow → kept', ( $t['--flinkform-theme-input-border-width'] ?? '' ) === '0px' && ( $t['--flinkform-theme-input-shadow'] ?? '' ) === 'var(--wp--preset--shadow--natural)', $t );
$t = FieldStyles::control_tokens( [ 'border' => [ 'width' => 2 ] ] );
check( 'integer width → px', ( $t['--flinkform-theme-input-border-width'] ?? '' ) === '2px', $t );

// Per-side / per-corner: unknown.
$t = FieldStyles::control_tokens( [ 'border' => [ 'top' => [ 'width' => '1px', 'color' => '#000' ], 'radius' => [ 'topLeft' => '4px' ] ] ] );
check( 'per-side border + per-corner radius → nothing', [] === $t, $t );

// Focus states that would hide the ring.
foreach ( [ [ 'style' => 'none' ], [ 'width' => '0' ], [ 'width' => 0, 'color' => '#000' ], [ 'color' => 'transparent' ] ] as $outline ) {
	$t = FieldStyles::control_tokens( [ ':focus' => [ 'outline' => $outline ] ] );
	check( 'invisible focus outline ignored: ' . json_encode( $outline ), ! isset( $t['--flinkform-theme-input-focus-outline'] ), $t );
}
$t = FieldStyles::control_tokens( [ ':focus' => [ 'outline' => [ 'color' => '#0a0' ] ] ] );
check( 'outline colour only → visible ring', ( $t['--flinkform-theme-input-focus-outline'] ?? '' ) === '2px solid #0a0', $t );
$t = FieldStyles::control_tokens( [ ':focus' => [ 'outline' => [ 'color' => '#0a0' ] ], ':focus-visible' => [ 'outline' => [ 'color' => '#00a' ] ] ] );
check( ':focus-visible wins over :focus', ( $t['--flinkform-theme-input-focus-outline'] ?? '' ) === '2px solid #00a', $t );

// Responsive states (7.2) are not the base.
$t = FieldStyles::control_tokens( [ '@mobile' => [ 'border' => [ 'radius' => '20px' ] ] ] );
check( '@mobile ignored', [] === $t, $t );

// Labels.
$l = FieldStyles::label_tokens( [ 'color' => [ 'text' => 'var:preset|color|contrast' ], 'typography' => [ 'fontWeight' => '500', 'fontSize' => '0.9rem', 'textTransform' => 'uppercase', 'letterSpacing' => '0.05em', 'fontFamily' => 'inherit' ] ] );
check( 'label colour', ( $l['--flinkform-theme-label-color'] ?? '' ) === 'var(--wp--preset--color--contrast)', $l );
check( 'label weight + size', ( $l['--flinkform-theme-label-font-weight'] ?? '' ) === '500' && ( $l['--flinkform-theme-label-font-size'] ?? '' ) === '0.9rem' );
check( 'label transform + spacing', ( $l['--flinkform-theme-label-text-transform'] ?? '' ) === 'uppercase' && ( $l['--flinkform-theme-label-letter-spacing'] ?? '' ) === '0.05em' );
check( 'label inherit skipped', ! isset( $l['--flinkform-theme-label-font-family'] ) );

// Full CSS.
$css = FieldStyles::css_from( $input, [ 'border' => [ 'radius' => '0' ] ], [ 'color' => [ 'text' => '#333' ], 'typography' => [ 'textTransform' => 'uppercase' ] ] );
check( 'input tokens on .flinkform-form', str_contains( $css, '.flinkform-form{--flinkform-theme-input-bg:' ), $css );
check( 'select override on the select', str_contains( $css, 'select.flinkform-field__input{--flinkform-theme-input-radius:0px}' ), $css );
check( 'filled fields → floating label clear of the notch', str_contains( $css, '--has-notch{--flinkform-notch-shift:-100%}' ), $css );
check( 'label declarations only for what is set', str_contains( $css, '.flinkform-field__label{text-transform:var(--flinkform-theme-label-text-transform)}' ), $css );
check( 'option/consent labels keep running-text case', str_contains( $css, '.flinkform-payment__product-option){text-transform:none;letter-spacing:normal}' ), $css );
check( 'option colour reset at (0,2,0)', str_contains( $css, '.flinkform-form.flinkform-form :where(' ), $css );
check( 'label colour reset on dark sections', str_contains( $css, '--on-dark{' ) && str_contains( $css, '--flinkform-theme-label-color:initial' ), $css );
check( 'border colour kept on dark when field has its own background', ! str_contains( $css, '--flinkform-theme-input-border-color:initial' ), $css );

$css = FieldStyles::css_from( [ 'border' => [ 'color' => '#ccc' ] ], [], [] );
check( 'border colour without own background → reset on dark', str_contains( $css, '.flinkform-form.flinkform-form--on-dark{--flinkform-theme-input-border-color:initial}' ), $css );

// Review cases (1.16.0).
$css = FieldStyles::css_from( [], [ 'border' => [ 'color' => '#ccc' ] ], [] );
check( 'select-only border colour → reset on the select itself on dark', str_contains( $css, '.flinkform-form.flinkform-form--on-dark select.flinkform-field__input{--flinkform-theme-input-border-color:initial}' ), $css );
foreach ( [ 'thin', 'medium', 'thick' ] as $kw ) {
	$t = FieldStyles::control_tokens( [ 'border' => [ 'width' => $kw ] ] );
	check( "keyword width $kw is not zero", ( $t['--flinkform-theme-input-border-width'] ?? '' ) === $kw, $t );
	$t = FieldStyles::control_tokens( [ ':focus' => [ 'outline' => [ 'width' => $kw, 'color' => '#00f' ] ] ] );
	check( "keyword outline $kw kept", ( $t['--flinkform-theme-input-focus-outline'] ?? '' ) === "$kw solid #00f", $t );
}
foreach ( [ '0', '0.0', '.0', 0, 0.0 ] as $z ) {
	$t = FieldStyles::control_tokens( [ 'border' => [ 'width' => $z, 'radius' => $z ], 'shadow' => '0 0 0 1px #ccc' ] );
	check( 'zero as length: ' . json_encode( $z ), ( $t['--flinkform-theme-input-border-width'] ?? '' ) === '0px' && ( $t['--flinkform-theme-input-radius'] ?? '' ) === '0px', $t );
}
$t = FieldStyles::control_tokens( [ 'typography' => [ 'fontSize' => 16, 'fontWeight' => 500 ] ] );
check( 'numeric font size → px, weight stays a number', ( $t['--flinkform-theme-input-font-size'] ?? '' ) === '16px' && ( $t['--flinkform-theme-input-font-weight'] ?? '' ) === '500', $t );
$l = FieldStyles::label_tokens( [ 'typography' => [ 'letterSpacing' => 1 ] ] );
check( 'numeric letter spacing → px', ( $l['--flinkform-theme-label-letter-spacing'] ?? '' ) === '1px', $l );

// Second review (1.16.0).
$css = FieldStyles::css_from( [], [ 'color' => [ 'background' => '#eee', 'text' => '#111' ] ], [] );
check( 'select fill reset under soft/underline/minimal', str_contains( $css, 'field-style-soft' ) && str_contains( $css, 'select.flinkform-field__input{--flinkform-theme-input-bg:initial;--flinkform-theme-input-color:initial}' ), $css );
$css = FieldStyles::css_from( [ 'color' => [ 'background' => '#fff', 'text' => '#111' ] ], [ 'color' => [ 'background' => '#eee' ] ], [] );
check( 'select bg + inherited text = pair, kept on dark', ! str_contains( $css, 'on-dark select' ), $css );
$css = FieldStyles::css_from( [], [ 'color' => [ 'background' => '#eee' ] ], [] );
check( 'select bg alone → both colours reset on dark', str_contains( $css, 'on-dark select.flinkform-field__input{--flinkform-theme-input-bg:initial}' ), $css );
$css = FieldStyles::css_from( [ 'border' => [ 'width' => '0' ], 'color' => [ 'background' => '#eee', 'text' => '#111' ] ], [ 'border' => [ 'width' => '3px' ] ], [] );
check( 'select own border keeps its width on error', str_contains( $css, '--flinkform-theme-input-error-width:initial' ), $css );
$t = FieldStyles::control_tokens( [ 'typography' => [ 'fontSize' => 'small' ] ] );
check( 'font-size keyword dropped', ! isset( $t['--flinkform-theme-input-font-size'] ), $t );
$t = FieldStyles::control_tokens( [ 'typography' => [ 'fontSize' => 'clamp(1rem, 2vw, 1.2rem)' ] ] );
check( 'font-size clamp kept', isset( $t['--flinkform-theme-input-font-size'] ), $t );

// Hostile values never reach the output.
$evil = [
	'red;}</style><script>alert(1)</script>',
	'url(https://evil.test/x.png)',
	"#fff\n}body{display:none",
	'expression(alert(1))',
	'red)(',
	'var(--x) /* c */',
	'image-set("x.png" 1x)',
];
foreach ( $evil as $v ) {
	$css = FieldStyles::css_from(
		[ 'border' => [ 'color' => $v, 'radius' => $v ], 'color' => [ 'background' => $v, 'text' => '#111' ], ':focus' => [ 'outline' => [ 'color' => $v ] ] ],
		[ 'border' => [ 'color' => $v ] ],
		[ 'color' => [ 'text' => $v ], 'typography' => [ 'fontFamily' => $v ] ]
	);
	check( 'hostile value dropped: ' . json_encode( $v ), ! str_contains( $css, 'script' ) && ! str_contains( $css, 'url(' ) && ! str_contains( $css, 'evil' ) && ! str_contains( $css, 'expression' ) && ! str_contains( $css, 'image-set' ) && ! str_contains( $css, '/*' ) && ! str_contains( $css, "\n" ), $css );
}

// Balanced output: every rule closes.
$css = FieldStyles::css_from( $input, $input, [ 'color' => [ 'text' => '#333' ], 'typography' => [ 'letterSpacing' => '1px' ] ] );
check( 'braces balanced', substr_count( $css, '{' ) === substr_count( $css, '}' ) && str_ends_with( $css, '}' ), $css );

echo ( $failed ? "FAILED: $failed, " : '' ) . "$passed passed\n";
exit( $failed ? 1 : 0 );
