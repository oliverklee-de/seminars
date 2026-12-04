<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Tests\Functional\Service;

use OliverKlee\Oelib\Configuration\ConfigurationRegistry;
use OliverKlee\Oelib\Configuration\DummyConfiguration;
use OliverKlee\Oelib\Testing\TestingFramework;
use OliverKlee\Seminars\Domain\Model\Event\EventDateInterface;
use OliverKlee\Seminars\Domain\Model\Event\EventInterface;
use OliverKlee\Seminars\Domain\Model\Registration\Registration;
use OliverKlee\Seminars\Domain\Repository\Registration\RegistrationRepository;
use OliverKlee\Seminars\Model\FrontEndUser;
use OliverKlee\Seminars\OldModel\LegacyEvent;
use OliverKlee\Seminars\OldModel\LegacyRegistration;
use OliverKlee\Seminars\Service\RegistrationManager;
use OliverKlee\Seminars\Tests\Functional\FrontEnd\Fixtures\TestingDefaultController;
use OliverKlee\Seminars\Tests\Unit\Traits\EmailTrait;
use OliverKlee\Seminars\Tests\Unit\Traits\MakeInstanceTrait;
use Symfony\Component\Mime\Part\DataPart;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\DateTimeAspect;
use TYPO3\CMS\Core\Context\UserAspect;
use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Mail\MailMessage;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;
use TYPO3\CMS\Frontend\Authentication\FrontendUserAuthentication;
use TYPO3\CMS\Frontend\Controller\TypoScriptFrontendController;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * @covers \OliverKlee\Seminars\Service\RegistrationManager
 * @covers \OliverKlee\Seminars\Templating\TemplateHelper
 */
final class RegistrationManagerTest extends FunctionalTestCase
{
    use EmailTrait;
    use MakeInstanceTrait;

    private const ASSERTIONS_PATH = __DIR__ . '/Assertions/RegistrationManager';
    private const FIXTURES_PATH = __DIR__ . '/Fixtures/RegistrationManager';
    private const SHARED_FIXTURES_PATH = __DIR__ . '/Fixtures';
    private const EMAIL_TEMPLATE_PATH = 'EXT:seminars/Resources/Private/Templates/Mail/e-mail.html';

    /**
     * @var positive-int
     */
    private int $now;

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

    private Context $context;

    private RegistrationRepository $registrationRepository;

    private TestingFramework $testingFramework;

    private RegistrationManager $subject;

    private DummyConfiguration $configuration;

    /**
     * @var positive-int
     */
    private int $seminarUid;

    /**
     * @var positive-int
     */
    private int $organizerUid;

    protected function setUp(): void
    {
        parent::setUp();

        if ((new Typo3Version())->getMajorVersion() <= 11) {
            $this->importCSVDataSet(self::SHARED_FIXTURES_PATH . '/AdminBackEndUser.csv');
            $GLOBALS['LANG'] = $this
                ->get(LanguageServiceFactory::class)
                ->createFromUserPreferences($this->setUpBackendUser(1));
        }

        $context = $this->get(Context::class);
        $context->setAspect('date', new DateTimeAspect(new \DateTimeImmutable('2018-04-26 12:42:23')));
        $this->context = $context;
        $this->now = (int)$context->getPropertyFromAspect('date', 'timestamp');

        $configurationRegistry = $this->get(ConfigurationRegistry::class);
        $this->configuration = new DummyConfiguration(
            [
                'templateFile' => 'EXT:seminars/Resources/Private/Templates/Mail/e-mail.html',
            ],
        );
        $configurationRegistry->set('plugin.tx_seminars', $this->configuration);
        $configurationRegistry->set('plugin.tx_seminars._LOCAL_LANG.default', new DummyConfiguration());
        $configurationRegistry->set('config', new DummyConfiguration());
        $configurationRegistry->set('page.config', new DummyConfiguration());

        $this->registrationRepository = $this->get(RegistrationRepository::class);

        $this->testingFramework = $this->get(TestingFramework::class);

        $this->email = $this->createEmailMock();
        $secondEmail = $this->createEmailMock();
        $this->addMockedInstance(MailMessage::class, $this->email);
        $this->addMockedInstance(MailMessage::class, $secondEmail);

        $this->subject = $this->get(RegistrationManager::class);
    }

    protected function tearDown(): void
    {
        $this->testingFramework->cleanUpWithoutDatabase();

        // Purge the FIFO buffer of mocks
        GeneralUtility::makeInstance(MailMessage::class);
        GeneralUtility::makeInstance(MailMessage::class);

        parent::tearDown();
    }

    private function setUpFakeFrontEnd(): TestingDefaultController
    {
        $this->importCSVDataSet(self::SHARED_FIXTURES_PATH . '/RegistrationPage.csv');
        $this->testingFramework->createFakeFrontEnd(1);
        $frontendController = $GLOBALS['TSFE'] ?? null;
        self::assertInstanceOf(TypoScriptFrontendController::class, $frontendController);

        $defaultController = new TestingDefaultController();
        $defaultController->setContentObjectRenderer($frontendController->cObj);
        $defaultController->conf = ['registerPID' => '3'];

        return $defaultController;
    }

    /**
     * @param positive-int $uid
     */
    private function loginFrontEndUser(int $uid): void
    {
        $userAuthentication = $this->createStub(FrontendUserAuthentication::class);
        $userAuthentication->user = ['uid' => $uid];
        $userAspect = new UserAspect($userAuthentication);
        $this->context->setAspect('frontend.user', $userAspect);
    }

    /**
     * @param array<non-empty-string, string|int<0, max>> $additionalEventData
     */
    private function createEventWithOrganizer(array $additionalEventData = []): void
    {
        $this->organizerUid = $this->testingFramework->createRecord(
            'tx_seminars_organizers',
            [
                'title' => 'test organizer',
                'email' => 'mail@example.com',
            ],
        );
        $originalEventData = [
            'title' => 'test event',
            'subtitle' => 'juggling with burning chainsaws',
            'begin_date' => $this->now + 1000,
            'end_date' => $this->now + 2000,
            'attendees_min' => 1,
            'attendees_max' => 10,
            'needs_registration' => 1,
            'organizers' => 1,
        ];
        $eventData = \array_merge($originalEventData, $additionalEventData);
        $this->seminarUid = $this->testingFramework->createRecord('tx_seminars_seminars', $eventData);
        $this->testingFramework->createRelation(
            'tx_seminars_seminars_organizers_mm',
            $this->seminarUid,
            $this->organizerUid,
        );
    }

    /**
     * Returns and creates a registration.
     *
     * A new front-end user will be created and the event in $this->seminar will be used.
     *
     * @return LegacyRegistration the created registration
     */
    private function createRegistration(): LegacyRegistration
    {
        $frontEndUserUid = $this->testingFramework->createFrontEndUser(
            '',
            [
                'name' => 'Harry Callagan',
                'email' => 'foo@bar.com',
            ],
        );

        $registrationUid = $this->testingFramework->createRecord(
            'tx_seminars_attendances',
            [
                'seminar' => $this->seminarUid,
                'user' => $frontEndUserUid,
                'food' => 'something nice to eat',
                'accommodation' => 'a nice, dry place',
                'interests' => 'learning Ruby on Rails',
            ],
        );

        return new LegacyRegistration($registrationUid);
    }

