<?php

namespace MediaWiki\Extension\Scribunto\Tests\Engines\LuaCommon;

/**
 * @covers \MediaWiki\Extension\Scribunto\Engines\LuaCommon\DateLibrary
 * @group Lua
 * @group LuaSandbox
 * @group Database
 */
class DateLibrarySandboxTest extends DateLibraryTestBase {
	protected function getEngineName(): string {
		return 'LuaSandbox';
	}
}
