<?php
if ( ! defined( 'ABSPATH' ) ) exit;
require_once __DIR__ . '/class-ds-data-client.php';

/**
 * Recurring billing prices for the Programs module ("$125 / month").
 *
 * The public LeagueApps API has no recurring price. For a program billed monthly it still sends the base fee
 * (freeAgentFee), which nobody is charged, and the only hint is hasPaymentPlans, which ordinary installment
 * programs carry too. DHR Sports Center, Dec 2026: the API, LeagueApps' own widget and this module all said
 * $104 where families pay $125 a month.
 *
 * The program's public LeagueApps page does show it, in the HTML, so that is where this reads it from:
 *
 *   <div class="base-fees clr"><dl><dt>Individual Fees</dt><dd>
 *     <div class="recurringBillingFees"> ... <div class="fees"><span>Monthly: $125.00</span></div></div>
 *
 * Only programs with hasPaymentPlans are read, only in the background (WP-Cron), and each answer is kept:
 * a recurring price is read again daily, anything else weekly, and either within the hour when LeagueApps says
 * the program changed. When LeagueApps' API sends recurring prices, this class can go.
 *
 * What a visitor sees:
 *   recurring                             the recurring price, without the "+4% Processing Fee" line: LeagueApps'
 *                                         own page shows none beside a recurring price, and recurring plans had no
 *                                         processing fee when this was written (Dec 2026)
 *   not recurring, or not read yet        the API's fee, as before
 *   page read but its fees not recognised no price: a missing price is better than a wrong one
 *   recurring, not confirmed for KEEP     no price, for the same reason
 */
class DS_Program_Plans {

	/** programId => array( t: last good read, a: last attempt, u: lastUpdated at that read, s: state, p: sections ). */
	const OPTION = 'ds_programs_plans';
	const HOOK   = 'ds_programs_plans_read';
	const LOCK_OPTION = 'ds_programs_plans_lock';

	/** Set while LeagueApps is refusing or failing: nothing is asked until it expires. */
	const PAUSE = 'ds_programs_plans_pause';

	const TTL       = DAY_IN_SECONDS;
	const TTL_OTHER = 7 * DAY_IN_SECONDS;
	const KEEP      = 7 * DAY_IN_SECONDS;
	const RETRY     = 3600;
	const PRUNE     = 45 * DAY_IN_SECONDS;

	/** One background run: at most this many pages, one after the other, inside this many seconds. */
	const BATCH   = 20;
	const BUDGET  = 40;
	const TIMEOUT = 8;

	const PAUSE_TTL     = 1800;
	const PAUSE_TTL_MAX = 21600;

	/* ---- Reading what is known (page views) ---- */

	/** Put what is known on each raw row (`_plans`) and queue a background read of what is missing or old. */
	public static function attach( array $rows, array $site_ids ) {
		$book = null;
		$due  = false;
		$now  = time();
		foreach ( $rows as $i => $row ) {
			if ( ! self::flagged( $row ) ) { continue; }
			if ( null === $book ) { $book = self::book(); }
			$e = $book[ (int) $row['programId'] ] ?? null;
			if ( is_array( $e ) && ! empty( $e['s'] ) ) { $rows[ $i ]['_plans'] = $e; }
			$due = $due || self::due( $row, $e, $now );
		}
		if ( $due ) { self::queue( $site_ids ); }
		return $rows;
	}

	/**
	 * What to show instead of the API's fee for one raw row.
	 *
	 * @param string $prefer 'team' or 'player': whose price, when the program has both.
	 * @return array|null null = the API's fee is right; array() = show no price; otherwise offers, each
	 *                    array( lowest, highest, cadence ).
	 */
	public static function offers( array $row, $prefer = 'player' ) {
		$e = $row['_plans'] ?? null;
		if ( ! is_array( $e ) || 'none' === ( $e['s'] ?? 'none' ) ) { return null; }
		if ( 'recurring' !== $e['s'] || time() - (int) ( $e['t'] ?? 0 ) > self::KEEP ) { return array(); }
		$team = strtolower( trim( (string) ( $row['teamLabel'] ?? '' ) ) ) ?: 'team';
		$by   = array();
		foreach ( (array) ( $e['p'] ?? array() ) as $sec ) {
			$role = 0 === strpos( strtolower( (string) $sec[0] ), $team ) ? 'team' : 'player';
			if ( ! isset( $by[ $role ] ) ) { $by[ $role ] = $sec[1]; }
		}
		return $by[ $prefer ] ?? ( $by ? reset( $by ) : array() );
	}

