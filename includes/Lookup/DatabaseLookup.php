<?php

namespace MediaWiki\MassMessage\Lookup;

use MediaWiki\MassMessage\UrlHelper;
use MediaWiki\MediaWikiServices;
use MediaWiki\WikiMap\WikiMap;

class DatabaseLookup {

	/**
	 * Get a mapping from site domains to database names.
	 * Requires $wgConf to be set up properly.
	 * Tries to read from cache if possible.
	 *
	 * @return array
	 */
	public static function getDatabases() {
		global $wgConf;
		$dbs = $wgConf->getLocalDatabases();
		$configHash = md5( implode( '|', $dbs ) );
		$cache = MediaWikiServices::getInstance()->getMainWANObjectCache();

		$callback = static function () use ( $dbs ) {
			$mapping = [];
			foreach ( $dbs as $dbname ) {
				$url = WikiMap::getWiki( $dbname )->getCanonicalServer();
				$site = UrlHelper::getBaseUrl( $url );
				$mapping[$site] = $dbname;
			}
			return $mapping;
		};

		return $cache->buildGetWithSetCallback()
			->globalKey( 'massmessage', 'urltodb', $configHash )
			->keepForAnHour()
			->callback( $callback )
			->fetch();
	}

	/**
	 * Get database name from URL hostname or null if nothing is found.
	 *
	 * @param string $host
	 * @return string|null
	 */
	public static function getDBName( $host ) {
		$configuredAliases = MediaWikiServices::getInstance()->getMainConfig()->get( 'MassMessageWikiAliases' );
		$mapping = self::getDatabases();
		return $mapping[$host] ?? $configuredAliases[$host] ?? null;
	}
}
