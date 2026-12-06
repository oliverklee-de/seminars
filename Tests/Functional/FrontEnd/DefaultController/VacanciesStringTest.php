<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Tests\Functional\FrontEnd\DefaultController;

use OliverKlee\Oelib\Configuration\ConfigurationRegistry;
use OliverKlee\Oelib\Configuration\DummyConfiguration;
use OliverKlee\Oelib\Testing\TestingFramework;
use OliverKlee\Seminars\Domain\Model\Event\EventInterface;
use OliverKlee\Seminars\OldModel\LegacyEvent;
use OliverKlee\Seminars\Tests\Functional\FrontEnd\Fixtures\TestingDefaultController;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\DateTimeAspect;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;
use TYPO3\CMS\Frontend\Controller\TypoScriptFrontendController;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * @covers \OliverKlee\Seminars\FrontEnd\DefaultController
 * @covers \OliverKlee\Seminars\Templating\TemplateHelper
 */
final class VacanciesStringTest extends FunctionalTestCase
{
    private const FIXTURES_PATH = __DIR__ . '/Fixtures/VacanciesString';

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

    private TestingFramework $testingFramework;

    private TestingDefaultController $subject;

    private DummyConfiguration $sharedConfiguration;

    private int $nowAsUnixTimestamp;

    private int $systemFolderPid;

    protected function setUp(): void
    {
        parent::setUp();

        $now = new \DateTimeImmutable('2018-04-26 12:42:23');
        $this->get(Context::class)->setAspect('date', new DateTimeAspect($now));
        $this->nowAsUnixTimestamp = $now->getTimestamp();

        $this->testingFramework = $this->get(TestingFramework::class);

        $this->sharedConfiguration = new DummyConfiguration();
        $this->sharedConfiguration->setAsInteger('showVacanciesThreshold', 10);
        $this->get(ConfigurationRegistry::class)->set('plugin.tx_seminars', $this->sharedConfiguration);

        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationPage.csv');
        $this->testingFramework->createFakeFrontEnd(1);
        $this->systemFolderPid = $this->testingFramework->createSystemFolder();

        $frontEndController = $GLOBALS['TSFE'] ?? null;
        self::assertInstanceOf(TypoScriptFrontendController::class, $frontEndController);
        $subject = new TestingDefaultController();
        $subject->setContentObjectRenderer($frontEndController->cObj);
        $subject->init([]);
        $subject->setUpDependencies();
        $this->subject = $subject;
    }

    /**
     * @test
     */
    public function createVacanciesStringForCanceledEventWithVacanciesReturnsEmptyString(): void
    {
        $event = $this->createEvent(['cancelled' => EventInterface::STATUS_CANCELED]);

        self::assertSame('', $this->subject->createVacanciesString($event));
    }

    /**
     * @test
     */
    public function createVacanciesStringWithoutRegistrationNeededReturnsEmptyString(): void
    {
        $event = $this->createEvent(['needs_registration' => 0]);

        self::assertSame('', $this->subject->createVacanciesString($event));
    }

    /**
     * @test
     */
    public function createVacanciesStringForNonZeroVacanciesAndPastDeadlineReturnsEmptyString(): void
    {
        $event = $this->createEvent(['deadline_registration' => $this->nowAsUnixTimestamp - 10000]);

        self::assertSame('', $this->subject->createVacanciesString($event));
    }

    /**
     * @test
     */
    public function createVacanciesStringForNonZeroVacanciesBelowThresholdReturnsNumberOfVacancies(): void
    {
        $event = $this->createEvent();

        self::assertSame('5', $this->subject->createVacanciesString($event));
    }

    /**
     * @test
     */
    public function createVacanciesStringForNoVacanciesReturnsFullyBooked(): void
    {
        $event = $this->createEvent(['offline_attendees' => 5]);

        self::assertSame(
            $this->translate('message_fullyBooked'),
            $this->subject->createVacanciesString($event),
        );
    }

    /**
     * @test
     */
    public function createVacanciesStringForVacanciesGreaterThanThresholdReturnsEnough(): void
    {
        $event = $this->createEvent(['attendees_max' => 42]);

        self::assertSame(
            $this->translate('message_enough'),
            $this->subject->createVacanciesString($event),
        );
    }

    /**
     * @test
     */
    public function createVacanciesStringForVacanciesEqualToThresholdReturnsEnough(): void
    {
        $this->sharedConfiguration->setAsInteger('showVacanciesThreshold', 42);
        $event = $this->createEvent(['attendees_max' => 42]);

        self::assertSame(
            $this->translate('message_enough'),
            $this->subject->createVacanciesString($event),
        );
    }

    /**
     * @test
     */
    public function createVacanciesStringForUnlimitedVacanciesAndZeroRegistrationsReturnsEnough(): void
    {
        $event = $this->createEvent(['attendees_max' => 0]);

        self::assertSame(
            $this->translate('message_enough'),
            $this->subject->createVacanciesString($event),
        );
    }

    /**
     * @test
     */
    public function createVacanciesStringForUnlimitedVacanciesAndOneRegistrationReturnsEnough(): void
    {
        $event = $this->createEvent(['attendees_max' => 0, 'offline_attendees' => 1]);

        self::assertSame(
            $this->translate('message_enough'),
            $this->subject->createVacanciesString($event),
        );
    }

    /**
     * @param array<string, int> $properties
     */
    private function createEvent(array $properties = []): LegacyEvent
    {
        $uid = $this->testingFramework->createRecord(
            'tx_seminars_seminars',
            \array_merge(
                [
                    'pid' => $this->systemFolderPid,
                    'title' => 'A test event',
                    'begin_date' => $this->nowAsUnixTimestamp + 10000,
                    'end_date' => $this->nowAsUnixTimestamp + 20000,
                    'needs_registration' => 1,
                    'attendees_max' => 5,
                    'offline_attendees' => 0,
                ],
                $properties,
            ),
        );

        $event = LegacyEvent::fromUid($uid);
        self::assertInstanceOf(LegacyEvent::class, $event);

        return $event;
    }

    private function translate(string $key): string
    {
        $translation = LocalizationUtility::translate($key, 'seminars');
        self::assertIsString($translation);

        return $translation;
    }
}
