<?php
/**
 * Dealer sheet compatibility (Godin "Master Dealers" / StorePoint exports).
 *
 * Enabled with the dealer_sheet_compat option. Normalizes mapped rows from a
 * dealer spreadsheet before they are imported or synced:
 * - comma-separated brand lists in tags become store categories (pipe separated);
 * - brand columns (Godin, Seagull, Norman, A&L, S&P…) are merged into categories;
 * - private columns (email, rep, customer number) are never imported;
 * - country aliases (CA → Canada, USA → United States) are normalized;
 * - website values without a scheme get https://, placeholders (N/A, "NO - …") are dropped;
 * - phone numbers are cleaned (non-breaking spaces, trailing "Ext.");
 * - identical duplicate rows are dropped, keeping the copy that lists brands.
 *
 * @package Oli_Store_Locator
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Dealer sheet compatibility.
 */
class Oli_SL_Dealer_Sheet {

	/**
	 * Whether dealer sheet compatibility is enabled.
	 *
	 * @return bool
	 */
	public static function enabled() {
		return oli_sl_is_enabled( oli_sl_get_option( 'dealer_sheet_compat', '0' ) );
	}

	/**
	 * Brand columns recognized by header (normalized key => display name).
	 *
	 * @return array
	 */
	public static function brand_columns() {
		$brands = array(
			'godin'         => 'Godin',
			'seagull'       => 'Seagull',
			'norman'        => 'Norman',
			'a l'           => 'Art & Lutherie',
			'art lutherie'  => 'Art & Lutherie',
			's p'           => 'Simon & Patrick',
			'simon patrick' => 'Simon & Patrick',
			'la patrie'     => 'La Patrie',
			'tric'          => 'TRIC',
		);

		/**
		 * Filter the brand columns recognized in dealer sheets.
		 *
		 * @param array $brands Normalized header => display name.
		 */
		return (array) apply_filters( 'oli_sl_dealer_brand_columns', $brands );
	}

	/**
	 * Canonical brand display name.
	 *
	 * @param string $brand Raw brand.
	 * @return string
	 */
	public static function canonical_brand( $brand ) {
		$brand = trim( (string) $brand, " \t\n\r\0\x0B,;" );
		if ( '' === $brand ) {
			return '';
		}
		$key   = Oli_SL_CSV_Parser::normalize_header_key( $brand );
		$known = self::brand_columns();
		if ( isset( $known[ $key ] ) ) {
			return $known[ $key ];
		}
		return $brand;
	}

	/**
	 * Split a brand list on pipes, commas or semicolons.
	 *
	 * @param string $value Raw list.
	 * @return array Canonical brand names, unique, in sheet order.
	 */
	public static function split_brands( $value ) {
		$parts = preg_split( '/[|,;]+/', (string) $value );
		$out   = array();
		foreach ( (array) $parts as $part ) {
			$brand = self::canonical_brand( $part );
			if ( '' !== $brand && ! in_array( $brand, $out, true ) ) {
				$out[] = $brand;
			}
		}
		return $out;
	}

	/**
	 * Normalize a country value.
	 *
	 * @param string $country Raw country.
	 * @return string
	 */
	public static function normalize_country( $country ) {
		$country = trim( (string) $country );
		$key     = strtolower( str_replace( array( '.', '-' ), array( '', ' ' ), $country ) );
		$key     = trim( preg_replace( '/\s+/', ' ', $key ) );
		$map     = array(
			'ca'                       => 'Canada',
			'can'                      => 'Canada',
			'canada'                   => 'Canada',
			'usa'                      => 'United States',
			'us'                       => 'United States',
			'u s'                      => 'United States',
			'u s a'                    => 'United States',
			'united states'            => 'United States',
			'unitedstates'             => 'United States',
			'united states of america' => 'United States',
		);
		return isset( $map[ $key ] ) ? $map[ $key ] : $country;
	}

