<?php

namespace MediaWiki\MassMessage;

use MediaWiki\Content\ContentHandler;
use MediaWiki\Title\Title;

/**
 * Tests for the API module to edit a MassMessage delivery list.
 * @group API
 * @group Database
 * @group medium
 * @covers \MediaWiki\MassMessage\Api\ApiEditMassMessageList
 */
class ApiEditMassMessageListTest extends MassMessageApiTestCase {

	/** @var string */
	protected static $spamlist = 'ApiEditMMListTest_spamlist';

	protected function setUp(): void {
		parent::setUp();
		$title = Title::makeTitle( NS_MAIN, self::$spamlist );
		$services = $this->getServiceContainer();
		$page = $services->getWikiPageFactory()->newFromTitle( $title );
		$content = $services->getContentHandlerFactory()->getContentHandler( 'MassMessageListContent' )
			->makeEmptyContent();
		$page->doUserEditContent( $content, $this->getTestSysop()->getUser(), 'summary' );

		$this->mergeMwGlobalArrayValue(
			'wgMassMessageWikiAliases', [
				'en.wikipedia.org' => 'enwiki'
			]
		);
	}

	public function testAdd() {
		$sysop = $this->getTestSysop()->getUser();
		$result = $this->doApiRequestWithToken( [
			'action' => 'editmassmessagelist',
			'spamlist' => self::$spamlist,
			'add' => 'A|A|A@en.wikipedia.org|_|_|A@invalid.org|_@invalid.org'
		], null, $sysop );
		$expected = [ 'editmassmessagelist' => [
			'result' => 'Done',
			'added' => [
				[ 'title' => 'A', 'missing' => '' ],
				[ 'title' => 'A', 'site' => 'en.wikipedia.org' ]
			],
			'invalidadd' => [
				[ '*' => '_', 'invalidtitle' => '' ],
				[ '*' => 'A@invalid.org', 'invalidsite' => '' ],
				[ '*' => '_@invalid.org', 'invalidtitle' => '', 'invalidsite' => '' ]
			]
		] ];
		$this->assertEquals( $expected, $result[0] );
	}

	public function testRemove() {
		$sysop = $this->getTestSysop()->getUser();
		$content = ContentHandler::makeContent(
			'{"description":"","targets":[{"title":"B"},{"title":"A","site":"en.wikipedia.org"}]}',
			null,
			'MassMessageListContent'
		);
		$page = $this->getServiceContainer()->getWikiPageFactory()
			->newFromTitle( Title::makeTitle( NS_MAIN, self::$spamlist ) );
		$page->doUserEditContent( $content, $sysop, 'summary' );
		$result = $this->doApiRequestWithToken( [
			'action' => 'editmassmessagelist',
			'spamlist' => self::$spamlist,
			'remove' => 'A|A|B|B|A@en.wikipedia.org|_'
		], null, $sysop );
		$expected = [ 'editmassmessagelist' => [
			'result' => 'Done',
			'removed' => [
				[ 'title' => 'B' ],
				[ 'title' => 'A', 'site' => 'en.wikipedia.org' ]
			],
			'invalidremove' => [
				'A',
				'_'
			]
		] ];
		$this->assertEquals( $expected, $result[0] );
	}

	public function testAddDescription() {
		$content = ContentHandler::makeContent(
			'{"description":"","targets":[{"title":"B"},{"title":"A","site":"en.wikipedia.org"}]}',
			null,
			'MassMessageListContent'
		);
		$page = $this->getServiceContainer()->getWikiPageFactory()
			->newFromTitle( Title::makeTitle( NS_MAIN, self::$spamlist ) );
		$page->doUserEditContent( $content, $this->getTestSysop()->getUser(), 'summary' );
		$result = $this->doApiRequestWithToken( [
			'action' => 'editmassmessagelist',
			'spamlist' => self::$spamlist,
			'description' => 'example description 123'
		] );
		$expected = [ 'editmassmessagelist' => [
			'result' => 'Success',
			'description' => 'example description 123'
		] ];
		$this->assertEquals( $expected, $result[0] );
	}

