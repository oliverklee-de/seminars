<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Tests\Functional\OldModel;

use OliverKlee\Oelib\Configuration\ConfigurationRegistry;
use OliverKlee\Oelib\Configuration\DummyConfiguration;
use OliverKlee\Seminars\Domain\Model\Registration\Registration;
use OliverKlee\Seminars\Model\FrontEndUser;
use OliverKlee\Seminars\OldModel\LegacyEvent;
use OliverKlee\Seminars\OldModel\LegacyRegistration;
use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * @covers \OliverKlee\Seminars\OldModel\AbstractModel
 * @covers \OliverKlee\Seminars\OldModel\LegacyRegistration
 */
final class LegacyRegistrationTest extends FunctionalTestCase
{
    private const FIXTURES_PATH = __DIR__ . '/Fixtures/LegacyRegistration';
    private const SHARED_FIXTURES_PATH = __DIR__ . '/Fixtures';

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

    protected function setUp(): void
    {
        parent::setUp();

        $this->get(ConfigurationRegistry::class)->set('plugin.tx_seminars', new DummyConfiguration());

        if ((new Typo3Version())->getMajorVersion() <= 11) {
            $this->importCSVDataSet(self::SHARED_FIXTURES_PATH . '/AdminBackEndUser.csv');
            $GLOBALS['LANG'] = $this
                ->get(LanguageServiceFactory::class)
                ->createFromUserPreferences($this->setUpBackendUser(1));
        }
    }

    /**
     * @test
     */
    public function fromUidMapsDataFromDatabase(): void
    {
        $this->importCSVDataSet(self::SHARED_FIXTURES_PATH . '/Registrations.csv');

        $subject = LegacyRegistration::fromUid(1);

        self::assertSame(4, $subject->getSeats());
        self::assertSame(1, $subject->getUser());
        self::assertSame(1, $subject->getSeminar());
        self::assertSame('coding', $subject->getInterests());
        self::assertSame('good coffee', $subject->getExpectations());
        self::assertSame('latte art', $subject->getKnowledge());
        self::assertSame('word of mouth', $subject->getKnownFrom());
        self::assertSame('Looking forward to it!', $subject->getNotes());
        self::assertSame('Standard: 500.23€', $subject->getPrice());
        self::assertSame('vegetarian', $subject->getFood());
        self::assertSame('at home', $subject->getAccommodation());
        self::assertSame('Max Moe', $subject->getAttendeesNames());
        self::assertSame(2, $subject->getNumberOfKids());
        self::assertTrue($subject->hasRegisteredThemselves());
    }

    /**
     * @test
     */
    public function mapsFrontEndUser(): void
    {
        $this->importCSVDataSet(self::SHARED_FIXTURES_PATH . '/Registrations.csv');

        $subject = LegacyRegistration::fromUid(1);

        $user = $subject->getFrontEndUser();

        self::assertInstanceOf(FrontEndUser::class, $user);
        self::assertSame(1, $user->getUid());
    }

    /**
     * @test
     */
    public function mapsEvent(): void
    {
        $this->importCSVDataSet(self::SHARED_FIXTURES_PATH . '/Registrations.csv');

        $subject = LegacyRegistration::fromUid(1);

        $event = $subject->getSeminarObject();

        self::assertInstanceOf(LegacyEvent::class, $event);
        self::assertSame(1, $event->getUid());
    }

    // Tests regarding the billing address

    /**
     * @test
     */
    public function getBillingAddressWithGenderMaleContainsLabelForGenderMale(): void
    {
        $subject = LegacyRegistration::fromData(['gender' => 0]);

        $result = $subject->getBillingAddress();

        $expected = LocalizationUtility::translate('label_gender.I.0', 'seminars');
        self::assertIsString($expected);
        self::assertStringContainsString($expected, $result);
    }

    /**
     * @test
     */
    public function getBillingAddressWithGenderFemaleContainsLabelForGenderFemale(): void
    {
        $subject = LegacyRegistration::fromData(['gender' => 1]);

        $result = $subject->getBillingAddress();

        $expected = LocalizationUtility::translate('label_gender.I.1', 'seminars');
        self::assertIsString($expected);
        self::assertStringContainsString($expected, $result);
    }

    /**
     * @test
     */
    public function getBillingAddressWithTelephoneNumberContainsTelephoneNumber(): void
    {
        $value = '01234-56789';
        $subject = LegacyRegistration::fromData(['telephone' => $value]);

        $result = $subject->getBillingAddress();

        self::assertStringContainsString($value, $result);
    }

    /**
     * @test
     */
    public function getBillingAddressWithEmailAddressContainsEmailAddress(): void
    {
        $value = 'max@example.com';
        $subject = LegacyRegistration::fromData(['email' => $value]);

        $result = $subject->getBillingAddress();

        self::assertStringContainsString($value, $result);
    }