	/**
	 * Normalize a website value.
	 *
	 * @param string $url Raw website.
	 * @return string URL with scheme, or empty string.
	 */
	public static function normalize_website( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return '';
		}
		$lower = strtolower( $url );
		if ( in_array( $lower, array( 'n/a', 'na', 'none', '-', '--', 'no' ), true ) || 0 === strpos( $lower, 'no ' ) || 0 === strpos( $lower, 'no-' ) ) {
			return '';
		}
		if ( ! preg_match( '#^https?://#i', $url ) ) {
			if ( ! preg_match( '/^[a-z0-9.-]+\.[a-z]{2,}(\/.*)?$/i', $url ) ) {
				return '';
			}
			$url = 'https://' . $url;
		}
		return $url;
	}

	/**
	 * Normalize a phone value.
	 *
	 * @param string $phone Raw phone.
	 * @return string
	 */
	public static function normalize_phone( $phone ) {
		$phone = str_replace( "\xC2\xA0", ' ', (string) $phone );
		$phone = preg_replace( '/\s*Ext\.?\s*0*\s*$/i', '', $phone );
		$phone = trim( preg_replace( '/\s+/', ' ', $phone ) );
		return $phone;
	}

	/**
	 * Normalize mapped rows for dealer sheets.
	 *
	 * @param array $mapped  Mapped rows.
	 * @param array $rows    Raw rows.
	 * @param array $headers Raw headers.
	 * @return array
	 */
	public static function normalize_rows( $mapped, $rows = array(), $headers = array() ) {
		if ( ! self::enabled() || ! is_array( $mapped ) ) {
			return $mapped;
		}

		$brand_cols = self::brand_columns();
		$brand_idx  = array();
		foreach ( (array) $headers as $index => $header ) {
			$key = Oli_SL_CSV_Parser::normalize_header_key( $header );
			if ( isset( $brand_cols[ $key ] ) ) {
				$brand_idx[ (int) $index ] = $brand_cols[ $key ];
			}
		}

		$raw_rows = array_values( (array) $rows );
		$aligned  = count( $raw_rows ) === count( $mapped );

		$out  = array();
		$seen = array();
		foreach ( array_values( $mapped ) as $i => $item ) {
			$brands = array();
			if ( ! empty( $item['Categories'] ) ) {
				$brands = self::split_brands( $item['Categories'] );
			}
			if ( ! empty( $item['Tags'] ) ) {
				foreach ( self::split_brands( $item['Tags'] ) as $brand ) {
					if ( ! in_array( $brand, $brands, true ) ) {
						$brands[] = $brand;
					}
				}
			}
			if ( $aligned && isset( $raw_rows[ $i ] ) && is_array( $raw_rows[ $i ] ) ) {
				foreach ( $brand_idx as $index => $brand ) {
					if ( isset( $raw_rows[ $i ][ $index ] ) && '' !== trim( (string) $raw_rows[ $i ][ $index ], " \t," ) && ! in_array( $brand, $brands, true ) ) {
						$brands[] = $brand;
					}
				}
			}

			// Brands drive the public filter (store categories).
			$item['Categories'] = implode( '|', $brands );
			unset( $item['Tags'] );

			// Private dealer data is never imported.
			unset( $item['Email'] );

			if ( isset( $item['Country'] ) ) {
				$item['Country'] = self::normalize_country( $item['Country'] );
			}
			if ( isset( $item['URL'] ) ) {
				$item['URL'] = self::normalize_website( $item['URL'] );
			}
			if ( isset( $item['Phone'] ) ) {
				$item['Phone'] = self::normalize_phone( $item['Phone'] );
			}
			foreach ( array( 'Name', 'Address', 'City', 'State', 'Zip' ) as $field ) {
				if ( isset( $item[ $field ] ) ) {
					$item[ $field ] = trim( preg_replace( '/\s+/', ' ', str_replace( "\xC2\xA0", ' ', (string) $item[ $field ] ) ) );
				}
			}
			if ( isset( $item['Zip'] ) ) {
				$item['Zip'] = rtrim( $item['Zip'], '-' );
			}

			$name = isset( $item['Name'] ) ? $item['Name'] : '';
			// A dealer named after an email address is stored under its city, never under the email.
			if ( is_email( $name ) ) {
				$name         = ! empty( $item['City'] ) ? $item['City'] : 'Dealer';
				$item['Name'] = $name;
			}
			if ( '' === $name ) {
				$out[] = $item; // Skipped later as missing_name.
				continue;
			}

			$dup_key = strtolower(
				$name . '|' .
				( isset( $item['Address'] ) ? $item['Address'] : '' ) . '|' .
				( isset( $item['City'] ) ? $item['City'] : '' ) . '|' .
				( isset( $item['Zip'] ) ? $item['Zip'] : '' )
			);
			if ( isset( $seen[ $dup_key ] ) ) {
				$prev = $seen[ $dup_key ];
				if ( '' === $out[ $prev ]['Categories'] && '' !== $item['Categories'] ) {
					$out[ $prev ] = $item;
				}
				continue;
			}
			$seen[ $dup_key ] = count( $out );
			$out[]            = $item;
		}

		return $out;
	}

	/**
	 * Never expose dealer emails in public search results when in dealer mode.
	 *
	 * @param array $data Store data.
	 * @return array
	 */
	public static function filter_store_data( $data ) {
		if ( self::enabled() && is_array( $data ) ) {
			$data['email'] = '';
			// get_the_title() and term names are HTML-encoded (&#8217;, &amp;); the front end escapes again.
			foreach ( array( 'title', 'address', 'address_2', 'city', 'state', 'country' ) as $key ) {
				if ( isset( $data[ $key ] ) && is_string( $data[ $key ] ) ) {
					$data[ $key ] = html_entity_decode( $data[ $key ], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
				}
			}
			// One dealer row uses an email address as its name in the source sheet.
			if ( isset( $data['title'] ) && is_string( $data['title'] ) && is_email( trim( $data['title'] ) ) ) {
				$city          = isset( $data['city'] ) ? trim( (string) $data['city'] ) : '';
				$data['title'] = '' !== $city ? $city : __( 'Dealer', 'oli-store-locator' );
				// The slug was generated from the email name; do not expose it either.
				$data['permalink'] = '';
			}
			if ( isset( $data['categories'] ) && is_array( $data['categories'] ) ) {
				$colors = isset( $data['category_colors'] ) && is_array( $data['category_colors'] ) ? $data['category_colors'] : null;
				$names  = array();
				foreach ( $data['categories'] as $name ) {
					$decoded = is_string( $name ) ? html_entity_decode( $name, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : $name;
					$names[] = $decoded;
					if ( null !== $colors && isset( $colors[ $name ] ) && $decoded !== $name ) {
						$colors[ $decoded ] = $colors[ $name ];
						unset( $colors[ $name ] );
					}
				}
				$data['categories'] = $names;
				if ( null !== $colors ) {
					$data['category_colors'] = $colors;
				}
			}
		}
		return $data;
	}
	/**
	 * Distinct country / region values of published, geolocated stores.
	 *
	 * @return array{countries: string[], regions: array<int, array{country: string, state: string}>}
	 */
	public static function filter_values() {
		$cached = get_transient( 'oli_sl_filter_values' );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- cached in a transient, cleared with the search cache.
		$rows = $wpdb->get_results(
			"SELECT DISTINCT c.meta_value AS country, s.meta_value AS state
			FROM {$wpdb->posts} p
			INNER JOIN {$wpdb->postmeta} lat ON lat.post_id = p.ID AND lat.meta_key = '_oli_sl_latitude'
			LEFT JOIN {$wpdb->postmeta} c ON c.post_id = p.ID AND c.meta_key = '_oli_sl_country'
			LEFT JOIN {$wpdb->postmeta} s ON s.post_id = p.ID AND s.meta_key = '_oli_sl_state'
			WHERE p.post_type = 'oli_store' AND p.post_status = 'publish'",
			ARRAY_A
		);
		// phpcs:enable
		$countries = array();
		$regions   = array();
		foreach ( (array) $rows as $row ) {
			$country = trim( (string) $row['country'] );
			$state   = strtoupper( trim( (string) $row['state'] ) );
			if ( '' !== $country && ! in_array( $country, $countries, true ) ) {
				$countries[] = $country;
			}
			if ( '' !== $state ) {
				$regions[ $country . '|' . $state ] = array(
					'country' => $country,
					'state'   => $state,
				);
			}
		}
		sort( $countries, SORT_NATURAL | SORT_FLAG_CASE );
		$regions = array_values( $regions );
		usort(
			$regions,
			function ( $a, $b ) {
				return strnatcasecmp( $a['state'], $b['state'] );
			}
		);
		$out = array(
			'countries' => $countries,
			'regions'   => $regions,
		);
		set_transient( 'oli_sl_filter_values', $out, DAY_IN_SECONDS );
		return $out;
	}
	/**
	 * Body class so the preset can style the page wrapper (dealers template).
	 *
	 * @param array $classes Body classes.
	 * @return array
	 */
	public static function body_class( $classes ) {
		if ( 'godin' === oli_sl_get_option( 'design_preset', '' ) && is_array( $classes ) && self::page_has_locator() ) {
			$classes[] = 'oli-sl-godin-preset';
		}
		return $classes;
	}

	/**
	 * Whether the current singular content contains the locator shortcode or block.
	 *
	 * @return bool
	 */
	public static function page_has_locator() {
		if ( ! is_singular() ) {
			return false;
		}
		$post = get_post();
		if ( ! $post instanceof WP_Post ) {
			return false;
		}
		return has_shortcode( (string) $post->post_content, 'oli_store_locator' ) || has_block( 'oli-store-locator/store-locator', $post ) || false !== strpos( (string) $post->post_content, 'oli_store_locator' );
	}

	/**
	 * Display label for a country value (French names on French pages, Godin preset only).
	 *
	 * @param string $country Country value stored on stores.
	 * @return string
	 */
	public static function country_label( $country ) {
		if ( 'godin' !== oli_sl_get_option( 'design_preset', '' ) || is_admin() || ! self::is_french() ) {
			return $country;
		}
		$fr = array(
			'United States'  => 'États-Unis',
			'USA'            => 'États-Unis',
			'Bulgaria'       => 'Bulgarie',
			'Croatia'        => 'Croatie',
			'Czech Republic' => 'République tchèque',
			'Denmark'        => 'Danemark',
			'Germany'        => 'Allemagne',
			'Greece'         => 'Grèce',
			'Italy'          => 'Italie',
			'Lithuania'      => 'Lituanie',
			'Norway'         => 'Norvège',
			'Spain'          => 'Espagne',
			'Sweden'         => 'Suède',
			'Ukraine'        => 'Ukraine',
			'United Kingdom' => 'Royaume-Uni',
			'Belgium'        => 'Belgique',
			'Switzerland'    => 'Suisse',
			'Netherlands'    => 'Pays-Bas',
			'Austria'        => 'Autriche',
			'Japan'          => 'Japon',
			'Australia'      => 'Australie',
			'Mexico'         => 'Mexique',
		);
		return isset( $fr[ $country ] ) ? $fr[ $country ] : $country;
	}

	/**
	 * Current front-end language is French (TranslatePress /fr/, or French locale).
	 *
	 * @return bool
	 */
	public static function is_french() {
		// On the front end TranslatePress may not have set TRP_LANGUAGE yet when the shortcode renders,
		// so the /fr/ URL prefix is checked first.
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( preg_match( '#^/fr(/|$|\?)#', $uri ) ) {
			return true;
		}
		if ( isset( $GLOBALS['TRP_LANGUAGE'] ) && is_string( $GLOBALS['TRP_LANGUAGE'] ) && '' !== $GLOBALS['TRP_LANGUAGE'] ) {
			return 0 === strpos( strtolower( $GLOBALS['TRP_LANGUAGE'] ), 'fr' );
		}
		return 0 === strpos( determine_locale(), 'fr' );
	}

	/**
	 * French labels for the Godin preset when TranslatePress serves /fr/.
	 *
	 * TranslatePress translates rendered text, but not placeholders, and its
	 * dictionary may not contain the plugin strings yet. Only labels left at
	 * their default English value are translated.
	 *
	 * @param string $text Label text.
	 * @param string $key  Label key.
	 * @return string
	 */
	public static function translate_label( $text, $key = '' ) {
		if ( 'godin' !== oli_sl_get_option( 'design_preset', '' ) || is_admin() || ! self::is_french() ) {
			return $text;
		}
		$map = self::french_labels();
		if ( isset( $map[ $key ] ) && in_array( $text, $map[ $key ]['en'], true ) ) {
			return $map[ $key ]['fr'];
		}
		return $text;
	}

	/**
	 * Default English strings and French equivalents for locator labels.
	 *
	 * @return array
	 */
	public static function french_labels() {
		return array(
			'label_address'            => array(
				'en' => array( 'Address or ZIP', 'Address, city or postal code' ),
				'fr' => 'Adresse, ville ou code postal',
			),
			'label_store_name'         => array(
				'en' => array( 'Store name' ),
				'fr' => 'Nom du détaillant',
			),
			'label_radius'             => array(
				'en' => array( 'Search radius' ),
				'fr' => 'Rayon de recherche',
			),
			'label_results'            => array(
				'en' => array( 'Results' ),
				'fr' => 'Résultats',
			),
			'label_category'           => array(
				'en' => array( 'Category filter', 'Brand' ),
				'fr' => 'Marque',
			),
			'label_category_first'     => array(
				'en' => array( 'All categories', 'All brands' ),
				'fr' => 'Toutes les marques',
			),
			'label_search'             => array(
				'en' => array( 'Search' ),
				'fr' => 'Rechercher',
			),
			'label_locate'             => array(
				'en' => array( 'Use my location', 'Near me' ),
				'fr' => 'Près de moi',
			),
			'label_reset'              => array(
				'en' => array( 'Reset' ),
				'fr' => 'Réinitialiser',
			),
			'label_no_results'         => array(
				'en' => array( 'No results found', 'No dealers found' ),
				'fr' => 'Aucun détaillant trouvé',
			),
			'label_adjust_search'      => array(
				'en' => array( 'Please adjust your search' ),
				'fr' => 'Veuillez modifier votre recherche',
			),
			'label_preloader'          => array(
				'en' => array( 'Searching', 'Searching…' ),
				'fr' => 'Recherche…',
			),
			'label_phone'              => array(
				'en' => array( 'Phone' ),
				'fr' => 'Téléphone',
			),
			'label_website'            => array(
				'en' => array( 'Website' ),
				'fr' => 'Site web',
			),
			'label_directions'         => array(
				'en' => array( 'Directions' ),
				'fr' => 'Itinéraire',
			),
			'label_get_directions'     => array(
				'en' => array( 'Get directions' ),
				'fr' => 'Obtenir l’itinéraire',
			),
			'label_more_details'       => array(
				'en' => array( 'More details' ),
				'fr' => 'Plus de détails',
			),
			'label_hours'              => array(
				'en' => array( 'Hours' ),
				'fr' => 'Heures',
			),
			'label_number_results'     => array(
				'en' => array( '{number} results' ),
				'fr' => '{number} détaillants',
			),
			'label_number_results_one' => array(
				'en' => array( '{number} result' ),
				'fr' => '{number} détaillant',
			),
			'label_country_filter'     => array(
				'en' => array( 'Country' ),
				'fr' => 'Pays',
			),
			'label_all_countries'      => array(
				'en' => array( 'All countries' ),
				'fr' => 'Tous les pays',
			),
			'label_region_filter'      => array(
				'en' => array( 'Province / State' ),
				'fr' => 'Province / État',
			),
			'label_all_regions'        => array(
				'en' => array( 'All provinces / states' ),
				'fr' => 'Toutes les provinces / tous les États',
			),
			'label_consent'            => array(
				'en' => array( 'Load the map' ),
				'fr' => 'Afficher la carte',
			),
		);
	}
}
