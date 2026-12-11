<?php
/**
 * Theme button styles → Flinkform design tokens.
 *
 * @package Flinkform
 */

declare(strict_types=1);

namespace Flinkform\Theme;

defined( 'ABSPATH' ) || exit;

/**
 * Makes the submit button look like the theme's own buttons.
 *
 * Until 1.15.2 the stylesheet only knew one theme.json colour by name,
 * `primary`. Most themes call their accent something else (`contrast`,
 * `accent-1`, `main`, ...), so on Twenty Twenty-Five and most other block
 * themes the button stayed the hard-coded near-black. Block themes do
 * describe their button completely, though, in `styles.elements.button`:
 * colours, radius, padding and type. WordPress merges that with the
 * user's Site Editor changes, so reading the merged value is reading
 * exactly what the theme's own buttons use, whatever the palette is called.
 *
 * Classic themes (GeneratePress, Astra, Kadence, ...) have no such entry.
 * WordPress then answers with its own core defaults, which describe no
 * theme at all, so every value equal to the core default is ignored here.
 * Those themes are handled in style.scss by a fallback chain over the
 * palette names they register instead.
 *
 * Output is a handful of `--flinkform-theme-*` custom properties on
 * `.flinkform-form`, attached to the block's stylesheet so it only prints
 * on pages that have a form (and in the editor). They sit at the bottom
 * of every fallback chain the Style panel uses, so anything set per form
 * still wins.
 */
final class ButtonStyles {

	/** Handle WordPress derives from block.json for the form block's `style`. */
	public const STYLE_HANDLE = 'flinkform-form-style';

	/** Longest value we accept from theme.json. Real values are far shorter. */
	private const MAX_LENGTH = 200;

	/** CSS functions a value may use. */
	private const FUNCTIONS = [ 'var', 'calc', 'clamp', 'min', 'max', 'color-mix', 'rgb', 'rgba', 'hsl', 'hsla', 'hwb', 'lab', 'lch', 'oklab', 'oklch', 'color' ];

	/** @var bool */
	private bool $attached = false;

	/**
	 * Hook into both the front end and the editor iframe.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', [ $this, 'attach' ], 20 );
		add_action( 'enqueue_block_assets', [ $this, 'attach' ], 20 );
	}

	/**
	 * Attach the tokens to the block stylesheet, once per request.
	 *
	 * @return void
	 */
	public function attach(): void {
		if ( $this->attached ) {
			return;
		}
		if ( ! wp_style_is( self::STYLE_HANDLE, 'registered' ) ) {
			return;
		}
		$this->attached = true;

		$css = self::css();
		if ( '' !== $css ) {
			wp_add_inline_style( self::STYLE_HANDLE, $css );
		}
	}

	/**
	 * The CSS rule with all tokens the theme provides, or '' for none.
	 *
	 * @return string
	 */
	public static function css(): string {
		$tokens       = self::tokens();
		$declarations = [];
		foreach ( $tokens as $property => $value ) {
			$declarations[] = $property . ':' . $value;
		}
		if ( ! $declarations ) {
			return '';
		}
		$css = '.flinkform-form{' . implode( ';', $declarations ) . '}';

		// Letter spacing and text transform are printed as real declarations
		// and only when the theme sets them. As var() fallbacks in the
		// stylesheet they would always apply and override what a classic
		// theme gives its `button` elements.
		$submit = [];
		foreach ( [ 'letter-spacing', 'text-transform' ] as $property ) {
			if ( isset( $tokens[ '--flinkform-theme-button-' . $property ] ) ) {
				$submit[] = $property . ':var(--flinkform-theme-button-' . $property . ')';
			}
		}
		if ( $submit ) {
			$css .= '.flinkform-form.flinkform-form .flinkform-form__submit{' . implode( ';', $submit ) . '}';
		}
		return $css;
	}

	/**
	 * Custom property => value for everything the theme describes.
	 *
	 * @return array<string, string>
	 */
	public static function tokens(): array {
		if ( ! function_exists( 'wp_get_global_styles' ) ) {
			return [];
		}

		$button = self::global_style( [ 'elements', 'button' ] );
		if ( ! $button ) {
			return [];
		}

		$core = [];
		if ( class_exists( '\WP_Theme_JSON_Resolver' ) ) {
			$raw  = \WP_Theme_JSON_Resolver::get_core_data()->get_raw_data();
			$core = $raw['styles']['elements']['button'] ?? [];
			$core = is_array( $core ) ? $core : [];
		}

		// Themes may style the button block instead of the button element.
		$block = self::global_style( [ 'blocks', 'core/button' ] );

		return self::tokens_from( $button, $core, $block );
	}

