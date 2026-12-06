<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Tests\Functional\Csv;

use OliverKlee\Oelib\Configuration\ConfigurationRegistry;
use OliverKlee\Oelib\Configuration\DummyConfiguration;
use OliverKlee\Oelib\Testing\TestingFramework;
use OliverKlee\Seminars\Csv\DownloadRegistrationListView;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\DateTimeAspect;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * @covers \OliverKlee\Seminars\Csv\DownloadRegistrationListView
 */
final class DownloadRegistrationListViewTest extends FunctionalTestCase
{
    private const FIXTURES_PATH = __DIR__ . '/Fixtures/DownloadRegistrationListView';

    protected array $coreExtensionsToLoad = [
        'typo3/cms-extensionmanager',
        'typo3/cms-install',
    ];

    protected array $testExtensionsToLoad = [
        'sjbr/static-info-tables',
        'oliverklee/feuserextrafields',
        'oliverklee/oelib',
        'oliverklee/seminars',
    ];

    private DownloadRegistrationListView $subject;

    private DummyConfiguration $configuration;

    private TestingFramework $testingFramework;

    private int $nowAsUnixTimestamp = 0;

    private int $eventUid = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testingFramework = $this->get(TestingFramework::class);

        $configurationRegistry = $this->get(ConfigurationRegistry::class);
        $configurationRegistry->set('plugin', new DummyConfiguration());
        $this->configuration = new DummyConfiguration();
        $configurationRegistry->set('plugin.tx_seminars', $this->configuration);