	/** The recurring price of the team (coach) side only, '' when there is none. */
	public static function team_text( array $row ) {
		$e = $row['_plans'] ?? null;
		$team = strtolower( trim( (string) ( $row['teamLabel'] ?? '' ) ) ) ?: 'team';
		foreach ( (array) ( $e['p'] ?? array() ) as $sec ) {
			if ( 0 === strpos( strtolower( (string) $sec[0] ), $team ) ) { return self::text( self::offers( $row, 'team' ) ); }
		}
		return '';
	}

	/**
	 * Offers as a visitor reads them: "$125 / month", "$50-$70 / month", "$75 / year or $100-$125 / month".
	 * Offers with the same cadence become one range. A cadence of '' is a one-time price.
	 */
	public static function text( array $offers ) {
		$by = array();
		foreach ( $offers as $o ) {
			$c        = (string) $o[2];
			$by[ $c ] = isset( $by[ $c ] ) ? array( min( $by[ $c ][0], $o[0] ), max( $by[ $c ][1], $o[1] ) ) : array( $o[0], $o[1] );
		}
		$units = array( 'week' => __( 'week', 'ds-toolkit' ), 'month' => __( 'month', 'ds-toolkit' ), 'year' => __( 'year', 'ds-toolkit' ) );
		$out   = array();
		foreach ( $by as $c => $r ) {
			$t = DS_Programs_Data::money( $r[0] ) . ( $r[0] == $r[1] ? '' : '-' . DS_Programs_Data::money( $r[1] ) );
			if ( isset( $units[ $c ] ) ) { $t .= ' / ' . $units[ $c ]; } elseif ( '' !== (string) $c ) { $t .= ' ' . $c; }
			$out[] = $t;
		}
		return implode( ' ' . __( 'or', 'ds-toolkit' ) . ' ', $out );
	}

	/* ---- The background read ---- */

	/** A program whose page is worth reading: payment plans of some kind, public (the module lists no others), not a group heading. */
	private static function flagged( $row ) {
		return is_array( $row ) && ! empty( $row['hasPaymentPlans'] ) && empty( $row['isMaster'] ) && ! empty( $row['programId'] )
			&& 0 === strcasecmp( (string) ( $row['visibility'] ?? '' ) ?: 'Public', 'Public' );
	}

	private static function due( array $row, $e, $now ) {
		if ( ! is_array( $e ) ) { return true; }
		if ( ! empty( $e['now'] ) ) { return true; } // manual refresh
		// Once an hour at most, whether the page failed or LeagueApps keeps marking the program as changed.
		if ( $now - (int) ( $e['a'] ?? 0 ) < self::RETRY ) { return false; }
		if ( (string) ( $row['lastUpdated'] ?? '' ) !== (string) ( $e['u'] ?? '' ) ) { return true; }
		return $now - (int) ( $e['t'] ?? 0 ) > ( 'none' === ( $e['s'] ?? '' ) ? self::TTL_OTHER : self::TTL );
	}

	private static function queue( array $site_ids ) {
		if ( ! function_exists( 'wp_schedule_single_event' ) || ! function_exists( 'wp_next_scheduled' ) || false !== get_transient( self::PAUSE ) ) { return; }
		$args = array( array_values( array_map( 'strval', $site_ids ) ) );
		if ( ! wp_next_scheduled( self::HOOK, $args ) ) { wp_schedule_single_event( time(), self::HOOK, $args ); }
	}