    /**
     * @return non-empty-string
     */
    private function formatDateForCalendar(int $dateAsUnixTimeStamp): string
    {
        return \date('Ymd\\THis', $dateAsUnixTimeStamp);
    }

    /**
     * @test
     */
    public function canBeCreatedWithMakeInstance(): void
    {
        $instance = GeneralUtility::makeInstance(RegistrationManager::class);

        self::assertInstanceOf(RegistrationManager::class, $instance);
    }

    /**
     * @test
     */
    public function isAvailableViaContainer(): void
    {
        self::assertInstanceOf(RegistrationManager::class, $this->get(RegistrationManager::class));
    }

    // Tests concerning notifyOrganizers

    /**
     * @test
     */
    public function notifyOrganizersForEventWithOneVacancyShowsVacanciesLabelWithVacancyNumber(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/notifyOrganizers/RegistrationForEventWithOneVacancy.csv',
        );
        $this->addMockedInstance(MailMessage::class, $this->email);
        $registration = LegacyRegistration::fromUid(1);
        self::assertInstanceOf(LegacyRegistration::class, $registration);

        $this->configuration->setAsBoolean('sendNotification', true);
        $this->configuration->setAsString('templateFile', self::EMAIL_TEMPLATE_PATH);
        $this->configuration->setAsString('showSeminarFieldsInNotificationMail', 'vacancies');

        $this->subject->notifyOrganizers($registration);

