<?php

namespace MediaWiki\Extension\Scribunto\Tests\Engines\LuaCommon;

use MediaWiki\MainConfigNames;
use MediaWiki\Title\Title;
use Wikimedia\Timestamp\ConvertibleTimestamp;

/**
 * @covers \MediaWiki\Extension\Scribunto\Engines\LuaCommon\DateLibrary
 * @group Database
 */
abstract class DateLibraryTestBase extends LuaEngineTestBase {
	/** @inheritDoc */
	protected static $moduleName = 'DateLibraryTests';

	protected function getTestModules() {
		return parent::getTestModules() + [
			'DateLibraryTests' => __DIR__ . '/DateLibraryTests.lua',
		];
	}

	private function initAt( string $nowUtc, int $maxExpiry = 400 * 86400 ): array {
		$this->overrideConfigValue( MainConfigNames::ParserCacheExpireTime, $maxExpiry );
		ConvertibleTimestamp::setFakeTime( $nowUtc );
		$this->resetEngine();
		$engine = $this->getEngine();
		$parser = $engine->getParser();
		return [ $engine, $parser, $parser->getPreprocessor()->newFrame() ];
	}

	private function assertDeadline(
		?string $expectedUtc,
		string $nowUtc,
		$po,
		string $msg = ''
	): void {
		$ttl = $expectedUtc === null ? null : strtotime( $expectedUtc ) - strtotime( $nowUtc );
		$this->assertTtl( $ttl, $po, $msg );
		if ( $expectedUtc === null ) {
			$this->assertNull( $po->getCacheExpirySource(), $msg );
		}
	}

