<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Tests\Functional\FrontEnd\DefaultController;

use OliverKlee\Oelib\Testing\TestingFramework;
use OliverKlee\Seminars\OldModel\LegacyEvent;
use OliverKlee\Seminars\Tests\Functional\FrontEnd\Fixtures\TestingDefaultController;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;
use TYPO3\CMS\Frontend\Controller\TypoScriptFrontendController;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * @covers \OliverKlee\Seminars\FrontEnd\DefaultController
 * @covers \OliverKlee\Seminars\Templating\TemplateHelper
 */
final class RegistrationLinkTest extends FunctionalTestCase
{
    private const FIXTURES_PATH = __DIR__ . '/Fixtures/RegistrationLink';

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

    protected function setUp(): void
    {
        parent::setUp();

        $this->testingFramework = $this->get(TestingFramework::class);
    }

    private function buildSubject(): TestingDefaultController
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationPage.csv');
        $this->testingFramework->createFakeFrontEnd(1);

        $frontEndController = $GLOBALS['TSFE'] ?? null;
        self::assertInstanceOf(TypoScriptFrontendController::class, $frontEndController);
        $subject = new TestingDefaultController();
        $subject->setContentObjectRenderer($frontEndController->cObj);
        $subject->init(['registerPID' => 3]);
        $subject->setUpDependencies();

        return $subject;
    }

    /**
     * @test
     */
    public function getRegistrationLinkWithEventWithVacanciesReturnsLinkToRegistrationPage(): void
    {
        $subject = $this->buildSubject();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventWithVacancies.csv');
        $event = LegacyEvent::fromUid(1);
        self::assertInstanceOf(LegacyEvent::class, $event);

        $result = $subject->getRegistrationLink($event);

        self::assertStringContainsString('/registration', $result);
    }

    /**
     * @test
     */
    public function getRegistrationLinkWithEventWithVacanciesReturnsLinkWithEventUid(): void
    {
        $subject = $this->buildSubject();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventWithVacancies.csv');
        $event = LegacyEvent::fromUid(1);
        self::assertInstanceOf(LegacyEvent::class, $event);

        $result = $subject->getRegistrationLink($event);

        self::assertStringContainsString('%5Bevent%5D=1', $result);
    }

    /**
     * @test
     */
    public function getRegistrationLinkWithFullyBookedEventReturnsEmptyString(): void
    {
        $subject = $this->buildSubject();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/FullyBookedEvent.csv');
        $event = LegacyEvent::fromUid(1);
        self::assertInstanceOf(LegacyEvent::class, $event);

        $result = $subject->getRegistrationLink($event);

        self::assertSame('', $result);
    }

    /**
     * @test
     */
    public function getRegistrationLinkWithEventWithUnlimitedVacanciesReturnsLinkWithEventUid(): void
    {
        $subject = $this->buildSubject();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventWithUnlimitedVacancies.csv');
        $event = LegacyEvent::fromUid(1);
        self::assertInstanceOf(LegacyEvent::class, $event);

        $result = $subject->getRegistrationLink($event);

        self::assertStringContainsString('%5Bevent%5D=1', $result);
    }

    /**
     * @test
     */
    public function getRegistrationLinkWithFullyBookedEventWithQueueReturnsLinkWithEventUid(): void
    {
        $subject = $this->buildSubject();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/FullyBookedEventWithQueue.csv');
        $event = LegacyEvent::fromUid(1);
        self::assertInstanceOf(LegacyEvent::class, $event);

        $result = $subject->getRegistrationLink($event);

        self::assertStringContainsString('%5Bevent%5D=1', $result);
    }

    /**
     * @test
     */
    public function getLinkToRegistrationPageCreatesLinkToRegistrationPageWithEventUid(): void
    {
        $subject = $this->buildSubject();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventWithVacancies.csv');
        $event = LegacyEvent::fromUid(1);
        self::assertInstanceOf(LegacyEvent::class, $event);

        $result = $subject->getLinkToRegistrationPage($event);

        self::assertStringContainsString('/registration', $result);
        self::assertStringContainsString('%5Bevent%5D=1', $result);
    }

    /**
     * @test
     */
    public function getLinkToRegistrationPageWithSeparateDetailsPageCreatesLinkToRegistrationPage(): void
    {
        $subject = $this->buildSubject();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventWithVacanciesWithSeparateDetailsPage.csv');
        $event = LegacyEvent::fromUid(1);
        self::assertInstanceOf(LegacyEvent::class, $event);

        $result = $subject->getLinkToRegistrationPage($event);

        self::assertStringContainsString('/registration', $result);
        self::assertStringContainsString('%5Bevent%5D=1', $result);
    }

    /**
     * @test
     */
    public function getLinkToRegistrationPageWithEventWithoutDateCreatesPrebookingLabel(): void
    {
        $subject = $this->buildSubject();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventWithoutDate.csv');
        $event = LegacyEvent::fromUid(1);
        self::assertInstanceOf(LegacyEvent::class, $event);

        $result = $subject->getLinkToRegistrationPage($event);

        $label = LocalizationUtility::translate('label_onlinePrebooking', 'seminars');
        self::assertIsString($label);
        self::assertStringContainsString($label, $result);
    }

    /**
     * @test
     */
    public function getLinkToRegistrationPageWithFullyBookedWithoutDateCreatesRegistrationLabel(): void
    {
        $subject = $this->buildSubject();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/FullyBookedEventWithoutDate.csv');
        $event = LegacyEvent::fromUid(1);
        self::assertInstanceOf(LegacyEvent::class, $event);

        $result = $subject->getLinkToRegistrationPage($event);

        $label = LocalizationUtility::translate('label_onlineRegistration', 'seminars');
        self::assertIsString($label);
        self::assertStringContainsString($label, $result);
    }

    /**
     * @test
     */
    public function getLinkToRegistrationPageWithFullyBookedWithQueueCreatesQueueLabel(): void
    {
        $subject = $this->buildSubject();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/FullyBookedEventWithQueue.csv');
        $event = LegacyEvent::fromUid(1);
        self::assertInstanceOf(LegacyEvent::class, $event);

        $result = $subject->getLinkToRegistrationPage($event);

        $label = LocalizationUtility::translate('label_onlineRegistrationOnQueue', 'seminars');
        self::assertIsString($label);
        self::assertStringContainsString($label, $result);
    }
}
