<?php

namespace MediaWiki\Extension\Scribunto\Engines\LuaCommon;

use Wikimedia\Timestamp\ConvertibleTimestamp;

class DateLibrary extends LibraryBase {

	/** @inheritDoc */
	public function register() {
		$now = $this->getNow();
		return $this->getEngine()->registerInterface( 'mw.date.lua', [
			'setExpiry' => $this->setExpiry( ... ),
		], [
			'year' => (int)gmdate( 'Y', $now ),
			'month' => (int)gmdate( 'n', $now ),
			'day' => (int)gmdate( 'j', $now ),
		] );
	}

	private function getNow(): int {
		$parser = $this->getParser();
		if ( $parser && $parser->getOptions() ) {
			return $parser->getParseTime()->getTimestamp();
		}
		return ConvertibleTimestamp::time();
	}

	/**
	 * Expire the parser cache at the given time.
	 * @param int|float $timestamp Unix timestamp
	 */
	private function setExpiry( $timestamp ) {
		$this->checkType( 'setExpiry', 1, $timestamp, 'number' );
		if ( !is_finite( $timestamp ) ) {
			return;
		}
		$ttl = max( 1, (int)$timestamp - $this->getNow() );
		$this->getEngine()->setTTL( $ttl, 'mw.date' );
	}
}