	public static function provideExpiry() {
		$now = '2026-05-10T12:00:00Z';
		yield 'no current date' => [
			$now, 'mw.date.new( 2000, 1, 1 ) < mw.date.new( 2001, 1, 1 )', null,
		];
		yield 'current vs current' => [
			$now, 'mw.date.getCurrentDate() == mw.date.getCurrentDate()', null,
		];
		yield 'past date is stable' => [
			$now, 'mw.date.getCurrentDate() > mw.date.new( 2026, 4, 30 )', null,
		];
		yield 'equal to today expires tomorrow' => [
			$now, 'mw.date.getCurrentDate() == mw.date.new( 2026, 5, 10 )', '2026-05-11T00:00:00Z',
		];
		yield 'future date' => [
			$now, 'mw.date.getCurrentDate() < mw.date.new( 2026, 5, 20 )', '2026-05-20T00:00:00Z',
		];
		yield 'future date, reversed' => [
			$now, 'mw.date.new( 2026, 5, 20 ) >= mw.date.getCurrentDate()', '2026-05-20T00:00:00Z',
		];
		yield 'age in years' => [
			$now, '( mw.date.getCurrentDate() - mw.date.new( 2021, 6, 19 ) ).years', '2026-06-19T00:00:00Z',
		];
		yield 'age in years, reversed' => [
			$now, '( mw.date.new( 2021, 6, 19 ) - mw.date.getCurrentDate() ).years', '2026-06-19T00:00:00Z',
		];
		yield 'age in months' => [
			$now, '( mw.date.getCurrentDate() - mw.date.new( 2021, 6, 19 ) ).months', '2026-05-19T00:00:00Z',
		];
		yield 'age in months, reversed' => [
			$now, '( mw.date.new( 2021, 6, 19 ) - mw.date.getCurrentDate() ).months', '2026-05-19T00:00:00Z',
		];
		yield 'age in months, short month rollover' => [
			'2025-02-15T12:00:00Z',
			'( mw.date.getCurrentDate() - mw.date.new( 2020, 1, 31 ) ).months',
			'2025-03-01T00:00:00Z',
		];
		yield 'leap day birthday in leap year' => [
			'2024-02-28T12:00:00Z',
			'( mw.date.getCurrentDate() - mw.date.new( 2020, 2, 29 ) ).years',
			'2024-02-29T00:00:00Z',
		];
		yield 'leap day birthday in non-leap year' => [
			'2025-02-28T12:00:00Z',
			'( mw.date.getCurrentDate() - mw.date.new( 2020, 2, 29 ) ).years',
			'2025-03-01T00:00:00Z',
		];
		yield 'leap day birthday on March 1 of non-leap year' => [
			'2025-03-01T12:00:00Z',
			'( mw.date.getCurrentDate() - mw.date.new( 2020, 2, 29 ) ).years',
			'2026-03-01T00:00:00Z',
		];
		yield 'age in days' => [
			$now, '( mw.date.getCurrentDate() - mw.date.new( 2026, 4, 30 ) ).days', '2026-05-11T00:00:00Z',
		];
		yield 'isNegative' => [
			$now, '( mw.date.getCurrentDate() - mw.date.new( 2026, 5, 20 ) ).isNegative', '2026-05-20T00:00:00Z',
		];
		yield 'reversed diff isNegative' => [
			$now, '( mw.date.new( 2026, 5, 20 ) - mw.date.getCurrentDate() ).isNegative', '2026-05-20T00:00:00Z',
		];
		yield 'reversed diff years falls back to midnight' => [
			$now, '( mw.date.new( 2028, 5, 20 ) - mw.date.getCurrentDate() ).years', '2026-05-11T00:00:00Z',
		];
		yield 'future diff years falls back to midnight' => [
			$now, '( mw.date.getCurrentDate() - mw.date.new( 2028, 5, 20 ) ).years', '2026-05-11T00:00:00Z',
		];
		yield 'today plus one vs past date' => [
			$now, 'mw.date.new( 2026, 4, 30 ) > mw.date.getCurrentDate() + 1', null,
		];
		yield 'today plus one vs future date' => [
			$now, 'mw.date.getCurrentDate() + 1 < mw.date.new( 2026, 5, 20 )', '2026-05-19T00:00:00Z',
		];
		yield 'today minus one vs past date' => [
			$now, 'mw.date.new( 2026, 4, 30 ) < mw.date.getCurrentDate() - 1', null,
		];
		yield 'today minus one vs future date' => [
			$now, 'mw.date.getCurrentDate() - 1 < mw.date.new( 2026, 5, 20 )', '2026-05-21T00:00:00Z',
		];
		yield 'two current dates, totalDays is constant' => [
			$now, '( ( mw.date.getCurrentDate() + 1 ) - mw.date.getCurrentDate() ).totalDays', null,
		];
		yield 'two current dates, days expires tomorrow' => [
			$now, '( ( mw.date.getCurrentDate() + 30 ) - mw.date.getCurrentDate() ).days', '2026-05-11T00:00:00Z',
		];
		yield 'diff not read' => [
			$now, 'type( mw.date.getCurrentDate() - mw.date.new( 2026, 4, 30 ) )', null,
		];
		yield 'current year' => [
			$now, 'mw.date.getCurrentDate().year', '2027-01-01T00:00:00Z',
		];
		yield 'current month' => [
			$now, 'mw.date.getCurrentDate().month', '2026-06-01T00:00:00Z',
		];
		yield 'current day' => [
			$now, 'mw.date.getCurrentDate().day', '2026-05-11T00:00:00Z',
		];
		yield 'tostring' => [
			$now, 'tostring( mw.date.getCurrentDate() )', '2026-05-11T00:00:00Z',
		];
		yield 'cloned current date preserves expiry' => [
			$now, 'mw.clone( { d = mw.date.getCurrentDate() } ).d.year', '2027-01-01T00:00:00Z',
		];
	}

	/**
	 * @dataProvider provideExpiry
	 */
	public function testExpiry( string $nowUtc, string $code, ?string $expectedUtc ) {
		[ $engine, $parser, $frame ] = $this->initAt( $nowUtc );
		$this->extraModules['Module:DateExpiry'] = "return { main = function () return tostring( $code ) end }";
		$module = $engine->fetchModuleFromParser( Title::makeTitle( NS_MODULE, 'DateExpiry' ) );
		$module->invoke( 'main', $frame );

		$po = $parser->getOutput();
		$this->assertDeadline( $expectedUtc, $nowUtc, $po, $code );
		if ( $expectedUtc !== null ) {
			$this->assertSame( 'Module:DateExpiry (mw.date)', $po->getCacheExpirySource() );
		}
	}

