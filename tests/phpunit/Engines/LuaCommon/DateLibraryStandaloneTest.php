<?php

namespace MediaWiki\Extension\Scribunto\Tests\Engines\LuaCommon;

/**
 * @covers \MediaWiki\Extension\Scribunto\Engines\LuaCommon\DateLibrary
 * @group Lua
 * @group LuaStandalone
 * @group Standalone
 * @group Database
 */
class DateLibraryStandaloneTest extends DateLibraryTestBase {
	protected function getEngineName(): string {
		return 'LuaStandalone';
	}
}
