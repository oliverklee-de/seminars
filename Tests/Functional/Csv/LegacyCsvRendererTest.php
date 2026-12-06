<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Tests\Functional\Csv;

use OliverKlee\Oelib\Configuration\ConfigurationRegistry;
use OliverKlee\Oelib\Configuration\DummyConfiguration;
use OliverKlee\Oelib\Testing\TestingFramework;
use OliverKlee\Seminars\Csv\LegacyCsvRenderer;
use OliverKlee\Seminars\Tests\Unit\OldModel\Fixtures\TestingLegacyEvent;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\DateTimeAspect;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * @covers \OliverKlee\Seminars\Csv\LegacyCsvRenderer
 */
final class LegacyCsvRendererTest extends FunctionalTestCase
{
    private const SECONDS_PER_WEEK = 604800;

    protected array $testExtensionsToLoad = [
        'sjbr/static-info-tables',
        'oliverklee/feuserextrafields',
        'oliverklee/oelib',
        'oliverklee/seminars',
    ];

    protected array $coreExtensionsToLoad = [
        'typo3/cms-extensionmanager',
        'typo3/cms-install',
    ];

    private TestingLegacyEvent $legacyEvent;

    private LegacyCsvRenderer $subject;

    private TestingFramework $testingFramework;

    private int $nowAsUnixTimestamp;

    protected function setUp(): void
    {
        parent::setUp();

        // Make sure that the test results do not depend on the machine's PHP time zone.
        \date_default_timezone_set('UTC');

        $now = new \DateTimeImmutable('2018-04-26 12:42:23');
        $this->get(Context::class)->setAspect('date', new DateTimeAspect($now));
        $nowAsUnixTimestamp = $now->getTimestamp();
        \assert($nowAsUnixTimestamp > 0);
        $this->nowAsUnixTimestamp = $nowAsUnixTimestamp;

        $this->testingFramework = $this->get(TestingFramework::class);

        $configuration = new DummyConfiguration();
        $this->get(ConfigurationRegistry::class)->set('plugin.tx_seminars', $configuration);

        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->create('default');

        $uid = $this->testingFramework->createRecord(
            'tx_seminars_seminars',
            [
                'title' => 'a test event',
                'deadline_unregistration' => $this->nowAsUnixTimestamp + self::SECONDS_PER_WEEK,
                'attendees_min' => 5,
                'attendees_max' => 10,
                'object_type' => 0,
                'queue_size' => 0,
                'needs_registration' => 1,
            ],
        );
        $this->legacyEvent = new TestingLegacyEvent($uid);

        $this->subject = $this->get(LegacyCsvRenderer::class);
    }

    protected function tearDown(): void
    {
        $this->testingFramework->cleanUpWithoutDatabase();

        parent::tearDown();
    }

    /**
     * @test
     */
    public function isAvailableViaContainer(): void
    {
        self::assertInstanceOf(LegacyCsvRenderer::class, $this->get(LegacyCsvRenderer::class));
    }

    /**
     * @test
     */
    public function renderEventValuesForTitleGivenReturnsTitle(): void
    {
        self::assertStringContainsString(
            $this->legacyEvent->getTitle(),
            $this->subject->renderEventValues($this->legacyEvent, 'title'),
        );
    }

    /**
     * @test
     */
    public function renderEventValuesForTitleGivenReturnsLabelForTitle(): void
    {
        $label = LocalizationUtility::translate('label_title', 'seminars');
        self::assertIsString($label);

        self::assertStringContainsString(
            $label,
            $this->subject->renderEventValues($this->legacyEvent, 'title'),
        );
    }

    /**
     * @test
     */
    public function renderEventValuesForTitleGivenReturnsTitleWithLineFeedAtEndOfLine(): void
    {
        self::assertMatchesRegularExpression(
            '/\\n$/',
            $this->subject->renderEventValues($this->legacyEvent, 'title'),
        );
    }

