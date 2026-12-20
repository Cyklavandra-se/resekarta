<?php
/**
 * All contact with WPML goes through this class, so that it can be replaced in tests
 * (Languages::set_instance()) and so that the plugin works without WPML (Swedish only).
 *
 * @package CV_Resekarta
 */

namespace CV_Resekarta;

defined( 'ABSPATH' ) || exit;

class Languages {

	/** @var Languages|null */
	private static $instance = null;

	/** @var array|null */
	private $active_cache = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/** Replace the implementation (tests). Pass null to restore the default. */
	public static function set_instance( $instance ) {
		self::$instance = $instance;
	}

	public function has_wpml() {
		return defined( 'ICL_SITEPRESS_VERSION' ) || has_filter( 'wpml_active_languages' );
	}

	/**
	 * Active languages, default language first – hidden WPML languages included.
	 *
	 * WPML's wpml_active_languages leaves out hidden languages unless the current user has
	 * chosen to see them, so the result would depend on who happens to trigger a map build
	 * (Pär in the admin, or WP-Cron with no user). WPML's own list of active languages
	 * (SitePress::get_active_languages) has them all; hidden() says which are hidden.
	 *
	 * @return array code => array( 'code' => , 'name' => native name )
	 */
	public function active() {
		if ( null !== $this->active_cache ) {
			return $this->active_cache;
		}
		$default = $this->default_code();
		$out     = array();
		$lists   = array( apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0, 'orderby' => 'id' ) ) );
		$sp      = isset( $GLOBALS['sitepress'] ) ? $GLOBALS['sitepress'] : null;
		if ( is_object( $sp ) && method_exists( $sp, 'get_active_languages' ) ) {
			array_unshift( $lists, $sp->get_active_languages() ); // Ordered by id, like the filter.
		}
		foreach ( $lists as $langs ) {
			if ( ! is_array( $langs ) ) {
				continue;
			}
			foreach ( $langs as $code => $l ) {
				$code = is_array( $l ) && isset( $l['code'] ) ? (string) $l['code'] : (string) $code;
				if ( '' === $code || isset( $out[ $code ] ) ) {
					continue;
				}
				$out[ $code ] = array(
					'code' => $code,
					'name' => is_array( $l ) && ! empty( $l['native_name'] ) ? $l['native_name'] : $code,
				);
			}
		}
		if ( ! isset( $out[ $default ] ) ) {
			$out[ $default ] = array( 'code' => $default, 'name' => 'Svenska' );
		}
		// Default language first.
		$first             = array( $default => $out[ $default ] );
		$this->active_cache = $first + $out;
		return $this->active_cache;
	}

	/**
	 * WPML codes of active languages that are hidden (WPML → Languages → Hidden languages).
	 * They get map data, but are not offered in the map's language picker.
	 *
	 * @return string[]
	 */
	public function hidden() {
		$hidden = apply_filters( 'wpml_setting', null, 'hidden_languages' );
		if ( ! is_array( $hidden ) ) {
			$sp     = isset( $GLOBALS['sitepress'] ) ? $GLOBALS['sitepress'] : null;
			$hidden = is_object( $sp ) && method_exists( $sp, 'get_setting' ) ? $sp->get_setting( 'hidden_languages', array() ) : array();
		}
		$hidden = is_array( $hidden ) ? array_map( 'strval', $hidden ) : array();
		return array_values( array_diff( array_intersect( $hidden, $this->codes() ), array( $this->default_code() ) ) );
	}

	/** Codes of active languages, default first. */
	public function codes() {
		return array_keys( $this->active() );
	}

	public function default_code() {
		$code = apply_filters( 'wpml_default_language', null );
		return $code ? (string) $code : 'sv';
	}

	public function current_code() {
		$code = apply_filters( 'wpml_current_language', null );
		return $code ? (string) $code : $this->default_code();
	}

	/**
	 * ID of the page translated to $lang, or 0 when there is no translation.
	 */
	public function translation_id( $post_id, $lang ) {
		if ( ! $this->has_wpml() ) {
			return $lang === $this->default_code() ? (int) $post_id : 0;
		}
		$id = apply_filters( 'wpml_object_id', (int) $post_id, 'page', false, $lang );
		return $id ? (int) $id : 0;
	}

	/** ID of the original (default language) page for any page ID. */
	public function original_id( $post_id ) {
		if ( ! $this->has_wpml() ) {
			return (int) $post_id;
		}
		$id = apply_filters( 'wpml_object_id', (int) $post_id, 'page', true, $this->default_code() );
		return $id ? (int) $id : (int) $post_id;
	}

	/** Language code of a page, or '' if unknown. */
	public function language_of( $post_id ) {
		if ( ! $this->has_wpml() ) {
			return $this->default_code();
		}
		$details = apply_filters( 'wpml_post_language_details', null, (int) $post_id );
		return is_array( $details ) && ! empty( $details['language_code'] ) ? (string) $details['language_code'] : '';
	}

	/** True if the page is in the default (Swedish) language. */
	public function is_original( $post_id ) {
		$lang = $this->language_of( $post_id );
		return '' === $lang || $lang === $this->default_code();
	}

	/**
	 * Language code used in the map's file names and texts. WPML may use "nb" for Norwegian;
	 * the map and the existing files use "no".
	 */
	public static function map_code( $code ) {
		$code = strtolower( (string) $code );
		if ( in_array( $code, array( 'nb', 'nn', 'no', 'nb-no' ), true ) ) {
			return 'no';
		}
		return preg_replace( '/[^a-z0-9_-]/', '', $code );
	}
}