	public function testResetOutputPreservesExpiry() {
		$nowUtc = '2026-05-10T12:00:00Z';
		[ $engine, $parser, $frame ] = $this->initAt( $nowUtc );

		$this->extraModules['Module:DateFragments'] = '
		local p = {}
		function p.day()
			return tostring( mw.date.getCurrentDate().day )
		end
		function p.future()
			return tostring( mw.date.getCurrentDate() < mw.date.new( 2026, 5, 20 ) )
		end
		return p
		';

		$module = $engine->fetchModuleFromParser( Title::makeTitle( NS_MODULE, 'DateFragments' ) );

		$module->invoke( 'day', $frame );
		$this->assertDeadline( '2026-05-11T00:00:00Z', $nowUtc, $parser->getOutput() );

		// Parsoid resets ParserOutput between transclusions while reusing the LuaEngine
		$parser->resetOutput();
		$module->invoke( 'future', $frame );
		$this->assertDeadline( '2026-05-20T00:00:00Z', $nowUtc, $parser->getOutput() );

		$parser->resetOutput();
		$module->invoke( 'day', $frame );
		$this->assertDeadline( '2026-05-11T00:00:00Z', $nowUtc, $parser->getOutput() );
	}

	public function testCrossInvokeIsolation() {
		$nowUtc = '2026-05-10T12:00:00Z';
		[ $engine, $parser, $frame ] = $this->initAt( $nowUtc );

		$this->extraModules['Module:DateMutator'] = '
		return {
			main = function ()
				local d = mw.date.getCurrentDate()
				pcall( function () d.year = 1999 end )
				pcall( function () d.leaked = "secret" end )
				local mt = getmetatable( d )
				if type( mt ) == "table" then
					mt.leaked = "mt"
				end
				return "ok"
			end
		}
		';
		$this->extraModules['Module:DateReader'] = '
		return {
			main = function ()
				local d = mw.date.getCurrentDate()
				return tostring( d.year ) .. ":" .. tostring( d.leaked )
			end
		}
		';

		$mutator = $engine->fetchModuleFromParser( Title::makeTitle( NS_MODULE, 'DateMutator' ) );
		$mutator->invoke( 'main', $frame );

		$parser->resetOutput();
		$reader = $engine->fetchModuleFromParser( Title::makeTitle( NS_MODULE, 'DateReader' ) );
		$this->assertSame( '2026:nil', $reader->invoke( 'main', $frame ) );
		$this->assertDeadline( '2027-01-01T00:00:00Z', $nowUtc, $parser->getOutput() );
	}

	public function testTTLIsCapped() {
		$nowUtc = '2026-05-10T12:00:00Z';
		[ $engine, $parser, $frame ] = $this->initAt( $nowUtc, 30 * 86400 );

		$this->extraModules['Module:MwDateCap'] = '
		local p = {}
		function p.far()
			return tostring( mw.date.getCurrentDate() < mw.date.new( 2026, 9, 1 ) )
		end
		function p.farThenNear()
			local a = mw.date.getCurrentDate() < mw.date.new( 2026, 9, 1 )
			local b = mw.date.getCurrentDate() < mw.date.new( 2026, 5, 20 )
			return tostring( a ) .. tostring( b )
		end
		function p.nearThenFar()
			local a = mw.date.getCurrentDate() < mw.date.new( 2026, 5, 20 )
			local b = mw.date.getCurrentDate() < mw.date.new( 2026, 9, 1 )
			return tostring( a ) .. tostring( b )
		end
		return p
		';

		$module = $engine->fetchModuleFromParser( Title::makeTitle( NS_MODULE, 'MwDateCap' ) );

		$module->invoke( 'far', $frame );
		$po = $parser->getOutput();
		$this->assertSame( 30 * 86400, $po->getCacheExpiry(),
			'An expiry later than $wgParserCacheExpireTime must be capped' );
		$this->assertFalse( $po->hasReducedExpiry() );

		$parser->resetOutput();
		$module->invoke( 'farThenNear', $frame );
		$this->assertDeadline( '2026-05-20T00:00:00Z', $nowUtc, $parser->getOutput() );

		$parser->resetOutput();
		$module->invoke( 'nearThenFar', $frame );
		$this->assertDeadline( '2026-05-20T00:00:00Z', $nowUtc, $parser->getOutput() );
	}
}