    /**
     * @test
     */
    public function renderEventValuesForTitleAndDescriptionGivenReturnsTitleAndDescription(): void
    {
        $this->legacyEvent->setDescription('foo bar');

        self::assertMatchesRegularExpression(
            '/.*' . $this->legacyEvent->getTitle() . '.*\\n.*'
            . $this->legacyEvent->getRecordPropertyString('description') . '/',
            $this->subject->renderEventValues($this->legacyEvent, 'title,description'),
        );
    }

    /**
     * @test
     */
    public function renderEventValuesForEventWithoutDescriptionAndDescriptionGivenReturnsDescriptionLabelWithColonsAndLineFeed(
    ): void {
        $this->legacyEvent->setDescription('');

        self::assertStringContainsString(
            ":\n",
            $this->subject->renderEventValues($this->legacyEvent, 'description'),
        );
    }

    /**
     * @test
     */
    public function renderEventValuesForEventWithNoVacanciesAndVacanciesGivenReturnsVacanciesLabelWithNumber(): void
    {
        $this->legacyEvent->setNumberOfAttendances(2);
        $this->legacyEvent->setAttendancesMax(2);
        $this->legacyEvent->setNeedsRegistration(true);
        $label = LocalizationUtility::translate('label_vacancies', 'seminars');
        self::assertIsString($label);

        self::assertSame(
            $label . ": 0\n",
            $this->subject->renderEventValues($this->legacyEvent, 'vacancies'),
        );
    }

    /**
     * @test
     */
    public function renderEventValuesForEventWithOneVacancyAndVacanciesGivenReturnsNumberOfVacancies(): void
    {
        $this->legacyEvent->setNumberOfAttendances(1);
        $this->legacyEvent->setAttendancesMax(2);
        $this->legacyEvent->setNeedsRegistration(true);
        $label = LocalizationUtility::translate('label_vacancies', 'seminars');
        self::assertIsString($label);

        self::assertSame(
            $label . ": 1\n",
            $this->subject->renderEventValues($this->legacyEvent, 'vacancies'),
        );
    }

    /**
     * @test
     */
    public function renderEventValuesForEventWithUnlimitedVacanciesAndVacanciesGivenReturnsVacanciesUnlimitedString(
    ): void {
        $this->legacyEvent->setUnlimitedVacancies();
        $vacanciesLabel = LocalizationUtility::translate('label_vacancies', 'seminars');
        self::assertIsString($vacanciesLabel);
        $unlimitedLabel = LocalizationUtility::translate('label_unlimited', 'seminars');
        self::assertIsString($unlimitedLabel);

        self::assertSame(
            $vacanciesLabel . ': ' . $unlimitedLabel . "\n",
            $this->subject->renderEventValues($this->legacyEvent, 'vacancies'),
        );
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    public function renderableEventFieldsDataProvider(): array
    {
        $fields = [
            'uid',
            'event_type',
            'title',
            'subtitle',
            'titleanddate',
            'date',
            'time',
            'accreditation_number',
            'credit_points',
            'room',
            'place',
            'speakers',
            'price_regular',
            'price_regular_early',
            'price_special',
            'price_special_early',
            'allows_multiple_registrations',
            'attendees',
            'attendees_min',
            'attendees_max',
            'vacancies',
            'enough_attendees',
            'is_full',
            'notes',
        ];

        $result = [];
        foreach ($fields as $field) {
            $result[$field] = [$field];
        }

        return $result;
    }

    /**
     * @test
     *
     * @param non-empty-string $fieldName
     *
     * @dataProvider renderableEventFieldsDataProvider
     */
    public function renderEventValuesCreatesNoDoubleColonsAfterLabel(string $fieldName): void
    {
        $this->legacyEvent->setRecordPropertyString($fieldName, '1234 some value');

        $result = $this->subject->renderEventValues($this->legacyEvent, $fieldName);

        self::assertStringNotContainsString('::', $result);
    }
}