	/**
	 * WP-Cron handler, named by site ids only. Works from the program list already kept on this site, so it
	 * never asks the API for anything, and reads the pages one at a time. The first refusal to serve us (429,
	 * 5xx, no answer, or three 403s in a row) ends the run and pauses all of this for half an hour or more.
	 */
	public static function run( $ids ) {
		require_once __DIR__ . '/class-ds-lock.php';
		$ids = array_map( 'strval', (array) $ids );
		if ( false !== get_transient( self::PAUSE ) || ! DS_Lock::acquire( self::LOCK_OPTION, self::BUDGET + 60 ) ) { return; }

		$book = DS_Lock::fresh_option( self::OPTION, array() );
		$book = is_array( $book ) ? $book : array();
		$now  = time();
		$todo = array();
		foreach ( DS_Programs_Data::kept_rows( $ids ) as $row ) {
			if ( self::flagged( $row ) && self::due( $row, $book[ (int) $row['programId'] ] ?? null, $now ) ) { $todo[ (int) $row['programId'] ] = $row; }
		}
		// Never tried first, then the longest ago, so one page that always fails cannot hold up the rest.
		uasort( $todo, function ( $a, $b ) use ( $book ) {
			return (int) ( $book[ (int) $a['programId'] ]['a'] ?? 0 ) <=> (int) ( $book[ (int) $b['programId'] ]['a'] ?? 0 );
		} );

		$t0 = microtime( true );
		$n = $refused = $pause = $code = 0;
		$changed = false;
		foreach ( $todo as $pid => $row ) {
			if ( $n >= self::BATCH || microtime( true ) - $t0 > self::BUDGET - self::TIMEOUT ) { break; }
			$url = self::page_url( $row );
			$old = is_array( $book[ $pid ] ?? null ) ? $book[ $pid ] : array();
			unset( $todo[ $pid ], $old['now'] );
			$old['a'] = time();
			$book[ $pid ] = $old;
			if ( '' === $url ) { continue; }
			$n++;
			// get_json() is the shared GET. The page is HTML, so its "not JSON" verdict means a normal answer here.
			$r    = DS_Data_Client::get_json( $url, array(
				'timeout' => self::TIMEOUT, 'attempts' => 1, 'agent' => 'programs', 'headers' => array( 'Accept' => 'text/html' ),
				'http'    => array( 'redirection' => 2, 'reject_unsafe_urls' => true, 'limit_response_size' => 1048576 ),
			) );
			$code = (int) $r['code'];
			if ( 200 !== $code ) {
				$refused = 403 === $code ? $refused + 1 : 0;
				if ( 0 === $code || 429 === $code || $code >= 500 || $refused >= 3 ) {
					$pause = min( self::PAUSE_TTL_MAX, max( self::PAUSE_TTL, (int) $r['retry_after'] ) );
					break;
				}
				continue; // this one page is private or gone: keep what was known, try again later
			}
			$refused = 0;
			$found   = self::parse( (string) $r['body'] );
			if ( null === $found && ! empty( $old['s'] ) && 'unclear' !== $old['s'] ) { continue; } // keep the last clear answer
			$new = array(
				't' => $old['a'], 'a' => $old['a'], 'u' => (string) ( $row['lastUpdated'] ?? '' ),
				's' => null === $found ? 'unclear' : ( $found ? 'recurring' : 'none' ), 'p' => (array) $found,
			);
			// 'none' shows what an unread program showed, so only the other states change the page.
			$changed = $changed || array( $old['s'] ?? 'none', $old['p'] ?? array() ) != array( $new['s'], $new['p'] );
			$book[ $pid ] = $new;
		}

		foreach ( $book as $pid => $e ) {
			if ( ! is_array( $e ) || $now - (int) ( $e['a'] ?? 0 ) > self::PRUNE ) { unset( $book[ $pid ] ); }
		}
		update_option( self::OPTION, $book, false );
		if ( $pause ) { set_transient( self::PAUSE, time(), $pause ); }
		DS_Lock::release( self::LOCK_OPTION );

		if ( $n ) {
			DS_Programs_Data::log_fetch( array(
				'site' => implode( ',', $ids ), 'ok' => ! $pause, 'code' => $pause ? $code : 200, 'tries' => $n,
				'ms'   => (int) round( ( microtime( true ) - $t0 ) * 1000 ), 'rows' => $n, 'why' => 'plans',
				'err'  => $pause ? 'program pages could not be read' : '',
			) );
		}
		if ( $changed ) { DS_Programs_Data::purge_page_cache(); } // a page cached with the old price would keep it for hours
		if ( $todo && ! $pause && function_exists( 'wp_schedule_single_event' ) ) {
			wp_schedule_single_event( time() + 60, self::HOOK, array( $ids ) );
		}
	}