        $label = LocalizationUtility::translate('label_vacancies', 'seminars');
        self::assertIsString($label);
        $labelExpression = '/' . $label . ': 1\\n*$/';
        self::assertMatchesRegularExpression($labelExpression, $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyOrganizersForOnSiteRegistationContainsOnSiteLabel(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/notifyOrganizers/OnSiteRegistration.csv');
        $this->configuration->setAsString('showAttendanceFieldsInNotificationMail', 'attendance_mode');
        $this->addMockedInstance(MailMessage::class, $this->email);
        $registration = LegacyRegistration::fromUid(1);
        self::assertInstanceOf(LegacyRegistration::class, $registration);

        $this->configuration->setAsBoolean('sendNotification', true);
        $this->configuration->setAsString('templateFile', self::EMAIL_TEMPLATE_PATH);
        $this->configuration->setAsString('showSeminarFieldsInNotificationMail', 'vacancies');

        $this->subject->notifyOrganizers($registration);

        $label = LocalizationUtility::translate('label_attendance_mode.onSite', 'seminars');
        self::assertIsString($label);
        $emailBody = $this->extractTextBodyFromEmail($this->email);
        self::assertStringContainsString($label, $emailBody);
    }

    /**
     * @test
     */
    public function notifyOrganizersForOnlineRegistationContainsOnlineLabel(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/notifyOrganizers/OnlineRegistration.csv');
        $this->configuration->setAsString('showAttendanceFieldsInNotificationMail', 'attendance_mode');
        $this->addMockedInstance(MailMessage::class, $this->email);
        $registration = LegacyRegistration::fromUid(1);
        self::assertInstanceOf(LegacyRegistration::class, $registration);

        $this->configuration->setAsBoolean('sendNotification', true);
        $this->configuration->setAsString('templateFile', self::EMAIL_TEMPLATE_PATH);
        $this->configuration->setAsString('showSeminarFieldsInNotificationMail', 'vacancies');

        $this->subject->notifyOrganizers($registration);

        $label = LocalizationUtility::translate('label_attendance_mode.online', 'seminars');
        self::assertIsString($label);
        $emailBody = $this->extractTextBodyFromEmail($this->email);
        self::assertStringContainsString($label, $emailBody);
    }

    // Tests concerning getRegistrationLink

    /**
     * @test
     */
    public function getRegistrationLinkWithEventWithVacanciesReturnsLinkToRegistrationPage(): void
    {
        $plugin = $this->setUpFakeFrontEnd();

        $this->importCSVDataSet(self::SHARED_FIXTURES_PATH . '/EventWithVacancies.csv');
        $event = LegacyEvent::fromUid(1);
        self::assertInstanceOf(LegacyEvent::class, $event);

        $result = $this->subject->getRegistrationLink($plugin, $event);

        self::assertStringContainsString('/registration', $result);
    }

    /**
     * @test
     */
    public function getRegistrationLinkWithEventWithVacanciesReturnsLinkWithEventUid(): void
    {
        $plugin = $this->setUpFakeFrontEnd();

        $this->importCSVDataSet(self::SHARED_FIXTURES_PATH . '/EventWithVacancies.csv');
        $event = LegacyEvent::fromUid(1);
        self::assertInstanceOf(LegacyEvent::class, $event);

        $result = $this->subject->getRegistrationLink($plugin, $event);

        self::assertStringContainsString('%5Bevent%5D=1', $result);
    }

    /**
     * @test
     */
    public function getRegistrationLinkWithFullyBookedEventReturnsEmptyString(): void
    {
        $plugin = $this->setUpFakeFrontEnd();

        $this->importCSVDataSet(self::SHARED_FIXTURES_PATH . '/FullyBookedEvent.csv');
        $event = LegacyEvent::fromUid(1);
        self::assertInstanceOf(LegacyEvent::class, $event);

        $result = $this->subject->getRegistrationLink($plugin, $event);

        self::assertSame('', $result);
    }

    /**
     * @test
     */
    public function getRegistrationLinkWithEventWithUnlimitedVacanciesReturnsLinkWithEventUid(): void
    {
        $plugin = $this->setUpFakeFrontEnd();

        $this->importCSVDataSet(self::SHARED_FIXTURES_PATH . '/EventWithUnlimitedVacancies.csv');
        $event = LegacyEvent::fromUid(1);
        self::assertInstanceOf(LegacyEvent::class, $event);

        $result = $this->subject->getRegistrationLink($plugin, $event);

        self::assertStringContainsString('%5Bevent%5D=1', $result);
    }

    /**
     * @test
     */
    public function getRegistrationLinkWithFullyBookedEventWithQueueReturnsLinkWithEventUid(): void
    {
        $plugin = $this->setUpFakeFrontEnd();

        $this->importCSVDataSet(self::SHARED_FIXTURES_PATH . '/FullyBookedEventWithQueue.csv');
        $event = LegacyEvent::fromUid(1);
        self::assertInstanceOf(LegacyEvent::class, $event);

        $result = $this->subject->getRegistrationLink($plugin, $event);

        self::assertStringContainsString('%5Bevent%5D=1', $result);
    }

    // Tests concerning getLinkToRegistrationPage

    /**
     * @test
     */
    public function getLinkToRegistrationPageCreatesLinkToRegistrationPageWithEventUid(): void
    {
        $plugin = $this->setUpFakeFrontEnd();
        $this->importCSVDataSet(self::SHARED_FIXTURES_PATH . '/EventWithVacancies.csv');
        $event = LegacyEvent::fromUid(1);
        self::assertInstanceOf(LegacyEvent::class, $event);

        $result = $this->subject->getLinkToRegistrationPage($plugin, $event);

        self::assertStringContainsString('/registration', $result);
        self::assertStringContainsString('%5Bevent%5D=1', $result);
    }

    /**
     * @test
     */
    public function getLinkToRegistrationPageWithSeparateDetailsPageCreatesLinkToRegistrationPage(): void
    {
        $plugin = $this->setUpFakeFrontEnd();
        $this->importCSVDataSet(self::SHARED_FIXTURES_PATH . '/EventWithVacanciesWithSeparateDetailsPage.csv');
        $event = LegacyEvent::fromUid(1);
        self::assertInstanceOf(LegacyEvent::class, $event);

        $result = $this->subject->getLinkToRegistrationPage($plugin, $event);

        self::assertStringContainsString('/registration', $result);
        self::assertStringContainsString('%5Bevent%5D=1', $result);
    }

    /**
     * @test
     */
    public function getLinkToRegistrationPageWithEventWithoutDateCreatesPrebookingLabel(): void
    {
        $plugin = $this->setUpFakeFrontEnd();
        $this->importCSVDataSet(self::SHARED_FIXTURES_PATH . '/EventWithoutDate.csv');
        $event = LegacyEvent::fromUid(1);
        self::assertInstanceOf(LegacyEvent::class, $event);

        $result = $this->subject->getLinkToRegistrationPage($plugin, $event);

        $label = LocalizationUtility::translate('label_onlinePrebooking', 'seminars');
        self::assertIsString($label);
        self::assertStringContainsString($label, $result);
    }

    /**
     * @test
     */
    public function getLinkToRegistrationPageWithFullyBookedWithoutDateCreatesRegistrationLabel(): void
    {
        $plugin = $this->setUpFakeFrontEnd();
        $this->importCSVDataSet(self::SHARED_FIXTURES_PATH . '/FullyBookedEventWithoutDate.csv');
        $event = LegacyEvent::fromUid(1);
        self::assertInstanceOf(LegacyEvent::class, $event);

        $result = $this->subject->getLinkToRegistrationPage($plugin, $event);

        $label = LocalizationUtility::translate('label_onlineRegistration', 'seminars');
        self::assertIsString($label);
        self::assertStringContainsString($label, $result);
    }

    /**
     * @test
     */
    public function getLinkToRegistrationPageWithFullyBookedWithQueueCreatesQueueLabel(): void
    {
        $plugin = $this->setUpFakeFrontEnd();
        $this->importCSVDataSet(self::SHARED_FIXTURES_PATH . '/FullyBookedEventWithQueue.csv');
        $event = LegacyEvent::fromUid(1);
        self::assertInstanceOf(LegacyEvent::class, $event);

        $result = $this->subject->getLinkToRegistrationPage($plugin, $event);

        $label = LocalizationUtility::translate('label_onlineRegistrationOnQueue', 'seminars');
        self::assertIsString($label);
        self::assertStringContainsString($label, $result);
    }

    // Tests concerning notifyAttendee

    /**
     * @test
     */
    public function notifyAttendeeSendsMailToAttendeesMailAddress(): void
    {
        $this->setUpFakeFrontEnd();
        $this->createEventWithOrganizer();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertArrayHasKey('foo@bar.com', $this->getToOfEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForAttendeeWithoutMailAddressNotSendsEmail(): void
    {
        $this->setUpFakeFrontEnd();
        $this->createEventWithOrganizer();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $registrationUid = $this->testingFramework->createRecord(
            'tx_seminars_attendances',
            [
                'seminar' => $this->seminarUid,
                'user' => $this->testingFramework->createFrontEndUser(),
            ],
        );
        $registration = new LegacyRegistration($registrationUid);

        $this->email->expects(self::never())->method('send');

        $this->subject->notifyAttendee($registration);
    }

    /**
     * @test
     */
    public function notifyAttendeCreatesEmailWithSubjectContainingConfirmationSubject(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $label = LocalizationUtility::translate('email_confirmationSubject', 'seminars');
        self::assertIsString($label);
        self::assertStringContainsString($label, $this->email->getSubject());
    }

    /**
     * @test
     */
    public function notifyAttendeeEmailBodyContainsEventTitle(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString('test event', $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeEmailBodyNotContainsRawTemplateMarkers(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertNotContainsRawLabelKey($this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeEmailBodyNotContainsSpaceBeforeComma(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringNotContainsString(' ,', $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeEmailBodyContainsRegistrationFood(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString('something nice to eat', $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeEmailBodyContainsRegistrationAccommodation(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString('a nice, dry place', $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeEmailBodyContainsRegistrationInterests(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString('learning Ruby on Rails', $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeCreatesEmailWithSubjectContainingEventTitle(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString(
            'test event',
            $this->email->getSubject(),
        );
    }

    /**
     * @test
     */
    public function notifyAttendeeSetsTypo3DefaultFromAddressAsSender(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();

        $defaultMailFromAddress = 'system-foo@example.com';
        $defaultMailFromName = 'Mr. Default';
        $GLOBALS['TYPO3_CONF_VARS']['MAIL']['defaultMailFromAddress'] = $defaultMailFromAddress;
        $GLOBALS['TYPO3_CONF_VARS']['MAIL']['defaultMailFromName'] = $defaultMailFromName;

        $this->subject->notifyAttendee($registration);

        self::assertSame([$defaultMailFromAddress => $defaultMailFromName], $this->getFromOfEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeSetsOrganizerAsReplyTo(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();

        $GLOBALS['TYPO3_CONF_VARS']['MAIL']['defaultMailFromAddress'] = 'system-foo@example.com';
        $GLOBALS['TYPO3_CONF_VARS']['MAIL']['defaultMailFromName'] = 'Mr. Default';

        $this->subject->notifyAttendee($registration);

        self::assertSame(['mail@example.com' => 'test organizer'], $this->getReplyToOfEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeWithoutTypo3DefaultFromAddressSetsOrganizerAsSender(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();

        $GLOBALS['TYPO3_CONF_VARS']['MAIL']['defaultMailFromAddress'] = '';
        $GLOBALS['TYPO3_CONF_VARS']['MAIL']['defaultMailFromName'] = '';

        $this->subject->notifyAttendee($registration);

        self::assertSame(['mail@example.com' => 'test organizer'], $this->getFromOfEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeHasHtmlBody(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString('<html', $this->extractHtmlBodyFromEmail($this->email));
    }

    private function extractTextBodyFromEmail(MailMessage $email): string
    {
        $textBody = $email->getTextBody();
        if (!\is_string($textBody)) {
            throw new \UnexpectedValueException('No HTML body found.', 1726224208);
        }

        return $textBody;
    }

    private function extractHtmlBodyFromEmail(MailMessage $email): string
    {
        $htmlBody = $email->getHtmlBody();
        if (!\is_string($htmlBody)) {
            throw new \UnexpectedValueException('No HTML body found.', 1726224447);
        }

        return $htmlBody;
    }

    /**
     * @test
     */
    public function notifyAttendeeForTextMailSetHasNoUnreplacedMarkers(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringNotContainsString('###', $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForHtmlMailHasNoUnreplacedMarkers(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringNotContainsString('###', $this->extractHtmlBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForHtmlMailsContainsNameOfUserInHtmlBody(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();
        $user = $registration->getFrontEndUser();
        self::assertInstanceOf(FrontEndUser::class, $user);
        $userUid = $user->getUid();
        \assert($userUid > 0);
        $this->testingFramework->changeRecord(
            'fe_users',
            $userUid,
            ['email' => 'foo@bar.com'],
        );

        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString('Harry Callagan', $this->extractHtmlBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeAppendsOrganizersFooterToMailTextBody(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();

        $footer = 'organizer footer';
        $this->testingFramework->changeRecord(
            'tx_seminars_organizers',
            $this->organizerUid,
            ['email_footer' => $footer],
        );

        $this->subject->notifyAttendee($registration);
        $result = $this->extractTextBodyFromEmail($this->email);

        self::assertStringContainsString("\n-- \n" . $footer, $result);
    }

    /**
     * @test
     */
    public function notifyAttendeeKeepsLinebreaksInOrganizerFooterInTextBody(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();

        $footer = "organizer\nfooter";
        $this->testingFramework->changeRecord(
            'tx_seminars_organizers',
            $this->organizerUid,
            ['email_footer' => $footer],
        );

        $this->subject->notifyAttendee($registration);
        $result = $this->extractTextBodyFromEmail($this->email);

        self::assertStringContainsString("\n-- \n" . $footer, $result);
    }

    /**
     * @test
     */
    public function notifyAttendeeAppendsOrganizersFooterToMailHtmlBody(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();

        $footer = 'organizer footer';
        $this->testingFramework->changeRecord(
            'tx_seminars_organizers',
            $this->organizerUid,
            ['email_footer' => $footer],
        );

        $this->subject->notifyAttendee($registration);
        $result = $this->extractHtmlBodyFromEmail($this->email);

        self::assertStringContainsString($footer, $result);
    }

    /**
     * @test
     */
    public function notifyAttendeeConvertsLinebreaksInOrganizerFooterInHtmlBody(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();

        $footer = "organizer\nfooter";
        $this->testingFramework->changeRecord(
            'tx_seminars_organizers',
            $this->organizerUid,
            ['email_footer' => $footer],
        );

        $this->subject->notifyAttendee($registration);
        $result = $this->extractHtmlBodyFromEmail($this->email);

        self::assertStringContainsString("organizer<br />\nfooter", $result);
    }

    /**
     * @test
     */
    public function notifyAttendeeForOrganizersWithoutFooterDoesNotAddEmptyParagraphToHtml(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();

        $this->testingFramework->changeRecord('tx_seminars_organizers', $this->organizerUid, ['email_footer' => '']);

        $this->subject->notifyAttendee($registration);
        $result = $this->extractHtmlBodyFromEmail($this->email);

        self::assertStringNotContainsString('<p></p>', $result);
    }

    /**
     * @test
     */
    public function notifyAttendeeForConfirmedEventNotHasPlannedDisclaimer(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();
        $registration->getSeminarObject()->setStatus(
            EventInterface::STATUS_CONFIRMED,
        );

        $this->subject->notifyAttendee($registration);

        $label = LocalizationUtility::translate('label_planned_disclaimer', 'seminars');
        self::assertIsString($label);
        self::assertStringNotContainsString($label, $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForCanceledEventNotHasPlannedDisclaimer(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();
        $registration->getSeminarObject()->setStatus(
            EventInterface::STATUS_CANCELED,
        );

        $this->subject->notifyAttendee($registration);

        $label = LocalizationUtility::translate('label_planned_disclaimer', 'seminars');
        self::assertIsString($label);
        self::assertStringNotContainsString($label, $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForPlannedEventDisplaysPlannedDisclaimer(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();
        $registration->getSeminarObject()->setStatus(
            EventInterface::STATUS_PLANNED,
        );

        $this->subject->notifyAttendee($registration);

        $label = LocalizationUtility::translate('label_planned_disclaimer', 'seminars');
        self::assertIsString($label);
        self::assertStringContainsString($label, $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeWithHiddenDisclaimerFieldAndPlannedEventHidesPlannedDisclaimer(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->configuration->setAsString('hideFieldsInThankYouMail', 'planned_disclaimer');
        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();
        $registration->getSeminarObject()->setStatus(
            EventInterface::STATUS_PLANNED,
        );

        $this->subject->notifyAttendee($registration);

        $label = LocalizationUtility::translate('label_planned_disclaimer', 'seminars');
        self::assertIsString($label);
        self::assertStringNotContainsString($label, $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForHtmlMailsHasCssStylesFromFile(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->configuration->setAsString(
            'cssFileForAttendeeMail',
            'EXT:seminars/Resources/Private/CSS/thankYouMail.css',
        );

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString('style=', $this->extractHtmlBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeEmailBodyCanContainAttendeesNames(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();
        $registration->setAttendeesNames('foo1 foo2');
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString('foo1 foo2', $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForPlainTextMailEnumeratesAttendeesNames(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();
        $registration->setAttendeesNames("foo1\nfoo2");
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString("1. foo1\n2. foo2", $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForHtmlMailReturnsAttendeesNames(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->configuration->setAsString(
            'cssFileForAttendeeMail',
            'EXT:seminars/Resources/Private/CSS/thankYouMail.css',
        );

        $this->createEventWithOrganizer();
        $registration = $this->createRegistration();
        $registration->setAttendeesNames("foo1\nfoo2");
        $this->subject->notifyAttendee($registration);

        $emailBody = $this->extractHtmlBodyFromEmail($this->email);

        self::assertStringContainsString('foo1', $emailBody);
        self::assertStringContainsString('foo2', $emailBody);
    }

    /**
     * @test
     */
    public function notifyAttendeeCanSendPlaceTitleInMailBody(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $uid = $this->testingFramework->createRecord(
            'tx_seminars_sites',
            ['title' => 'foo_place'],
        );
        $this->testingFramework->createRelationAndUpdateCounter(
            'tx_seminars_seminars',
            $this->seminarUid,
            $uid,
            'place',
        );

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString('foo_place', $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeCanSendPlaceAddressInMailBody(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $uid = $this->testingFramework->createRecord(
            'tx_seminars_sites',
            ['address' => 'foo_street'],
        );
        $this->testingFramework->createRelationAndUpdateCounter(
            'tx_seminars_seminars',
            $this->seminarUid,
            $uid,
            'place',
        );

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString('foo_street', $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForPlainTextMailSeparatesPlacesTitleAndAddressWithLinefeed(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer();
        $uid = $this->testingFramework->createRecord(
            'tx_seminars_sites',
            ['title' => 'place_title', 'address' => 'place_address'],
        );
        $this->testingFramework->createRelationAndUpdateCounter(
            'tx_seminars_seminars',
            $this->seminarUid,
            $uid,
            'place',
        );

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString("place_title\nplace_address", $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForHtmlMailHasPlacesTitleAndAddress(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->configuration->setAsString(
            'cssFileForAttendeeMail',
            'EXT:seminars/Resources/Private/CSS/thankYouMail.css',
        );

        $this->createEventWithOrganizer();
        $uid = $this->testingFramework->createRecord(
            'tx_seminars_sites',
            ['title' => 'place_title', 'address' => 'place_address'],
        );
        $this->testingFramework->createRelationAndUpdateCounter(
            'tx_seminars_seminars',
            $this->seminarUid,
            $uid,
            'place',
        );

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $emailBody = $this->extractHtmlBodyFromEmail($this->email);

        self::assertStringContainsString('place_title', $emailBody);
        self::assertStringContainsString('place_address', $emailBody);
    }

    /**
     * @test
     */
    public function notifyAttendeeStripsHtmlTagsFromPlaceAddress(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer();
        $uid = $this->testingFramework->createRecord(
            'tx_seminars_sites',
            ['title' => 'place_title', 'address' => 'place<h2>_address</h2>'],
        );
        $this->testingFramework->createRelationAndUpdateCounter(
            'tx_seminars_seminars',
            $this->seminarUid,
            $uid,
            'place',
        );

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString("place_title\nplace_address", $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForPlaceAddressReplacesLineFeedsWithSpaces(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer();
        $uid = $this->testingFramework->createRecord(
            'tx_seminars_sites',
            ['address' => "address1\naddress2"],
        );
        $this->testingFramework->createRelationAndUpdateCounter(
            'tx_seminars_seminars',
            $this->seminarUid,
            $uid,
            'place',
        );

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString('address1 address2', $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForPlaceAddressReplacesCarriageReturnsWithSpaces(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer();
        $uid = $this->testingFramework->createRecord(
            'tx_seminars_sites',
            ['address' => 'address1' . "\r" . 'address2'],
        );
        $this->testingFramework->createRelationAndUpdateCounter(
            'tx_seminars_seminars',
            $this->seminarUid,
            $uid,
            'place',
        );

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString('address1 address2', $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForPlaceAddressReplacesCarriageReturnAndLineFeedWithOneSpace(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer();
        $uid = $this->testingFramework->createRecord(
            'tx_seminars_sites',
            ['address' => "address1\r\naddress2"],
        );
        $this->testingFramework->createRelationAndUpdateCounter(
            'tx_seminars_seminars',
            $this->seminarUid,
            $uid,
            'place',
        );

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString('address1 address2', $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForPlaceAddressReplacesMultipleCarriageReturnsWithOneSpace(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer();
        $uid = $this->testingFramework->createRecord(
            'tx_seminars_sites',
            ['address' => 'address1' . "\r" . "\r" . 'address2'],
        );
        $this->testingFramework->createRelationAndUpdateCounter(
            'tx_seminars_seminars',
            $this->seminarUid,
            $uid,
            'place',
        );

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString('address1 address2', $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForPlaceAddressAndPlainTextMailsReplacesMultipleLineFeedsWithSpaces(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer();
        $uid = $this->testingFramework->createRecord(
            'tx_seminars_sites',
            ['address' => "address1\n\naddress2"],
        );
        $this->testingFramework->createRelationAndUpdateCounter(
            'tx_seminars_seminars',
            $this->seminarUid,
            $uid,
            'place',
        );

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString('address1 address2', $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForPlaceAddressAndHtmlMailsReplacesMultipleLineFeedsWithSpaces(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->configuration->setAsString(
            'cssFileForAttendeeMail',
            'EXT:seminars/Resources/Private/CSS/thankYouMail.css',
        );

        $this->createEventWithOrganizer();
        $uid = $this->testingFramework->createRecord(
            'tx_seminars_sites',
            ['address' => "address1\n\naddress2"],
        );
        $this->testingFramework->createRelationAndUpdateCounter(
            'tx_seminars_seminars',
            $this->seminarUid,
            $uid,
            'place',
        );

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString('address1 address2', $this->extractHtmlBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForPlaceAddressReplacesMultipleLineFeedAndCarriageReturnsWithSpaces(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->configuration->setAsString(
            'cssFileForAttendeeMail',
            'EXT:seminars/Resources/Private/CSS/thankYouMail.css',
        );

        $this->createEventWithOrganizer();
        $uid = $this->testingFramework->createRecord(
            'tx_seminars_sites',
            ['address' => "address1\naddress2\r\r\naddress3"],
        );
        $this->testingFramework->createRelationAndUpdateCounter(
            'tx_seminars_seminars',
            $this->seminarUid,
            $uid,
            'place',
        );

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString('address1 address2 address3', $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeHasVenueCityOnlyOnceInPlainTextEmail(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer();
        $uid = $this->testingFramework->createRecord(
            'tx_seminars_sites',
            ['address' => "On the Hill 12\n12345 Footown", 'city' => 'Footown'],
        );
        $this->testingFramework->createRelationAndUpdateCounter(
            'tx_seminars_seminars',
            $this->seminarUid,
            $uid,
            'place',
        );

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $textBody = $this->extractTextBodyFromEmail($this->email);
        self::assertSame(1, \substr_count($textBody, 'Footown'));
    }

    /**
     * @test
     */
    public function notifyAttendeeHasVenueCityOnlyOnceInHtmlEmail(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->configuration->setAsString(
            'cssFileForAttendeeMail',
            'EXT:seminars/Resources/Private/CSS/thankYouMail.css',
        );

        $this->createEventWithOrganizer();
        $uid = $this->testingFramework->createRecord(
            'tx_seminars_sites',
            ['address' => "On the Hill 12\n12345 Footown", 'city' => 'Footown'],
        );
        $this->testingFramework->createRelationAndUpdateCounter(
            'tx_seminars_seminars',
            $this->seminarUid,
            $uid,
            'place',
        );

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $htmlBody = $this->extractHtmlBodyFromEmail($this->email);
        self::assertSame(1, \substr_count($htmlBody, 'Footown'));
    }

    /**
     * Checks that $string does not contain a raw label key.
     *
     * @param string $string
     */
    private static function assertNotContainsRawLabelKey(string $string): void
    {
        self::assertStringNotContainsString('_', $string);
        self::assertStringNotContainsString('salutation', $string);
        self::assertStringNotContainsString('formal', $string);
    }

    /**
     * @test
     */
    public function notifyAttendeeByDefaultIncludesCalendarInviteInEmail(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer();

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');

        self::assertCount(1, $icsAttachments);
        $firstIcsAttachment = $icsAttachments[0];
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);
        self::assertSame('text', $firstIcsAttachment->getMediaType());
        self::assertStringStartsWith('calendar', $firstIcsAttachment->getMediaSubtype());
    }

    /**
     * @test
     */
    public function notifyAttendeeForRegistrationIncludesCalendarInviteInEmail(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer();

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration, 'confirmation');

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');

        self::assertCount(1, $icsAttachments);
        $firstIcsAttachment = $icsAttachments[0];
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);
        self::assertSame('text', $firstIcsAttachment->getMediaType());
        self::assertStringStartsWith('calendar', $firstIcsAttachment->getMediaSubtype());
    }

    /**
     * @test
     */
    public function notifyAttendeeForUnregistrationDoesNotIncludeCalendarInviteInEmail(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer();

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration, 'confirmationOnUnregistration');

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');

        self::assertSame([], $icsAttachments);
    }

    /**
     * @test
     */
    public function notifyAttendeeIncludesEventTitleAsSummaryInCalendarInvite(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer();

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        $firstIcsAttachment = $icsAttachments[0] ?? null;
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);

        $body = $firstIcsAttachment->getBody();
        self::assertStringContainsString('SUMMARY:test event', $body);
    }

    /**
     * @test
     */
    public function notifyAttendeeForEventWithBeginDateHasStartDateInCalendarInvite(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $beginDate = $this->now + 1000;
        $this->createEventWithOrganizer(['begin_date' => $beginDate]);

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        $firstIcsAttachment = $icsAttachments[0] ?? null;
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);

        $body = $firstIcsAttachment->getBody();
        self::assertStringContainsString('DTSTART:' . $this->formatDateForCalendar($beginDate), $body);
    }

    /**
     * @test
     */
    public function notifyAttendeeForEventWithoutBeginDateHasNoCalendarInvite(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer(['begin_date' => 0]);

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        self::assertSame([], $icsAttachments);
    }

    /**
     * @test
     */
    public function notifyAttendeeForEventWithEndDateHasEndDateInCalendarInvite(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $endDate = $this->now + 2000;
        $this->createEventWithOrganizer(['end_date' => $endDate]);

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        $firstIcsAttachment = $icsAttachments[0] ?? null;
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);

        $body = $firstIcsAttachment->getBody();
        self::assertStringContainsString('DTEND:' . $this->formatDateForCalendar($endDate), $body);
    }

    /**
     * @test
     */
    public function notifyAttendeeForEventWithoutEndDateHasNoCalendarInvite(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer(['end_date' => 0]);

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        self::assertSame([], $icsAttachments);
    }

    /**
     * @test
     */
    public function notifyAttendeeForOnSiteEventWithoutVenuesHasNoLocationInCalendarInvite(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer();

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        $firstIcsAttachment = $icsAttachments[0] ?? null;
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);

        $body = $firstIcsAttachment->getBody();
        self::assertStringNotContainsString('LOCATION:', $body);
    }

    /**
     * @test
     */
    public function notifyAttendeeForOnSiteEventWithoutVenuesAndWithWebinarUrlHasNoLocationInCalendarInvite(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer(['webinar_url' => 'https://example.com']);

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        $firstIcsAttachment = $icsAttachments[0] ?? null;
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);

        $body = $firstIcsAttachment->getBody();
        self::assertStringNotContainsString('LOCATION:', $body);
    }

    /**
     * @test
     */
    public function notifyAttendeeForOnSiteEventWithOneVenueHasVenueLocationInCalendarInvite(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer();
        $venueTitle = 'Hotel California';
        $venueAddress = 'Born in the USA';
        $venueUid = $this->testingFramework->createRecord(
            'tx_seminars_sites',
            ['title' => $venueTitle, 'address' => $venueAddress],
        );
        $this->testingFramework->createRelationAndUpdateCounter(
            'tx_seminars_seminars',
            $this->seminarUid,
            $venueUid,
            'place',
        );

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        $firstIcsAttachment = $icsAttachments[0] ?? null;
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);

        $body = $firstIcsAttachment->getBody();
        self::assertStringContainsString('LOCATION:' . $venueTitle . ', ' . $venueAddress, $body);
    }

    /**
     * @test
     */
    public function notifyAttendeeForOnSiteEventWithOneVenueAndWebinarUrlHasVenueLocationInCalendarInvite(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer(['webinar_url' => 'https://example.com']);
        $venueTitle = 'Hotel California';
        $venueAddress = 'Born in the USA';
        $venueUid = $this->testingFramework->createRecord(
            'tx_seminars_sites',
            ['title' => $venueTitle, 'address' => $venueAddress],
        );
        $this->testingFramework->createRelationAndUpdateCounter(
            'tx_seminars_seminars',
            $this->seminarUid,
            $venueUid,
            'place',
        );

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        $firstIcsAttachment = $icsAttachments[0] ?? null;
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);

        $body = $firstIcsAttachment->getBody();
        self::assertStringContainsString('LOCATION:' . $venueTitle . ', ' . $venueAddress, $body);
    }

    /**
     * @test
     */
    public function notifyAttendeeForOnSiteEventWithTwoVenuesHasNoLocationInCalendarInvite(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer();
        $venueUid1 = $this->testingFramework->createRecord(
            'tx_seminars_sites',
            ['title' => 'Hotel California', 'address' => 'Born in the USA'],
        );
        $this->testingFramework->createRelationAndUpdateCounter(
            'tx_seminars_seminars',
            $this->seminarUid,
            $venueUid1,
            'place',
        );
        $venueUid2 = $this->testingFramework->createRecord(
            'tx_seminars_sites',
            ['title' => 'JH Bonn', 'address' => 'Bonn'],
        );
        $this->testingFramework->createRelationAndUpdateCounter(
            'tx_seminars_seminars',
            $this->seminarUid,
            $venueUid2,
            'place',
        );

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        $firstIcsAttachment = $icsAttachments[0] ?? null;
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);

        $body = $firstIcsAttachment->getBody();
        self::assertStringNotContainsString('LOCATION:', $body);
    }

    /**
     * @test
     */
    public function notifyAttendeeForHybridEventWithoutVenuesAndWithoutWebinarUrlHasNoLocationInCalendarInvite(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer(['event_format' => EventDateInterface::EVENT_FORMAT_HYBRID]);

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        $firstIcsAttachment = $icsAttachments[0] ?? null;
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);

        $body = $firstIcsAttachment->getBody();
        self::assertStringNotContainsString('LOCATION', $body);
    }

    /**
     * @test
     */
    public function notifyAttendeeForHybridEventWithOneVenueAndWithoutWebinarUrlHasVenueLocationInCalendarInvite(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer(['event_format' => EventDateInterface::EVENT_FORMAT_HYBRID]);
        $venueTitle = 'Hotel California';
        $venueAddress = 'Born in the USA';
        $venueUid = $this->testingFramework->createRecord(
            'tx_seminars_sites',
            ['title' => $venueTitle, 'address' => $venueAddress],
        );
        $this->testingFramework->createRelationAndUpdateCounter(
            'tx_seminars_seminars',
            $this->seminarUid,
            $venueUid,
            'place',
        );

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        $firstIcsAttachment = $icsAttachments[0] ?? null;
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);

        $body = $firstIcsAttachment->getBody();
        self::assertStringContainsString('LOCATION:' . $venueTitle . ', ' . $venueAddress, $body);
    }

    /**
     * @test
     */
    public function notifyAttendeeForHybridEventWithoutVenuesAndWithWebinarUrlHasWebinarUrlAsLocation(): void
    {
        $webinarUrl = 'https://example.com';
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer([
            'event_format' => EventDateInterface::EVENT_FORMAT_HYBRID,
            'webinar_url' => $webinarUrl,
        ]);

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        $firstIcsAttachment = $icsAttachments[0] ?? null;
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);

        $body = $firstIcsAttachment->getBody();
        self::assertStringContainsString('LOCATION:' . $webinarUrl, $body);
    }

    /**
     * @test
     */
    public function notifyAttendeeForHybridEventWithOneVenueAndWithWebinarUrlHasVenueLocationInCalendarInvite(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer([
            'event_format' => EventDateInterface::EVENT_FORMAT_HYBRID,
            'webinar_url' => 'https://example.com',
        ]);
        $venueTitle = 'Hotel California';
        $venueAddress = 'Born in the USA';
        $venueUid = $this->testingFramework->createRecord(
            'tx_seminars_sites',
            ['title' => $venueTitle, 'address' => $venueAddress],
        );
        $this->testingFramework->createRelationAndUpdateCounter(
            'tx_seminars_seminars',
            $this->seminarUid,
            $venueUid,
            'place',
        );

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        $firstIcsAttachment = $icsAttachments[0] ?? null;
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);

        $body = $firstIcsAttachment->getBody();
        self::assertStringContainsString('LOCATION:' . $venueTitle . ', ' . $venueAddress, $body);
    }

    /**
     * @test
     */
    public function notifyAttendeeForOnlineEventWithoutVenuesAndWithWebinarUrlHasWebinarUrlAsLocation(): void
    {
        $webinarUrl = 'https://example.com';
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer([
            'event_format' => EventDateInterface::EVENT_FORMAT_ONLINE,
            'webinar_url' => $webinarUrl,
        ]);

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        $firstIcsAttachment = $icsAttachments[0] ?? null;
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);

        $body = $firstIcsAttachment->getBody();
        self::assertStringContainsString('LOCATION:' . $webinarUrl, $body);
    }

    /**
     * @test
     */
    public function notifyAttendeeForOnlineEventWithoutVenuesAndWithoutWebinarUrlHasNoLocation(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer(['event_format' => EventDateInterface::EVENT_FORMAT_ONLINE]);

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        $firstIcsAttachment = $icsAttachments[0] ?? null;
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);

        $body = $firstIcsAttachment->getBody();
        self::assertStringNotContainsString('LOCATION:', $body);
    }

    /**
     * @test
     */
    public function notifyAttendeeForOnlineEventWithOneVenueAndWithWebinarUrlHasWebinarUrlAsLocation(): void
    {
        $webinarUrl = 'https://example.com';
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer([
            'event_format' => EventDateInterface::EVENT_FORMAT_ONLINE,
            'webinar_url' => $webinarUrl,
        ]);
        $venueTitle = 'Hotel California';
        $venueAddress = 'Born in the USA';
        $venueUid = $this->testingFramework->createRecord(
            'tx_seminars_sites',
            ['title' => $venueTitle, 'address' => $venueAddress],
        );
        $this->testingFramework->createRelationAndUpdateCounter(
            'tx_seminars_seminars',
            $this->seminarUid,
            $venueUid,
            'place',
        );

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        $firstIcsAttachment = $icsAttachments[0] ?? null;
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);

        $body = $firstIcsAttachment->getBody();
        self::assertStringContainsString('LOCATION:' . $webinarUrl, $body);
    }

    /**
     * @test
     */
    public function notifyAttendeeForOnSiteEventWithWithWebinarUrlHasNoWebinarUrlInCalendarInvite(): void
    {
        $webinarUrl = 'https://example.com';
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer([
            'event_format' => EventDateInterface::EVENT_FORMAT_ON_SITE,
            'webinar_url' => $webinarUrl,
        ]);

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        $firstIcsAttachment = $icsAttachments[0] ?? null;
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);

        $body = $firstIcsAttachment->getBody();
        self::assertStringNotContainsString($webinarUrl, $body);
    }

    /**
     * @test
     */
    public function notifyAttendeeForOnSiteEventWithWithWebinarUrlHasNoDescriptionInCalendarInvite(): void
    {
        $webinarUrl = 'https://example.com';
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer([
            'event_format' => EventDateInterface::EVENT_FORMAT_ON_SITE,
            'webinar_url' => $webinarUrl,
        ]);

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        $firstIcsAttachment = $icsAttachments[0] ?? null;
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);

        $body = $firstIcsAttachment->getBody();
        self::assertStringNotContainsString('DESCRIPTION:', $body);
    }

    /**
     * @test
     */
    public function notifyAttendeeForHybridEventWithWithWebinarUrlHasWebinarUrlInCalendarInviteDescription(): void
    {
        $webinarUrl = 'https://example.com';
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer([
            'event_format' => EventDateInterface::EVENT_FORMAT_HYBRID,
            'webinar_url' => $webinarUrl,
        ]);

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        $firstIcsAttachment = $icsAttachments[0] ?? null;
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);

        $body = $firstIcsAttachment->getBody();
        self::assertStringContainsString('DESCRIPTION:' . $webinarUrl, $body);
    }

    /**
     * @test
     */
    public function notifyAttendeeForHybridEventWithWithWebinarUrlWithOneVenueHasUrlInCalendarInviteDescription(): void
    {
        $webinarUrl = 'https://example.com';
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer([
            'event_format' => EventDateInterface::EVENT_FORMAT_HYBRID,
            'webinar_url' => $webinarUrl,
        ]);
        $venueUid = $this->testingFramework->createRecord(
            'tx_seminars_sites',
            ['title' => 'Hotel California', 'address' => 'Born in the USA'],
        );
        $this->testingFramework->createRelationAndUpdateCounter(
            'tx_seminars_seminars',
            $this->seminarUid,
            $venueUid,
            'place',
        );

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        $firstIcsAttachment = $icsAttachments[0] ?? null;
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);

        $body = $firstIcsAttachment->getBody();
        self::assertStringContainsString('DESCRIPTION:' . $webinarUrl, $body);
    }

    /**
     * @test
     */
    public function notifyAttendeeForHybridEventWithWithoutWebinarUrlHasNoDescriptionInCalendarInvite(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer(['event_format' => EventDateInterface::EVENT_FORMAT_HYBRID]);

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        $firstIcsAttachment = $icsAttachments[0] ?? null;
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);

        $body = $firstIcsAttachment->getBody();
        self::assertStringNotContainsString('DESCRIPTION:', $body);
    }

    /**
     * @test
     */
    public function notifyAttendeeForOnlineEventWithWithWebinarUrlHasWebinarUrlInCalendarInviteDescription(): void
    {
        $webinarUrl = 'https://example.com';
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer([
            'event_format' => EventDateInterface::EVENT_FORMAT_ONLINE,
            'webinar_url' => $webinarUrl,
        ]);

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        $firstIcsAttachment = $icsAttachments[0] ?? null;
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);

        $body = $firstIcsAttachment->getBody();
        self::assertStringContainsString('DESCRIPTION:' . $webinarUrl, $body);
    }

    /**
     * @test
     */
    public function notifyAttendeeForOnlineEventWithWithoutWebinarUrlHasNoDescriptionInCalendarInvite(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);
        $this->createEventWithOrganizer(['event_format' => EventDateInterface::EVENT_FORMAT_ONLINE]);

        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        $icsAttachments = $this->filterEmailAttachmentsByType($this->email, 'text/calendar');
        $firstIcsAttachment = $icsAttachments[0] ?? null;
        self::assertInstanceOf(DataPart::class, $firstIcsAttachment);

        $body = $firstIcsAttachment->getBody();
        self::assertStringNotContainsString('DESCRIPTION:', $body);
    }

    /**
     * @test
     */
    public function notifyAttendeeForOnSiteEventWithWebinarUrlNotHasWebinarUrlInPlainTextBody(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $webinarUrl = 'https://example.com';
        $this->createEventWithOrganizer([
            'event_format' => EventDateInterface::EVENT_FORMAT_ON_SITE,
            'webinar_url' => $webinarUrl,
        ]);
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringNotContainsString($webinarUrl, $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForOnSiteEventWithWebinarUrlNotHasWebinarUrlInHtmlBody(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $webinarUrl = 'https://example.com';
        $this->createEventWithOrganizer([
            'event_format' => EventDateInterface::EVENT_FORMAT_ON_SITE,
            'webinar_url' => $webinarUrl,
        ]);
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringNotContainsString($webinarUrl, $this->extractHtmlBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForHybridEventWithWebinarUrlHasWebinarUrlInPlainTextBody(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $webinarUrl = 'https://example.com';
        $this->createEventWithOrganizer([
            'event_format' => EventDateInterface::EVENT_FORMAT_HYBRID,
            'webinar_url' => $webinarUrl,
        ]);
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString($webinarUrl, $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForHybridEventWithWebinarUrlHasWebinarUrlInHtmlBody(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $webinarUrl = 'https://example.com';
        $this->createEventWithOrganizer([
            'event_format' => EventDateInterface::EVENT_FORMAT_HYBRID,
            'webinar_url' => $webinarUrl,
        ]);
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString(
            '<a href="' . $webinarUrl . '">' . $webinarUrl . '</a>',
            $this->extractHtmlBodyFromEmail($this->email),
        );
    }

    /**
     * @test
     */
    public function notifyAttendeeForOnlineEventWithWebinarUrlHasWebinarUrlInPlainTextBody(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $webinarUrl = 'https://example.com';
        $this->createEventWithOrganizer([
            'event_format' => EventDateInterface::EVENT_FORMAT_ONLINE,
            'webinar_url' => $webinarUrl,
        ]);
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString($webinarUrl, $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForOnlineEventWithWebinarUrlHasWebinarUrlInHtmlBody(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $webinarUrl = 'https://example.com';
        $this->createEventWithOrganizer([
            'event_format' => EventDateInterface::EVENT_FORMAT_ONLINE,
            'webinar_url' => $webinarUrl,
        ]);
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString(
            '<a href="' . $webinarUrl . '">' . $webinarUrl . '</a>',
            $this->extractHtmlBodyFromEmail($this->email),
        );
    }

    /**
     * @test
     */
    public function notifyAttendeeForEventWithAdditionalEmailTextHasTextInPlainTextBody(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $additionalEmailText = 'Welcome!';
        $this->createEventWithOrganizer(['additional_email_text' => $additionalEmailText]);
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString($additionalEmailText, $this->extractTextBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForEventWithAdditionalEmailTextHasTextInHtmlBody(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $additionalEmailText = 'Welcome!';
        $this->createEventWithOrganizer(['additional_email_text' => $additionalEmailText]);
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString($additionalEmailText, $this->extractHtmlBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForEventWithAdditionalEmailTextWrapsTextInParagraph(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $additionalEmailText = 'Welcome!';
        $this->createEventWithOrganizer(['additional_email_text' => $additionalEmailText]);
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString(
            '<p>' . $additionalEmailText . '</p>',
            $this->extractHtmlBodyFromEmail($this->email),
        );
    }

    /**
     * @test
     */
    public function notifyAttendeeForEventWithAdditionalEmailTextEncodesEmailText(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $additionalEmailText = 'a & b < c';
        $this->createEventWithOrganizer(['additional_email_text' => $additionalEmailText]);
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString(
            \htmlspecialchars($additionalEmailText, ENT_QUOTES | ENT_HTML5),
            $this->extractHtmlBodyFromEmail($this->email),
        );
    }

    /**
     * @test
     */
    public function notifyAttendeeForEventWithAdditionalEmailTextConvertsNewlinesToBreaks(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $additionalEmailText = "a\nb";
        $this->createEventWithOrganizer(['additional_email_text' => $additionalEmailText]);
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringContainsString(\nl2br($additionalEmailText), $this->extractHtmlBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForEventWithoutAdditionalEmailTextHasNoEmptyParagraphs(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer(['additional_email_text' => '']);
        $registration = $this->createRegistration();
        $this->subject->notifyAttendee($registration);

        self::assertStringNotContainsString('<p></p>', $this->extractHtmlBodyFromEmail($this->email));
    }

    /**
     * @test
     */
    public function notifyAttendeeForOnSiteRegistrationHasOnSiteInTextBody(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/notifyAttendee/OnSiteRegistration.csv');
        $registration = new LegacyRegistration(1);

        $this->subject->notifyAttendee($registration);

        $label = LocalizationUtility::translate('label_attendance_mode.onSite', 'seminars');
        self::assertIsString($label);
        $textBody = $this->extractTextBodyFromEmail($this->email);
        self::assertStringContainsString($label, $textBody);
    }

    /**
     * @test
     */
    public function notifyAttendeeForOnSiteRegistrationHasOnSiteInHtmlBody(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/notifyAttendee/OnSiteRegistration.csv');
        $registration = new LegacyRegistration(1);

        $this->subject->notifyAttendee($registration);

        $label = LocalizationUtility::translate('label_attendance_mode.onSite', 'seminars');
        self::assertIsString($label);
        $htmlBody = $this->extractHtmlBodyFromEmail($this->email);
        self::assertStringContainsString($label, $htmlBody);
    }

    /**
     * @test
     */
    public function notifyAttendeeForOnlineRegistrationHasOnlineInTextBody(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/notifyAttendee/OnlineRegistration.csv');
        $registration = new LegacyRegistration(1);

        $this->subject->notifyAttendee($registration);

        $label = LocalizationUtility::translate('label_attendance_mode.online', 'seminars');
        self::assertIsString($label);
        $textBody = $this->extractTextBodyFromEmail($this->email);
        self::assertStringContainsString($label, $textBody);
    }

    /**
     * @test
     */
    public function notifyAttendeeForOnlineRegistrationHasOnlineInHtmlBody(): void
    {
        $this->setUpFakeFrontEnd();
        $this->configuration->setAsBoolean('sendConfirmation', true);

        $this->createEventWithOrganizer();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/notifyAttendee/OnlineRegistration.csv');
        $registration = new LegacyRegistration(1);

        $this->subject->notifyAttendee($registration);

        $label = LocalizationUtility::translate('label_attendance_mode.online', 'seminars');
        self::assertIsString($label);
        $htmlBody = $this->extractHtmlBodyFromEmail($this->email);
        self::assertStringContainsString($label, $htmlBody);
    }

    /**
     * @test
     */
    public function removeRegistrationHidesRegistrationOfUser(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/removeRegistration/RegistrationWithEventAndUser.csv');
        $this->loginFrontEndUser(1);
        $registration = $this->registrationRepository->findByUid(1);
        self::assertInstanceOf(Registration::class, $registration);

        $this->subject->removeRegistration($registration);

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/removeRegistration/CanceledRegistration.csv');
    }

    /**
     * @test
     */
    public function removeRegistrationWithWaitingListRegistrationMovesItToRegularIfEnabled(): void
    {
        $this->configuration->setAsBoolean('automaticallyFillVacanciesOnUnregistration', true);
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/removeRegistration/RegularAndWaitingListRegistrationWithEventAndUsers.csv',
        );
        $this->loginFrontEndUser(1);
        $registration = $this->registrationRepository->findByUid(1);
        self::assertInstanceOf(Registration::class, $registration);

        $this->subject->removeRegistration($registration);

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/removeRegistration/CanceledAndRegularRegistration.csv');
    }

    /**
     * @test
     */
    public function removeRegistrationWithWaitingListRegistrationKeepsItOnWaitingListIfSuccessionIsDisabled(): void
    {
        $this->configuration->setAsBoolean('automaticallyFillVacanciesOnUnregistration', false);

        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/removeRegistration/RegularAndWaitingListRegistrationWithEventAndUsers.csv',
        );
        $this->loginFrontEndUser(1);
        $registration = $this->registrationRepository->findByUid(1);
        self::assertInstanceOf(Registration::class, $registration);

        $this->subject->removeRegistration($registration);

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/removeRegistration/CanceledAndWaitingListRegistration.csv');
    }

    /**
     * @test
     */
    public function removeRegistrationDoesNotMoveNonbindingReservationToRegular(): void
    {
        $this->configuration->setAsBoolean('automaticallyFillVacanciesOnUnregistration', true);
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/removeRegistration/RegularRegistrationAndNonbindingReservationWithEventAndUsers.csv',
        );
        $this->loginFrontEndUser(1);
        $registration = $this->registrationRepository->findByUid(1);
        self::assertInstanceOf(Registration::class, $registration);

        $this->subject->removeRegistration($registration);

        $this->assertCSVDataSet(
            self::ASSERTIONS_PATH . '/removeRegistration/CanceledRegistrationAndNonbindingReservation.csv',
        );
    }
}