	/**
	 * One branch of the merged global styles, or [] when the theme has none.
	 *
	 * Not `wp_get_global_styles( $path )`: for a path that does not exist
	 * it returns the WHOLE styles tree (its default is the tree itself), so
	 * a theme without a button block style handed us the page's root
	 * padding and typography as if they were the button's.
	 *
	 * @internal Shared with FieldStyles.
	 * @param string[] $path Keys below `styles`.
	 * @return array<string, mixed>
	 */
	public static function global_style( array $path ): array {
		if ( ! function_exists( 'wp_get_global_styles' ) ) {
			return [];
		}
		// One merge per request: button and field styles read five branches.
		static $styles = null;
		if ( null === $styles ) {
			$styles = wp_get_global_styles();
			$styles = is_array( $styles ) ? $styles : [];
		}
		$branch = self::dig( $styles, $path );
		return is_array( $branch ) ? $branch : [];
	}

	/**
	 * Pure mapping from a merged button style to tokens. Public for tests.
	 *
	 * @param array<string, mixed> $button Merged `styles.elements.button`.
	 * @param array<string, mixed> $core   WordPress' own default for the same entry.
	 * @param array<string, mixed> $block  Merged `styles.blocks.core/button`.
	 * @return array<string, string>
	 */
	public static function tokens_from( array $button, array $core, array $block = [] ): array {
		// Only the base state counts. A theme that styles nothing but
		// `:hover` has not described its button.
		$button = self::base_state( $button );
		$core   = self::base_state( $core );
		$block  = self::base_state( $block );

		// Classic themes: WordPress reports its own default, which describes
		// no real button on the page. Nothing to take over.
		if ( ! self::differs( $button, $core ) ) {
			return [];
		}

		// From here on the theme describes its button, and the values it
		// left at WordPress' default are still what its buttons render
		// with (Twenty Twenty-Three keeps core's padding, for example), so
		// every value counts, not only the ones the theme changed.
		$tokens = [];

		$background = self::value( $button, [ 'color', 'background' ] );
		$text       = self::value( $button, [ 'color', 'text' ] );

		// The two colours belong together: a theme's text colour was picked
		// for the theme's background. Taking one without the other is how
		// white-on-yellow happens, so both or neither. Not taken either:
		// a gradient button (the merged data still holds core's grey as
		// background), a see-through background, or an outline button with
		// a border. Primary also drives focus rings, checkboxes and the
		// progress bar, which would vanish with those.
		$gradient = self::dig( $button, [ 'color', 'gradient' ] );
		$gradient = is_string( $gradient ) ? trim( $gradient ) : '';
		$border   = self::value( $button, [ 'border', 'width' ] );
		$outlined = '' !== $border && ! preg_match( '/^0+(\.0+)?([a-z%]+)?$/i', $border );
		if ( '' !== $background && '' !== $text && '' === $gradient && ! $outlined && ! self::is_see_through( $background ) ) {
			$tokens['--flinkform-theme-primary']    = $background;
			$tokens['--flinkform-theme-on-primary'] = $text;
		}

		// The element radius first, then one set on the button block. With
		// neither, the theme's buttons render with the core button block's
		// own CSS, which is fully rounded (9999px): what Twenty Twenty-Five's
		// buttons look like. `false` or per-corner values mean "unknown",
		// and unknown keeps our default.
		$radius = self::value( $button, [ 'border', 'radius' ] );
		if ( '' === $radius && null === self::dig( $button, [ 'border', 'radius' ] ) ) {
			$radius = self::value( $block, [ 'border', 'radius' ] );
			if ( '' === $radius && null === self::dig( $block, [ 'border', 'radius' ] ) ) {
				$radius = '9999px';
			}
		}
		if ( '' !== $radius ) {
			$tokens['--flinkform-theme-button-radius'] = $radius;
			// A pill button is a button decision. Fields with a 9999px
			// radius turn into capsules and textareas into blobs, so only
			// moderate radii carry over to the inputs.
			if ( ! self::is_pill( $radius ) ) {
				$tokens['--flinkform-theme-radius'] = $radius;
			}
		}

		$padding = self::padding( $button );
		if ( '' !== $padding ) {
			$tokens['--flinkform-theme-button-padding'] = $padding;
		}

		$type = [
			'fontFamily'    => '--flinkform-theme-button-font-family',
			'fontSize'      => '--flinkform-theme-button-font-size',
			'fontWeight'    => '--flinkform-theme-button-font-weight',
			'letterSpacing' => '--flinkform-theme-button-letter-spacing',
			'textTransform' => '--flinkform-theme-button-text-transform',
		];
		foreach ( $type as $key => $property ) {
			$value = self::value( $button, [ 'typography', $key ] );
			if ( '' !== $value ) {
				$tokens[ $property ] = $value;
			}
		}

		return $tokens;
	}