	/** Manual refresh: read every page again, keeping what is known until then. At most once in ten minutes. */
	public static function expire() {
		if ( false !== get_transient( 'ds_programs_plans_expired' ) ) { return; }
		$book = self::book();
		if ( ! $book ) { return; }
		set_transient( 'ds_programs_plans_expired', time(), 10 * MINUTE_IN_SECONDS );
		foreach ( $book as $pid => $e ) { if ( is_array( $e ) ) { $book[ $pid ]['now'] = 1; } }
		update_option( self::OPTION, $book, false );
	}

	private static function book() {
		$b = get_option( self::OPTION, array() );
		return is_array( $b ) ? $b : array();
	}

	/**
	 * The page's own address: https://<club>.leagueapps.com/<type>/<id>, without the name, which can hold any
	 * character. The parameter is the one LeagueApps' page puts on its inner frame, where the fees are.
	 * '' for anything that is not a leagueapps.com program address: this request leaves from our server.
	 */
	public static function page_url( array $row ) {
		if ( ! preg_match( '#^(?:https?:)?//([a-z0-9-]+)\.leagueapps\.com/([a-z]+)/(\d+)#i', (string) ( $row['programUrlHtml'] ?? '' ), $m ) || (int) $m[3] !== (int) $row['programId'] ) { return ''; }
		return 'https://' . strtolower( $m[1] ) . '.leagueapps.com/' . strtolower( $m[2] ) . '/' . $m[3] . '?ngmp_2023_iframe_transition=1';
	}

	/**
	 * The recurring prices on a program page.
	 *
	 * @return array|null null = the page has no fee block we recognise, or a recurring one without an amount;
	 *                    array() = fees, none recurring; otherwise sections, each
	 *                    array( heading, array( array( lowest, highest, cadence ), ... ) ).
	 */
	public static function parse( $html ) {
		$at = strpos( $html, 'class="base-fees' );
		if ( false === $at ) { return null; }
		$block = substr( $html, $at, 12000 );
		$end   = strpos( $block, '<!-- League Description' );
		if ( false !== $end ) { $block = substr( $block, 0, $end ); }
		if ( false === strpos( $block, 'recurringBillingFees' ) ) { return array(); }

		$plain = function ( $s ) { return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( strip_tags( $s ), ENT_QUOTES, 'UTF-8' ) ) ); };
		$known = array( 'weekly' => 'week', 'monthly' => 'month', 'yearly' => 'year', 'annually' => 'year', 'annual' => 'year' );
		$out   = array();
		foreach ( array_slice( explode( '<dl', $block ), 1 ) as $dl ) {
			$rec = strpos( $dl, 'recurringBillingFees' );
			if ( false === $rec ) { continue; }
			$offers = array();
			preg_match_all( '#<span[^>]*>(.*?)</span>#s', substr( $dl, $rec ), $spans );
			foreach ( $spans[1] as $s ) {
				if ( ! preg_match( '/^([^:$]{2,30}):\s*(.*\$.*)$/u', $plain( $s ), $m ) ) { continue; }
				preg_match_all( '/\$\s?(\d[\d,]*(?:\.\d{1,2})?)/', $m[2], $amt );
				$amt = array_filter( array_map( function ( $v ) { return (float) str_replace( ',', '', $v ); }, $amt[1] ) );
				if ( ! $amt ) { continue; }
				$c = strtolower( trim( $m[1] ) );
				$offers[] = array( min( $amt ), max( $amt ), $known[ $c ] ?? $c );
			}
			if ( $offers ) { $out[] = array( preg_match( '#<dt[^>]*>(.*?)</dt>#s', $dl, $m ) ? $plain( $m[1] ) : '', $offers ); }
		}
		return $out ?: null;
	}
}
