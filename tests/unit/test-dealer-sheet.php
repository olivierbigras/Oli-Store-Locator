<?php
/**
 * Dealer sheet compatibility tests (Godin Master Dealers format).
 *
 * @package Oli_Store_Locator
 */

require_once dirname( __DIR__, 2 ) . '/includes/class-oli-sl-dealer-sheet.php';

class Oli_SL_Test_Dealer_Sheet {

	/**
	 * Run tests.
	 *
	 * @return array
	 */
	public static function run() {
		$results = array();
		$csv     = file_get_contents( dirname( __DIR__ ) . '/fixtures/godin-master-dealers.csv' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$parsed  = Oli_SL_CSV_Parser::parse( $csv );

		$GLOBALS['oli_sl_test_options'] = array( 'dealer_sheet_compat' => '0' );
		$plain                          = Oli_SL_CSV_Parser::map_rows( $parsed['rows'], $parsed['headers'] );
		$results[]                      = self::assert( isset( $plain[0]['Email'] ) && '' !== $plain[0]['Email'], 'Dealer mode off: mapped rows unchanged (email kept)' );
		$results[]                      = self::assert( isset( $plain[0]['Tags'] ) && false !== strpos( $plain[0]['Tags'], 'Seagull' ), 'Dealer mode off: tags untouched' );

		$GLOBALS['oli_sl_test_options'] = array( 'dealer_sheet_compat' => '1' );
		$rows                           = Oli_SL_CSV_Parser::map_rows( $parsed['rows'], $parsed['headers'] );
		$by_name                        = array();
		foreach ( $rows as $r ) {
			$by_name[ isset( $r['Name'] ) ? $r['Name'] : '' ][] = $r;
		}
		$get = function ( $name, $field ) use ( $by_name ) {
			return isset( $by_name[ $name ][0][ $field ] ) ? $by_name[ $name ][0][ $field ] : null;
		};

		$results[] = self::assert( 'Seagull' === $get( 'Goodtime Music', 'Categories' ), 'Comma-separated tags become categories' );
		$results[] = self::assert( 'Godin|Seagull|Art & Lutherie' === $get( 'Chicago Music Exchange', 'Categories' ), 'Multiple tags split, A&L shown as Art & Lutherie' );
		$results[] = self::assert( 'Godin|Simon & Patrick' === $get( 'LEITHOLD MUSIC', 'Categories' ), 'S&P shown as Simon & Patrick' );
		$results[] = self::assert( ! isset( $by_name['Goodtime Music'][0]['Email'] ), 'Email column is never imported in dealer mode' );
		$results[] = self::assert( 'https://goodtimemusicstore.com' === $get( 'Goodtime Music', 'URL' ), 'Website without scheme gets https://' );
		$results[] = self::assert( 'United States' === $get( 'Goodtime Music', 'Country' ), 'USA normalized to United States' );
		$results[] = self::assert( 'Canada' === $get( 'BLACK ROSE GUITAR HOUSE', 'Country' ), 'CA normalized to Canada' );
		$results[] = self::assert( '(608) 637-7730' === $get( 'PARRISH MUSIC', 'Phone' ), 'Trailing Ext. removed from phone' );
		$results[] = self::assert( '' === $get( "DAVE'S GUITAR SHOP", 'URL' ), 'Placeholder website "NO - Unsubscribe" dropped' );
		$results[] = self::assert( isset( $by_name['THE MUSIC STORE'] ) && 1 === count( $by_name['THE MUSIC STORE'] ), 'Identical duplicate rows merged' );
		$results[] = self::assert( 'Godin|Seagull|Norman|Art & Lutherie|Simon & Patrick' === $get( 'THE MUSIC STORE', 'Categories' ), 'Duplicate kept the copy listing brands' );
		$results[] = self::assert( isset( $by_name['Billy Banjo Musique'] ), 'Names are trimmed' );

		$blank = 0;
		foreach ( $rows as $r ) {
			if ( empty( $r['Name'] ) ) {
				++$blank;
			}
		}
		$results[] = self::assert( 2 === $blank, 'Rows without a name are kept for the missing_name skip' );

		$parsed2   = Oli_SL_CSV_Parser::parse( "name,address,city,country,Godin,Seagull,A&L\nShop A,1 Main,Laval,Canada,,Seagull,\"A&L,\"\n" );
		$rows2     = Oli_SL_CSV_Parser::map_rows( $parsed2['rows'], $parsed2['headers'] );
		$results[] = self::assert( isset( $rows2[0]['Categories'] ) && 'Seagull|Art & Lutherie' === $rows2[0]['Categories'], 'Brand columns merged into categories' );

		$results[] = self::assert( '' === Oli_SL_Dealer_Sheet::normalize_website( 'N/A' ), 'N/A website dropped' );
		$results[] = self::assert( 'https://www.x.com' === Oli_SL_Dealer_Sheet::normalize_website( 'www.x.com' ), 'www website gets scheme' );
		$results[] = self::assert( '' === Oli_SL_Dealer_Sheet::normalize_website( 'javascript:alert(1)' ), 'Non-URL website dropped' );
		$results[] = self::assert( 'France' === Oli_SL_Dealer_Sheet::normalize_country( 'France' ), 'Other countries kept' );

		$parsed3   = Oli_SL_CSV_Parser::parse( "name,address,city,country
shop@example.com,1 Main,Laval,Canada
" );
		$rows3     = Oli_SL_CSV_Parser::map_rows( $parsed3['rows'], $parsed3['headers'] );
		$results[] = self::assert( 'Laval' === $rows3[0]['Name'], 'Email used as dealer name is replaced by the city on import' );

		$GLOBALS['oli_sl_test_options'] = array();
		return $results;
	}

	/**
	 * Assert helper.
	 *
	 * @param bool   $ok      Condition.
	 * @param string $message Message.
	 * @return array
	 */
	private static function assert( $ok, $message ) {
		return array(
			'ok'      => (bool) $ok,
			'message' => $message,
		);
	}
}
