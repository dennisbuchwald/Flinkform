<?php
/**
 * Theme form element styles → Flinkform field tokens.
 *
 * @package Flinkform
 */

declare(strict_types=1);

namespace Flinkform\Theme;

defined( 'ABSPATH' ) || exit;

/**
 * Makes the fields look like the theme's own form fields.
 *
 * theme.json describes text inputs and selects since WordPress 6.9
 * (`styles.elements.textInput` / `styles.elements.select`), WordPress 7.2
 * added labels (`styles.elements.label`), focus states and a Site Editor
 * panel for all three. WordPress prints those rules with zero specificity,
 * and the field rules in style.scss deliberately outrank every theme input
 * selector (classic themes style inputs with rules Flinkform has to beat),
 * so without this class a theme's field design never reached the form.
 *
 * Same approach as ButtonStyles: read the merged value (theme + Site
 * Editor), turn what the theme describes into `--flinkform-theme-*`
 * custom properties, and let style.scss put them at the bottom of each
 * fallback chain. WordPress ships no default for these three elements,
 * so every value present was set by the theme or the user.
 *
 * Deliberately not taken over:
 * - A text colour without a background (or the other way round). The
 *   pair is what keeps text readable; on a dark section a lone dark text
 *   colour vanishes.
 * - Per-side borders and per-corner radii: unknown, our default stays.
 * - A zero border with nothing else that outlines the field: the field
 *   would disappear.
 * - A focus state without a visible outline: the focus ring is an
 *   accessibility guarantee.
 * - `:required`, `:user-valid`, `:user-invalid`: Flinkform has its own
 *   validation and error styling.
 */
final class FieldStyles {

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
		if ( ! wp_style_is( ButtonStyles::STYLE_HANDLE, 'registered' ) ) {
			return;
		}
		$this->attached = true;