        $this->subject = new DownloadRegistrationListView();
    }

    /**
     * @test
     */
    public function renderForEventWithoutRegistrationsHasHeadersOnly(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventWithoutRegistrations.csv');
        $this->subject->setPageUid(1);

        $this->configuration->setAsString('fieldsFromFeUserForCsv', '');
        $this->configuration->setAsString('fieldsFromAttendanceForCsv', 'uid');

        self::assertStringContainsString('tx_seminars_attendances.uid', $this->subject->render());
    }

    /**
     * @test
     */
    public function renderCanContainOneRegistrationUid(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventWithRegistration.csv');
        $this->subject->setPageUid(1);

        $this->configuration->setAsString('fieldsFromFeUserForCsv', '');
        $this->configuration->setAsString('fieldsFromAttendanceForCsv', 'uid');

        self::assertStringContainsString('1', $this->subject->render());
    }

    /**
     * @test
     */
    public function renderContainsFrontEndUserFieldsForDownload(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventWithRegistration.csv');
        $this->subject->setPageUid(1);

        $this->configuration->setAsString('fieldsFromFeUserForCsv', 'first_name');

        self::assertStringContainsString('John', $this->subject->render());
    }

    /**
     * @test
     */
    public function renderDoesNotContainFrontEndUserFieldsForEmail(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventWithRegistration.csv');
        $this->subject->setPageUid(1);

        $this->configuration->setAsString('fieldsFromFeUserForCsv', 'first_name');

        self::assertStringNotContainsString('Doe', $this->subject->render());
    }

    /**
     * @test
     */
    public function renderContainsRegistrationFieldsForDownload(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventWithRegistration.csv');
        $this->subject->setPageUid(1);

        $this->configuration->setAsString('fieldsFromAttendanceForCsv', 'known_from');

        self::assertStringContainsString('Google', $this->subject->render());
    }

    /**
     * @test
     */
    public function renderDoesNotContainRegistrationFieldsForEmail(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventWithRegistration.csv');
        $this->subject->setPageUid(1);

        $this->configuration->setAsString('fieldsFromAttendanceForCsv', 'known_from');

        self::assertStringNotContainsString('Looking forward to the event!', $this->subject->render());
    }

    /**
     * @test
     */
    public function renderDoesNotContainRegistrationOnQueue(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventWithQueueRegistration.csv');
        $this->subject->setPageUid(1);

        $this->configuration->setAsString('fieldsFromAttendanceForCsv', 'uid');

        self::assertStringNotContainsString('1', $this->subject->render());
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    public static function unavailableUserDataProvider(): array
    {
        return [
            'deleted' => ['EventWithRegistrationWithDeletedUser.csv'],
            'disabled' => ['EventWithRegistrationWithDisabledUser.csv'],
            'missing' => ['EventWithRegistrationWithMissingUser.csv'],
        ];
    }

    /**
     * @test
     *
     * @param non-empty-string $fixtureName
     *
     * @dataProvider unavailableUserDataProvider
     */
    public function renderForUnavailableUserRecordsSkipsUnavailableUsers(string $fixtureName): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/' . $fixtureName);
        $this->subject->setPageUid(1);

        $this->configuration->setAsString('fieldsFromFeUserForCsv', 'uid');
        $this->configuration->setAsString('fieldsFromAttendanceForCsv', '');

        self::assertSame("fe_users.uid\r\n", $this->subject->render());
    }

    /**
     * @test
     */
    public function renderForNoPageAndNoEventThrowsException(): void
    {
        $this->expectException(\BadMethodCallException::class);

        $subject = new DownloadRegistrationListView();

        self::assertSame(
            '',
            $subject->render(),
        );
    }

    /**
     * @test
     */
    public function renderCanContainTwoRegistrationUids(): void
    {
        $this->initializeRegistrationTestData();
        $this->configuration->setAsString('fieldsFromAttendanceForCsv', 'uid');

        $firstRegistrationUid = $this->testingFramework->createRecord(
            'tx_seminars_attendances',
            [
                'seminar' => $this->eventUid,
                'crdate' => $this->nowAsUnixTimestamp,
                'user' => $this->testingFramework->createFrontEndUser(),
            ],
        );
        $secondRegistrationUid = $this->testingFramework->createRecord(
            'tx_seminars_attendances',
            [
                'seminar' => $this->eventUid,
                'crdate' => $this->nowAsUnixTimestamp + 1,
                'user' => $this->testingFramework->createFrontEndUser(),
            ],
        );

        $registrationsList = $this->subject->render();
        self::assertStringContainsString(
            (string)$firstRegistrationUid,
            $registrationsList,
        );
        self::assertStringContainsString(
            (string)$secondRegistrationUid,
            $registrationsList,
        );
    }

    /**
     * @test
     */
    public function renderCanContainNameOfUser(): void
    {
        $this->initializeRegistrationTestData();
        $this->configuration->setAsString('fieldsFromFeUserForCsv', 'name');

        $frontEndUserUid = $this->testingFramework->createFrontEndUser('', ['name' => 'foo_user']);
        $this->testingFramework->createRecord(
            'tx_seminars_attendances',
            [
                'seminar' => $this->eventUid,
                'crdate' => $this->nowAsUnixTimestamp,
                'user' => $frontEndUserUid,
            ],
        );

        self::assertStringContainsString(
            'foo_user',
            $this->subject->render(),
        );
    }

    /**
     * @test
     */
    public function renderNotContainsUidOfRegistrationWithDeletedUser(): void
    {
        $this->initializeRegistrationTestData();
        $this->configuration->setAsString('fieldsFromAttendanceForCsv', 'uid');

        $frontEndUserUid = $this->testingFramework->createFrontEndUser('', ['deleted' => 1]);
        $registrationUid = $this->testingFramework->createRecord(
            'tx_seminars_attendances',
            [
                'seminar' => $this->eventUid,
                'crdate' => $this->nowAsUnixTimestamp,
                'user' => $frontEndUserUid,
            ],
        );

        self::assertStringNotContainsString(
            (string)$registrationUid,
            $this->subject->render(),
        );
    }

    /**
     * @test
     */
    public function renderNotContainsUidOfRegistrationWithInexistentUser(): void
    {
        $this->initializeRegistrationTestData();
        $this->configuration->setAsString('fieldsFromAttendanceForCsv', 'uid');

        $registrationUid = $this->testingFramework->createRecord(
            'tx_seminars_attendances',
            [
                'seminar' => $this->eventUid,
                'crdate' => $this->nowAsUnixTimestamp,
                'user' => 9999,
            ],
        );

        self::assertStringNotContainsString(
            (string)$registrationUid,
            $this->subject->render(),
        );
    }

    /**
     * @test
     */
    public function renderSeparatesLinesWithCarriageReturnAndLineFeed(): void
    {
        $this->initializeRegistrationTestData();
        $this->configuration->setAsString('fieldsFromAttendanceForCsv', 'uid');

        $firstRegistrationUid = $this->testingFramework->createRecord(
            'tx_seminars_attendances',
            [
                'seminar' => $this->eventUid,
                'crdate' => 1,
                'user' => $this->testingFramework->createFrontEndUser(),
            ],
        );
        $secondRegistrationUid = $this->testingFramework->createRecord(
            'tx_seminars_attendances',
            [
                'seminar' => $this->eventUid,
                'crdate' => 2,
                'user' => $this->testingFramework->createFrontEndUser(),
            ],
        );

        self::assertStringContainsString(
            "\r\n" . $firstRegistrationUid . "\r\n"
            . $secondRegistrationUid . "\r\n",
            $this->subject->render(),
        );
    }

    /**
     * @test
     */
    public function renderHasResultThatEndsWithCarriageReturnAndLineFeed(): void
    {
        $this->initializeRegistrationTestData();
        $this->configuration->setAsString('fieldsFromAttendanceForCsv', 'uid');

        $this->testingFramework->createRecord(
            'tx_seminars_attendances',
            [
                'seminar' => $this->eventUid,
                'crdate' => $this->nowAsUnixTimestamp,
                'user' => $this->testingFramework->createFrontEndUser(),
            ],
        );
        $this->testingFramework->createRecord(
            'tx_seminars_attendances',
            [
                'seminar' => $this->eventUid,
                'crdate' => $this->nowAsUnixTimestamp,
                'user' => $this->testingFramework->createFrontEndUser(),
            ],
        );

        self::assertMatchesRegularExpression(
            '/\\r\\n$/',
            $this->subject->render(),
        );
    }

    /**
     * @test
     */
    public function renderEscapesDoubleQuotes(): void
    {
        $this->initializeRegistrationTestData();
        $this->configuration->setAsString('fieldsFromAttendanceForCsv', 'uid,address');

        $this->testingFramework->createRecord(
            'tx_seminars_attendances',
            [
                'seminar' => $this->eventUid,
                'crdate' => $this->nowAsUnixTimestamp,
                'user' => $this->testingFramework->createFrontEndUser(),
                'address' => 'foo " bar',
            ],
        );

        self::assertStringContainsString(
            'foo "" bar',
            $this->subject->render(),
        );
    }

    /**
     * @test
     */
    public function renderNotEscapesRegularValues(): void
    {
        $this->initializeRegistrationTestData();
        $this->configuration->setAsString('fieldsFromAttendanceForCsv', 'address');

        $this->testingFramework->createRecord(
            'tx_seminars_attendances',
            [
                'seminar' => $this->eventUid,
                'crdate' => $this->nowAsUnixTimestamp,
                'user' => $this->testingFramework->createFrontEndUser(),
                'address' => 'foo " bar',
            ],
        );

        self::assertStringNotContainsString(
            '"foo bar"',
            $this->subject->render(),
        );
    }

    /**
     * @test
     */
    public function renderWrapsValuesWithSemicolonsInDoubleQuotes(): void
    {
        $this->initializeRegistrationTestData();
        $this->configuration->setAsString('fieldsFromAttendanceForCsv', 'address');

        $this->testingFramework->createRecord(
            'tx_seminars_attendances',
            [
                'seminar' => $this->eventUid,
                'crdate' => $this->nowAsUnixTimestamp,
                'user' => $this->testingFramework->createFrontEndUser(),
                'address' => 'foo ; bar',
            ],
        );

        self::assertStringContainsString(
            '"foo ; bar"',
            $this->subject->render(),
        );
    }

    /**
     * @test
     */
    public function renderWrapsValuesWithLineFeedsInDoubleQuotes(): void
    {
        $this->initializeRegistrationTestData();
        $this->configuration->setAsString('fieldsFromAttendanceForCsv', 'address');

        $this->testingFramework->createRecord(
            'tx_seminars_attendances',
            [
                'seminar' => $this->eventUid,
                'crdate' => $this->nowAsUnixTimestamp,
                'user' => $this->testingFramework->createFrontEndUser(),
                'address' => "foo\nbar",
            ],
        );

        self::assertStringContainsString(
            "\"foo\nbar\"",
            $this->subject->render(),
        );
    }

    /**
     * @test
     */
    public function renderWrapsValuesWithDoubleQuotesInDoubleQuotes(): void
    {
        $this->initializeRegistrationTestData();
        $this->configuration->setAsString('fieldsFromAttendanceForCsv', 'address');

        $this->testingFramework->createRecord(
            'tx_seminars_attendances',
            [
                'seminar' => $this->eventUid,
                'crdate' => $this->nowAsUnixTimestamp,
                'user' => $this->testingFramework->createFrontEndUser(),
                'address' => 'foo " bar',
            ],
        );

        self::assertStringContainsString(
            '"foo "" bar"',
            $this->subject->render(),
        );
    }

    /**
     * @test
     */
    public function renderSeparatesTwoValuesWithSemicolons(): void
    {
        $this->initializeRegistrationTestData();
        $this->configuration->setAsString('fieldsFromAttendanceForCsv', 'address,title');

        $this->testingFramework->createRecord(
            'tx_seminars_attendances',
            [
                'seminar' => $this->eventUid,
                'crdate' => $this->nowAsUnixTimestamp,
                'user' => $this->testingFramework->createFrontEndUser(),
                'address' => 'foo',
                'title' => 'test',
            ],
        );

        self::assertStringContainsString(
            'foo;test',
            $this->subject->render(),
        );
    }

    /**
     * @test
     */
    public function renderDoesNotWrapHeadlineFieldsInDoubleQuotes(): void
    {
        $this->initializeRegistrationTestData();
        $this->configuration->setAsString('fieldsFromAttendanceForCsv', 'address');

        $registrationsList = $this->subject->render();

        self::assertStringContainsString('tx_seminars_attendances.address', $registrationsList);
        self::assertStringNotContainsString('"tx_seminars_attendances.address"', $registrationsList);
    }

    /**
     * @test
     */
    public function renderSeparatesHeadlineFieldsWithSemicolons(): void
    {
        $this->initializeRegistrationTestData();
        $this->configuration->setAsString('fieldsFromAttendanceForCsv', 'address,title');

        self::assertStringContainsString(
            'tx_seminars_attendances.address;tx_seminars_attendances.title',
            $this->subject->render(),
        );
    }

    /**
     * @test
     */
    public function renderForConfigurationAttendanceCsvFieldsEmptyDoesNotAddSemicolonOnEndOfHeadline(): void
    {
        $this->initializeRegistrationTestData();
        $this->configuration->setAsString('fieldsFromFeUserForCsv', 'name');

        self::assertStringNotContainsString(
            'name;',
            $this->subject->render(),
        );
    }

    /**
     * @test
     */
    public function renderForConfigurationFeUserCsvFieldsEmptyDoesNotAddSemicolonAtBeginningOfHeadline(): void
    {
        $this->initializeRegistrationTestData();
        $this->configuration->setAsString('fieldsFromAttendanceForCsv', 'address');

        self::assertStringNotContainsString(
            ';address',
            $this->subject->render(),
        );
    }

    /**
     * @test
     */
    public function renderForBothConfigurationFieldsNotEmptyAddsSemicolonBetweenConfigurationFields(): void
    {
        $this->initializeRegistrationTestData();
        $this->configuration->setAsString('fieldsFromAttendanceForCsv', 'address');
        $this->configuration->setAsString('fieldsFromFeUserForCsv', 'name');

        self::assertStringContainsString('fe_users.name;tx_seminars_attendances.address', $this->subject->render());
    }

    /**
     * @test
     */
    public function renderForBothConfigurationFieldsEmptyAndSeparatorEnabledReturnsSeparatorMarkerAndEmptyLine(): void
    {
        $this->initializeRegistrationTestData();
        $this->configuration->setAsBoolean('addExcelSpecificSeparatorLineToCsv', true);

        self::assertSame(
            "sep=;\r\n\r\n",
            $this->subject->render(),
        );
    }

    /**
     * @test
     */
    public function renderForBothConfigurationFieldsEmptyAndSeparatorDisabledReturnsEmptyLine(): void
    {
        $this->initializeRegistrationTestData();
        $this->configuration->setAsBoolean('addExcelSpecificSeparatorLineToCsv', false);

        self::assertSame(
            "\r\n",
            $this->subject->render(),
        );
    }

    private function initializeRegistrationTestData(): void
    {
        $now = new \DateTimeImmutable('2018-04-26 12:42:23');
        $this->get(Context::class)->setAspect('date', new DateTimeAspect($now));
        $nowAsUnixTimestamp = $now->getTimestamp();
        \assert($nowAsUnixTimestamp > 0);
        $this->nowAsUnixTimestamp = $nowAsUnixTimestamp;

        $pageUid = $this->testingFramework->createSystemFolder();
        $this->eventUid = $this->testingFramework->createRecord(
            'tx_seminars_seminars',
            [
                'pid' => $pageUid,
                'begin_date' => $this->nowAsUnixTimestamp,
            ],
        );
        $this->subject->setEventUid($this->eventUid);
    }
}