	/**
	 * Drop pseudo-state entries (`:hover`, `:focus`, ...) and responsive
	 * states (`@mobile`, `@tablet`, WordPress 7.2).
	 *
	 * @internal Shared with FieldStyles.
	 * @param array<string, mixed> $style Style array.
	 * @return array<string, mixed>
	 */
	public static function base_state( array $style ): array {
		foreach ( array_keys( $style ) as $key ) {
			if ( is_string( $key ) && ( str_starts_with( $key, ':' ) || str_starts_with( $key, '@' ) ) ) {
				unset( $style[ $key ] );
			}
		}
		return $style;
	}

	/**
	 * Whether a background shows the page through it.
	 *
	 * @param string $color CSS colour.
	 * @return bool
	 */
	public static function is_see_through( string $color ): bool {
		$color = strtolower( trim( $color ) );
		if ( in_array( $color, [ 'transparent', 'none', 'currentcolor', 'initial', 'unset', 'revert' ], true ) ) {
			return true;
		}
		// #rgba / #rrggbbaa with alpha 0.
		if ( preg_match( '/^#([0-9a-f]{3}0|[0-9a-f]{6}00)$/', $color ) ) {
			return true;
		}
		// rgba(…, 0) / hsla(…, 0) / rgb(… / 0).
		if ( preg_match( '/^(rgba?|hsla?)\(.*[,\/]\s*0*(\.0+)?%?\s*\)$/', $color ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Whether the merged button style says anything WordPress' default does
	 * not. `false` and empty values (Kadence, Blocksy report those) count
	 * as "nothing said".
	 *
	 * @param mixed $button Merged style (or a branch of it).
	 * @param mixed $core   Core default (same branch).
	 * @return bool
	 */
	private static function differs( $button, $core ): bool {
		if ( is_array( $button ) ) {
			foreach ( $button as $key => $value ) {
				if ( self::differs( $value, is_array( $core ) && array_key_exists( $key, $core ) ? $core[ $key ] : null ) ) {
					return true;
				}
			}
			return false;
		}
		if ( false === $button || null === $button || '' === $button ) {
			return false;
		}
		return ! is_scalar( $core ) || (string) $core !== (string) $button;
	}

	/**
	 * One cleaned value, or '' if unset or inherited.
	 *
	 * @internal Shared with FieldStyles.
	 * @param array<string, mixed> $button Merged style.
	 * @param string[]             $path   Keys.
	 * @return string
	 */
	public static function value( array $button, array $path ): string {
		$value = self::dig( $button, $path );
		if ( ! is_string( $value ) && ! is_int( $value ) && ! is_float( $value ) ) {
			return '';
		}
		$value = trim( (string) $value );
		if ( '' === $value || 'inherit' === strtolower( $value ) ) {
			return '';
		}
		return self::clean( $value );
	}

	/**
	 * Padding as one shorthand. Needs all four sides; a theme that sets only
	 * some of them gets our default rather than a lopsided button.
	 *
	 * @internal Shared with FieldStyles.
	 * @param array<string, mixed> $button Merged style.
	 * @return string
	 */
	public static function padding( array $button ): string {
		$padding = self::dig( $button, [ 'spacing', 'padding' ] );
		if ( is_string( $padding ) ) {
			return self::value( $button, [ 'spacing', 'padding' ] );
		}
		if ( ! is_array( $padding ) ) {
			return '';
		}

		$sides = [];
		foreach ( [ 'top', 'right', 'bottom', 'left' ] as $side ) {
			$raw   = $padding[ $side ] ?? null;
			if ( is_int( $raw ) || is_float( $raw ) ) {
				$raw = 0.0 === (float) $raw ? '0' : $raw . 'px';
			}
			$value = is_string( $raw ) ? self::clean( trim( $raw ) ) : '';
			if ( '' === $value ) {
				return '';
			}
			$sides[] = $value;
		}
		return implode( ' ', $sides );
	}

	/**
	 * Whether a radius reads as "fully rounded" rather than "softened".
	 *
	 * @param string $radius CSS length.
	 * @return bool
	 */
	public static function is_pill( string $radius ): bool {
		if ( ! preg_match( '/^(\d*\.?\d+)\s*(px|rem|em|%)?$/i', trim( $radius ), $m ) ) {
			// calc(), var() or several values: unknown, so not on fields.
			return true;
		}
		$number = (float) $m[1];
		$unit   = strtolower( $m[2] ?? 'px' );
		switch ( $unit ) {
			case 'rem':
			case 'em':
				return $number > 1.5;
			case '%':
				return $number >= 20;
			default:
				return $number > 24;
		}
	}

	/**
	 * Turn theme.json's preset shorthand into CSS and refuse anything that
	 * could break out of the declaration.
	 *
	 * The values come from the theme and from Global Styles, which every
	 * user with `edit_theme_options` can change. They are printed inside a
	 * <style> element, so the only thing that matters is that they cannot
	 * end the declaration, the rule or the element.
	 *
	 * @param string $value Raw value.
	 * @return string Safe value or ''.
	 */
	public static function clean( string $value ): string {
		$value = trim( $value );
		if ( '' === $value || strlen( $value ) > self::MAX_LENGTH ) {
			return '';
		}

		// "var:preset|color|contrast" → "var(--wp--preset--color--contrast)".
		if ( str_starts_with( $value, 'var:' ) ) {
			$parts = explode( '|', substr( $value, 4 ) );
			foreach ( $parts as $part ) {
				if ( ! preg_match( '/^[a-z0-9-]+$/i', $part ) ) {
					return '';
				}
			}
			// WordPress prints preset names in kebab case (theme-palette1 →
			// theme-palette-1), the shorthand keeps the original spelling.
			if ( function_exists( '_wp_to_kebab_case' ) ) {
				$parts = array_map( '_wp_to_kebab_case', $parts );
			}
			$value = 'var(--wp--' . implode( '--', $parts ) . ')';
		}

		if ( preg_match( '/[;{}<>\\\\@]|\/\*/', $value ) ) {
			return '';
		}
		// Spaces and tabs only: a line break inside a quoted string ends
		// the string early and the next quote swallows the rest.
		if ( ! preg_match( '/^[a-zA-Z0-9 \t#%(),.+*\/_"\'-]+$/', $value ) ) {
			return '';
		}
		// Only functions that compute a value. Anything that can load a
		// resource (url, image-set, src, element, ...) is out.
		if ( preg_match_all( '/([a-z-]+)\s*\(/i', $value, $functions ) ) {
			foreach ( $functions[1] as $function ) {
				if ( ! in_array( strtolower( $function ), self::FUNCTIONS, true ) ) {
					return '';
				}
			}
		}
		// Quotes must pair up, or the rest of the rule becomes a string.
		if ( 0 !== substr_count( $value, '"' ) % 2 || 0 !== substr_count( $value, "'" ) % 2 ) {
			return '';
		}
		// Parentheses must nest, not just add up: "red)(" would leave one
		// open and swallow the closing brace of the rule.
		$depth  = 0;
		$length = strlen( $value );
		for ( $i = 0; $i < $length; $i++ ) {
			if ( '(' === $value[ $i ] ) {
				++$depth;
			} elseif ( ')' === $value[ $i ] && --$depth < 0 ) {
				return '';
			}
		}
		if ( 0 !== $depth ) {
			return '';
		}

		return $value;
	}

	/**
	 * Nested array lookup.
	 *
	 * @internal Shared with FieldStyles.
	 * @param array<string, mixed> $data Array to read.
	 * @param string[]             $path Keys.
	 * @return mixed
	 */
	public static function dig( array $data, array $path ) {
		foreach ( $path as $key ) {
			if ( ! is_array( $data ) || ! array_key_exists( $key, $data ) ) {
				return null;
			}
			$data = $data[ $key ];
		}
		return $data;
	}
}