		$css = self::css();
		if ( '' !== $css ) {
			wp_add_inline_style( ButtonStyles::STYLE_HANDLE, $css );
		}
	}

	/**
	 * The CSS for everything the theme describes, or ''.
	 *
	 * @return string
	 */
	public static function css(): string {
		return self::css_from(
			ButtonStyles::global_style( [ 'elements', 'textInput' ] ),
			ButtonStyles::global_style( [ 'elements', 'select' ] ),
			ButtonStyles::global_style( [ 'elements', 'label' ] )
		);
	}

	/**
	 * Pure mapping from the three merged element styles to CSS. Public for tests.
	 *
	 * @param array<string, mixed> $input  Merged `styles.elements.textInput`.
	 * @param array<string, mixed> $select Merged `styles.elements.select`.
	 * @param array<string, mixed> $label  Merged `styles.elements.label`.
	 * @return string
	 */
	public static function css_from( array $input, array $select, array $label ): string {
		$css = '';

		// Selects inherit the text input tokens from the form wrapper; what
		// the theme says about selects specifically is set on the select
		// itself and wins there.
		$targets = [
			'.flinkform-form'                                         => [ '.flinkform-form.flinkform-form--on-dark', self::control_tokens( $input ) ],
			'.flinkform-form.flinkform-form select.flinkform-field__input' => [ '.flinkform-form.flinkform-form--on-dark select.flinkform-field__input', self::control_tokens( $select ) ],
		];
		$dark   = '';
		$fill   = false;
		$inputs = $targets['.flinkform-form'][1];
		foreach ( $targets as $selector => [ $dark_selector, $tokens ] ) {
			if ( ! $tokens ) {
				continue;
			}
			$own = $tokens;
			if ( '.flinkform-form' !== $selector ) {
				// A select border of its own keeps its width on error.
				if ( isset( $tokens['--flinkform-theme-input-border-width'] ) && ! isset( $tokens['--flinkform-theme-input-error-width'] ) ) {
					$tokens['--flinkform-theme-input-error-width'] = 'initial';
					$tokens['--flinkform-theme-input-error-style'] = 'initial';
				}
				// What the select really shows: its own values over the
				// ones it inherits from the text input style.
				$own = $tokens + $inputs;
			}
			$css .= $selector . '{' . self::declarations( $tokens ) . '}';
			$fill = $fill || isset( $tokens['--flinkform-theme-input-bg'] );

			// Soft, underline and minimal draw no theme fill. The form-level
			// reset cannot reach a value set on the select itself.
			if ( '.flinkform-form' !== $selector && ( isset( $tokens['--flinkform-theme-input-bg'] ) || isset( $tokens['--flinkform-theme-input-color'] ) ) ) {
				$css .= ':is(.flinkform-form--field-style-soft,.flinkform-form--field-style-underline,.flinkform-form--field-style-minimal).flinkform-form.flinkform-form select.flinkform-field__input{--flinkform-theme-input-bg:initial;--flinkform-theme-input-color:initial}';
			}

			// Colours picked against the theme's page colour, not against a
			// background of the field's own: a lone background or text
			// colour, or a border/focus colour on an unfilled field. On a
			// dark section they can vanish, so there they go back to
			// Flinkform's look, which follows the text colour. Printed for
			// each target, because a value set on the select itself would
			// beat a reset it only inherits.
			$reset = [];
			$self_contained = self::is_pair( $own );
			foreach ( [ '--flinkform-theme-input-bg', '--flinkform-theme-input-color', '--flinkform-theme-input-border-color', '--flinkform-theme-input-focus-border-color' ] as $property ) {
				if ( isset( $own[ $property ] ) && ! $self_contained ) {
					$reset[ $property ] = 'initial';
				}
			}
			if ( $reset ) {
				$dark .= $dark_selector . '{' . self::declarations( $reset ) . '}';
			}
		}

		// Floating labels cut a notch in the border with the PAGE colour.
		// On a filled field that paints a page-coloured patch over the
		// fill, so there the lifted label sits clear of the line instead.
		if ( $fill ) {
			$css .= '.flinkform-form.flinkform-form--labels-floating.flinkform-form--has-notch{--flinkform-notch-shift:-100%}';
		}

		$label_tokens = self::label_tokens( $label );
		if ( $label_tokens ) {
			$css .= '.flinkform-form{' . self::declarations( $label_tokens ) . '}';

			// Font family, line height, letter spacing and text transform as
			// real declarations, only when set: as var() fallbacks they
			// would always apply and override what a classic theme gives its
			// labels. WordPress already applies them to <label>; this
			// carries them to the group legends too.
			$extra = [];
			foreach ( [ 'font-family', 'line-height', 'letter-spacing', 'text-transform' ] as $property ) {
				if ( isset( $label_tokens[ '--flinkform-theme-label-' . $property ] ) ) {
					$extra[] = $property . ':var(--flinkform-theme-label-' . $property . ')';
				}
			}
			if ( $extra ) {
				$css .= '.flinkform-form.flinkform-form .flinkform-field__label{' . implode( ';', $extra ) . '}';
			}

			// WordPress prints the label style for every <label>, so it also
			// reached option rows, the consent text and toggles: a theme
			// with uppercase field labels turned the whole privacy sentence
			// into capitals. Those are running text, not field labels. The
			// colour reset sits in :where() so the help/consent colour from
			// the Style panel still wins.
			$running = '.flinkform-field__option,.flinkform-field__toggle-label,.flinkform-form__spam-label,.flinkform-payment__product-option';
			$css    .= '.flinkform-form.flinkform-form :is(' . $running . '){text-transform:none;letter-spacing:normal}';
			// (0,2,0): above WordPress' `:root :where(label)` (0,1,0) whatever
			// the stylesheet order, below the consent colour rule (0,4,0).
			$css .= '.flinkform-form.flinkform-form :where(' . $running . '){color:inherit}';

			// The label sits on the page, not in a field, so a theme label
			// colour has the same dark-section problem.
			if ( isset( $label_tokens['--flinkform-theme-label-color'] ) ) {
				$dark .= '.flinkform-form.flinkform-form--on-dark{--flinkform-theme-label-color:initial}';
			}
		}

		return $css . $dark;
	}

	/**
	 * Tokens for a text input or select style.
	 *
	 * @param array<string, mixed> $style Merged element style.
	 * @return array<string, string>
	 */
	public static function control_tokens( array $style ): array {
		$focus = self::focus_state( $style );
		$base  = ButtonStyles::base_state( $style );

		$tokens = [];

		// Background and text colour. Together they make a self-contained
		// field that reads anywhere. Alone (the Site Editor lets you set
		// just one) they still apply, but css_from() drops them again on
		// dark sections.
		$background = ButtonStyles::value( $base, [ 'color', 'background' ] );
		$text       = ButtonStyles::value( $base, [ 'color', 'text' ] );
		$gradient   = ButtonStyles::dig( $base, [ 'color', 'gradient' ] );
		$gradient   = is_string( $gradient ) ? trim( $gradient ) : '';
		if ( '' !== $background && '' === $gradient && ! ButtonStyles::is_see_through( $background ) ) {
			$tokens['--flinkform-theme-input-bg'] = $background;
		}
		if ( '' !== $text && ! ButtonStyles::is_see_through( $text ) ) {
			$tokens['--flinkform-theme-input-color'] = $text;
		}

		$border_color = ButtonStyles::value( $base, [ 'border', 'color' ] );
		$border_style = ButtonStyles::value( $base, [ 'border', 'style' ] );
		$border_width = self::length( ButtonStyles::dig( $base, [ 'border', 'width' ] ) );
		if ( '' !== $border_color ) {
			$tokens['--flinkform-theme-input-border-color'] = $border_color;
		}
		if ( '' !== $border_style ) {
			$tokens['--flinkform-theme-input-border-style'] = $border_style;
		}

		$shadow = ButtonStyles::value( $base, [ 'shadow' ] );
		if ( '' !== $shadow && 'none' !== strtolower( $shadow ) ) {
			$tokens['--flinkform-theme-input-shadow'] = $shadow;
		}

		// A borderless field is only a field if something else outlines it.
		$borderless = '' !== $border_width && self::is_zero( $border_width )
			|| 'none' === strtolower( $border_style ) || 'hidden' === strtolower( $border_style );
		if ( $borderless && ! self::is_pair( $tokens ) && ! isset( $tokens['--flinkform-theme-input-shadow'] ) ) {
			unset( $tokens['--flinkform-theme-input-border-style'] );
			$border_width = '';
		} elseif ( $borderless ) {
			// Kept: an invalid field still needs a line to turn red.
			$tokens['--flinkform-theme-input-error-width'] = '1px';
			$tokens['--flinkform-theme-input-error-style'] = 'solid';
		}
		if ( '' !== $border_width ) {
			$tokens['--flinkform-theme-input-border-width'] = $border_width;
		}

		$radius = self::length( ButtonStyles::dig( $base, [ 'border', 'radius' ] ) );
		if ( '' !== $radius ) {
			$tokens['--flinkform-theme-input-radius'] = $radius;
		}

		$padding = ButtonStyles::padding( $base );
		if ( '' !== $padding ) {
			$tokens['--flinkform-theme-input-padding'] = $padding;
		}

		$tokens += self::typography(
			$base,
			[
				'fontFamily' => '--flinkform-theme-input-font-family',
				'fontSize'   => '--flinkform-theme-input-font-size',
				'fontWeight' => '--flinkform-theme-input-font-weight',
				'lineHeight' => '--flinkform-theme-input-line-height',
			]
		);
		// A theme that sizes its fields with padding sizes them around the
		// browser's own line height: inputs do not inherit the body's.
		// With our 1.5 on top, the form's fields came out a few pixels
		// taller than the theme's search field next to them.
		if ( isset( $tokens['--flinkform-theme-input-padding'] ) && ! isset( $tokens['--flinkform-theme-input-line-height'] ) ) {
			$tokens['--flinkform-theme-input-line-height'] = 'normal';
		}

		if ( $focus ) {
			$focus_border = ButtonStyles::value( $focus, [ 'border', 'color' ] );
			if ( '' !== $focus_border ) {
				$tokens['--flinkform-theme-input-focus-border-color'] = $focus_border;
			}
			$focus_shadow = ButtonStyles::value( $focus, [ 'shadow' ] );
			if ( '' !== $focus_shadow ) {
				$tokens['--flinkform-theme-input-focus-shadow'] = $focus_shadow;
			}
			$outline = self::outline( $focus );
			if ( '' !== $outline ) {
				$tokens['--flinkform-theme-input-focus-outline'] = $outline;
				$offset = self::length( ButtonStyles::dig( $focus, [ 'outline', 'offset' ] ) );
				if ( '' !== $offset ) {
					$tokens['--flinkform-theme-input-focus-outline-offset'] = $offset;
				}
			}
		}

		return $tokens;
	}

	/**
	 * Tokens for the label style.
	 *
	 * @param array<string, mixed> $style Merged `styles.elements.label`.
	 * @return array<string, string>
	 */
	public static function label_tokens( array $style ): array {
		$base   = ButtonStyles::base_state( $style );
		$tokens = [];

		$color = ButtonStyles::value( $base, [ 'color', 'text' ] );
		if ( '' !== $color && ! ButtonStyles::is_see_through( $color ) ) {
			$tokens['--flinkform-theme-label-color'] = $color;
		}

		$tokens += self::typography(
			$base,
			[
				'fontFamily'    => '--flinkform-theme-label-font-family',
				'fontSize'      => '--flinkform-theme-label-font-size',
				'fontWeight'    => '--flinkform-theme-label-font-weight',
				'lineHeight'    => '--flinkform-theme-label-line-height',
				'letterSpacing' => '--flinkform-theme-label-letter-spacing',
				'textTransform' => '--flinkform-theme-label-text-transform',
			]
		);

		return $tokens;
	}

	/**
	 * Typography values as tokens. Sizes given as bare numbers become px
	 * (theme.json allows that; `font-size:16` is not CSS).
	 *
	 * @param array<string, mixed>  $style Base style.
	 * @param array<string, string> $map   theme.json key => token name.
	 * @return array<string, string>
	 */
	private static function typography( array $style, array $map ): array {
		$tokens = [];
		foreach ( $map as $key => $property ) {
			$raw   = ButtonStyles::dig( $style, [ 'typography', $key ] );
			$value = in_array( $key, [ 'fontSize', 'letterSpacing' ], true )
				? self::length( $raw )
				: ButtonStyles::value( $style, [ 'typography', $key ] );
			// Font sizes only as lengths or functions: a keyword like
			// `small` would break max(16px, …), the touch anti-zoom floor.
			if ( 'fontSize' === $key && '' !== $value && ! preg_match( '/^(?:[\d.]|(?:var|calc|clamp|min|max)\()/i', $value ) ) {
				$value = '';
			}
			if ( '' !== $value ) {
				$tokens[ $property ] = $value;
			}
		}
		return $tokens;
	}

	/**
	 * Whether the tokens hold a background AND a text colour.
	 *
	 * @param array<string, string> $tokens Tokens.
	 * @return bool
	 */
	private static function is_pair( array $tokens ): bool {
		return isset( $tokens['--flinkform-theme-input-bg'], $tokens['--flinkform-theme-input-color'] );
	}

	/**
	 * The focus state the theme describes, `:focus-visible` over `:focus`.
	 *
	 * @param array<string, mixed> $style Merged element style.
	 * @return array<string, mixed>
	 */
	private static function focus_state( array $style ): array {
		$focus = [];
		foreach ( [ ':focus', ':focus-visible' ] as $state ) {
			if ( isset( $style[ $state ] ) && is_array( $style[ $state ] ) ) {
				$focus = array_replace_recursive( $focus, $style[ $state ] );
			}
		}
		return $focus;
	}

	/**
	 * Outline shorthand for a focus state, or '' when it would hide the ring.
	 *
	 * @param array<string, mixed> $focus Focus state style.
	 * @return string
	 */
	private static function outline( array $focus ): string {
		$style = ButtonStyles::value( $focus, [ 'outline', 'style' ] );
		$color = ButtonStyles::value( $focus, [ 'outline', 'color' ] );
		$width = self::length( ButtonStyles::dig( $focus, [ 'outline', 'width' ] ) );
		if ( '' === $style && '' === $color && '' === $width ) {
			return '';
		}
		if ( in_array( strtolower( $style ), [ 'none', 'hidden' ], true ) || ( '' !== $width && self::is_zero( $width ) ) ) {
			return '';
		}
		if ( '' !== $color && ButtonStyles::is_see_through( $color ) ) {
			return '';
		}
		// A theme that names only a colour still means a visible ring.
		return implode(
			' ',
			[
				'' !== $width ? $width : '2px',
				'' !== $style ? $style : 'solid',
				'' !== $color ? $color : 'currentColor',
			]
		);
	}

	/**
	 * A single length; numbers become px. Per-side objects give ''.
	 *
	 * @param mixed $raw Value from theme.json.
	 * @return string
	 */
	private static function length( $raw ): string {
		if ( is_int( $raw ) || is_float( $raw ) ) {
			// Always with a unit: a bare 0 is a <number>, and inside calc()
			// or max() next to a length that makes the whole value invalid.
			return 0.0 === (float) $raw ? '0px' : $raw . 'px';
		}
		if ( ! is_string( $raw ) ) {
			return '';
		}
		$raw = trim( $raw );
		if ( '' === $raw || 'inherit' === strtolower( $raw ) ) {
			return '';
		}
		if ( preg_match( '/^(?:0+(?:\.0*)?|\.0+)$/', $raw ) ) {
			return '0px';
		}
		return ButtonStyles::clean( $raw );
	}

	/**
	 * Whether a length is zero.
	 *
	 * @param string $length CSS length.
	 * @return bool
	 */
	private static function is_zero( string $length ): bool {
		// A digit is required: `thin`, `medium` and `thick` are not zero.
		return (bool) preg_match( '/^(?:0+(?:\.0*)?|\.0+)(?:[a-z%]+)?$/i', trim( $length ) );
	}

	/**
	 * Property => value pairs as one declaration block.
	 *
	 * @param array<string, string> $tokens Tokens.
	 * @return string
	 */
	private static function declarations( array $tokens ): string {
		$out = [];
		foreach ( $tokens as $property => $value ) {
			$out[] = $property . ':' . $value;
		}
		return implode( ';', $out );
	}
}