    /**
     * @test
     */
    public function getRegistrationDataWithAttendanceModeForNoModeSetReturnsEmptyString(): void
    {
        $subject = LegacyRegistration::fromData(['attendance_mode' => Registration::ATTENDANCE_MODE_NOT_SET]);

        $result = $subject->getRegistrationData('attendance_mode');

        self::assertSame('', $result);
    }

    /**
     * @test
     */
    public function getRegistrationDataWithAttendanceModeForOnSiteRegistrationReturnsOnSiteLabel(): void
    {
        $subject = LegacyRegistration::fromData(['attendance_mode' => Registration::ATTENDANCE_MODE_ON_SITE]);

        $result = $subject->getRegistrationData('attendance_mode');

        $expected = LocalizationUtility::translate('label_attendance_mode.onSite', 'seminars');
        self::assertIsString($expected);
        self::assertSame($expected, $result);
    }

    /**
     * @test
     */
    public function getRegistrationDataWithAttendanceModeForOnlineRegistrationReturnsOnlineLabel(): void
    {
        $subject = LegacyRegistration::fromData(['attendance_mode' => Registration::ATTENDANCE_MODE_ONLINE]);

        $result = $subject->getRegistrationData('attendance_mode');

        $expected = LocalizationUtility::translate('label_attendance_mode.online', 'seminars');
        self::assertIsString($expected);
        self::assertSame($expected, $result);
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string, 1: string}>
     */
    public static function userDataDataProvider(): array
    {
        return [
            'uid' => ['uid', '1'],
            'gender' => ['gender', 'Ms.'],
            'status' => ['status', 'Student'],
            'crdate' => ['crdate', '2024-12-12 12:00'],
            'tstamp' => ['tstamp', '2024-12-12 13:00'],
            'date_of_birth' => ['date_of_birth', '1985-04-10'],
            'name' => ['name', 'Max Caulfield'],
            'untransformed value' => ['city', 'Arcadia Bay'],
        ];
    }

    /**
     * @test
     *
     * @param non-empty-string $key
     *
     * @dataProvider userDataDataProvider
     */
    public function getUserDataReturnsDataFromExistingUser(string $key, string $expected): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationWithUser.csv');
        $subject = LegacyRegistration::fromUid(1);
        self::assertInstanceOf(LegacyRegistration::class, $subject);

        $result = $subject->getUserData($key);

        self::assertSame($expected, $result);
    }

    /**
     * @test
     */
    public function getUserDataWithInexistentKeyReturnsEmptyString(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationWithUser.csv');
        $subject = LegacyRegistration::fromUid(1);
        self::assertInstanceOf(LegacyRegistration::class, $subject);

        $result = $subject->getUserData('favorite_movie');

        self::assertSame('', $result);
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    public static function unavailableUserDataProvider(): array
    {
        return [
            'deleted' => ['RegistrationWithDeletedUser.csv'],
            'disabled' => ['RegistrationWithDisabledUser.csv'],
            'missing' => ['RegistrationWithMissingUser.csv'],
        ];
    }

    /**
     * @test
     *
     * @param non-empty-string $fixtureName
     *
     * @dataProvider unavailableUserDataProvider
     */
    public function getUserDataWithUnavailableUserReturnsEmptyStringAsUnstranformedData(string $fixtureName): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/' . $fixtureName);

        $subject = LegacyRegistration::fromUid(1);
        self::assertInstanceOf(LegacyRegistration::class, $subject);

        $result = $subject->getUserData('city');

        self::assertSame('', $result);
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    public static function transformedUserDataKeysDataProvider(): array
    {
        return [
            'gender' => ['gender'],
            'status' => ['status'],
            'crdate' => ['crdate'],
            'tstamp' => ['tstamp'],
            'date_of_birth' => ['date_of_birth'],
            'name' => ['name'],
        ];
    }

    /**
     * @test
     *
     * @param non-empty-string $key
     *
     * @dataProvider transformedUserDataKeysDataProvider
     */
    public function getUserDataWithUnavailableUserReturnsEmptyStringAsData(string $key): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationWithDeletedUser.csv');

        $subject = LegacyRegistration::fromUid(1);
        self::assertInstanceOf(LegacyRegistration::class, $subject);

        $result = $subject->getUserData($key);

        self::assertSame('', $result);
    }

    /**
     * @test
     *
     * @param non-empty-string $fixtureName
     *
     * @dataProvider unavailableUserDataProvider
     */
    public function getUserDataWithUnavailableUserReturnsUidWhenRequested(string $fixtureName): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/' . $fixtureName);

        $subject = LegacyRegistration::fromUid(1);
        self::assertInstanceOf(LegacyRegistration::class, $subject);

        $result = $subject->getUserData('uid');

        self::assertSame('1', $result);
    }
}