	public function testChangeDescription() {
		$content = ContentHandler::makeContent(
			'{"description":"example description 456",
                        "targets":[{"title":"B"},{"title":"A","site":"en.wikipedia.org"}]}',
			null,
			'MassMessageListContent'
		);
		$page = $this->getServiceContainer()->getWikiPageFactory()
			->newFromTitle( Title::makeTitle( NS_MAIN, self::$spamlist ) );
		$page->doUserEditContent( $content, $this->getTestSysop()->getUser(), 'summary' );
		$result = $this->doApiRequestWithToken( [
			'action' => 'editmassmessagelist',
			'spamlist' => self::$spamlist,
			'description' => 'example description 456'
		] );
		$expected = [ 'editmassmessagelist' => [
			'result' => 'Done',
			'invaliddescription' => 'example description 456'
		] ];
		$this->assertEquals( $expected, $result[0] );
	}

	public function testMixed() {
		$sysop = $this->getTestSysop()->getUser();
		$content = ContentHandler::makeContent(
			'{"description":"","targets":[{"title":"B"},{"title":"A","site":"en.wikipedia.org"}]}',
			null,
			'MassMessageListContent'
		);
		$page = $this->getServiceContainer()->getWikiPageFactory()
			->newFromTitle( Title::makeTitle( NS_MAIN, self::$spamlist ) );
		$page->doUserEditContent( $content, $sysop, 'summary' );
		$result = $this->doApiRequestWithToken( [
			'action' => 'editmassmessagelist',
			'spamlist' => self::$spamlist,
			'add' => 'B|C|D',
			'remove' => 'A@en.wikipedia.org|B|C',
			'description' => 'example description 789'
		], null, $sysop );

		$expected = [ 'editmassmessagelist' => [
			'result' => 'Success',
			'added' => [
				[ 'title' => 'D', 'missing' => '' ]
			],
			'removed' => [
				[ 'title' => 'B' ],
				[ 'title' => 'A', 'site' => 'en.wikipedia.org' ]
			],
			'description' => 'example description 789'
		] ];
		$this->assertEquals( $expected, $result[0] );
	}

	public function testCustomSummary() {
		$sysop = $this->getTestSysop()->getUser();
		$customSummary = 'Added [[User talk:Fancy Refrigerator]] (userRightsManager)';
		$result = $this->doApiRequestWithToken( [
			'action' => 'editmassmessagelist',
			'spamlist' => self::$spamlist,
			'add' => 'User talk:Fancy Refrigerator',
			'summary' => $customSummary,
		], null, $sysop );

		$expected = [ 'editmassmessagelist' => [
			'result' => 'Success',
			'added' => [
				[ 'title' => 'User talk:Fancy Refrigerator', 'missing' => '' ],
			],
		] ];
		$this->assertEquals( $expected, $result[0] );

		$rev = $this->getServiceContainer()->getRevisionLookup()
			->getRevisionByTitle( Title::makeTitle( NS_MAIN, self::$spamlist ) );
		$this->assertSame( $customSummary, $rev->getComment()->text );
	}

	public function testEmptySummaryFallsBackToGenerated() {
		$sysop = $this->getTestSysop()->getUser();
		$result = $this->doApiRequestWithToken( [
			'action' => 'editmassmessagelist',
			'spamlist' => self::$spamlist,
			'add' => 'User talk:GeneratedSummaryTarget',
			'summary' => '',
		], null, $sysop );

		$this->assertSame( 'Success', $result[0]['editmassmessagelist']['result'] );

		$rev = $this->getServiceContainer()->getRevisionLookup()
			->getRevisionByTitle( Title::makeTitle( NS_MAIN, self::$spamlist ) );
		// Empty summary should not override the generated one
		$this->assertNotSame( '', $rev->getComment()->text );
		$this->assertStringContainsString(
			'GeneratedSummaryTarget',
			$rev->getComment()->text
		);
	}

	public function testWhitespaceOnlySummaryFallsBackToGenerated() {
		$sysop = $this->getTestSysop()->getUser();
		$result = $this->doApiRequestWithToken( [
			'action' => 'editmassmessagelist',
			'spamlist' => self::$spamlist,
			'add' => 'User talk:WhitespaceSummaryTarget',
			'summary' => '  ',
		], null, $sysop );

		$this->assertSame( 'Success', $result[0]['editmassmessagelist']['result'] );

		$rev = $this->getServiceContainer()->getRevisionLookup()
			->getRevisionByTitle( Title::makeTitle( NS_MAIN, self::$spamlist ) );
		// Whitespace-only summary is trimmed to empty and must not override the generated one
		// (action=edit would also trim, otherwise producing an empty summary).
		$this->assertNotSame( '', $rev->getComment()->text );
		$this->assertNotSame( '  ', $rev->getComment()->text );
		$this->assertStringContainsString(
			'WhitespaceSummaryTarget',
			$rev->getComment()->text
		);
	}
}
