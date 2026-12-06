<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Tests\Functional\Csv;

use OliverKlee\FeUserExtraFields\Domain\Model\Gender;
use OliverKlee\Oelib\Configuration\ConfigurationRegistry;
use OliverKlee\Oelib\Configuration\DummyConfiguration;
use OliverKlee\Oelib\Testing\TestingFramework;
use OliverKlee\Seminars\Csv\LegacyCsvRenderer;
use OliverKlee\Seminars\Model\FrontEndUser;
use OliverKlee\Seminars\OldModel\LegacyRegistration;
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

    private LegacyRegistration $legacyRegistration;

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
        $this->legacyRegistration = new LegacyRegistration();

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
    public function renderUserValuesCanRenderName(): void
    {
        $name = 'Max Doe';
        $userData = ['name' => $name];
        $this->legacyRegistration->setUserData($userData);

        $user = new FrontEndUser();
        $user->setData($userData);
        $this->legacyRegistration->setFrontEndUser($user);

        self::assertStringContainsString(
            $name,
            $this->subject->renderUserValues($this->legacyRegistration, 'name'),
        );
    }

    /**
     * @test
     */
    public function renderUserValuesForSpaceAroundCommaCanRenderTwoFields(): void
    {
        $name = 'Max Doe';
        $email = 'max@example.com';
        $userData = ['name' => $name, 'email' => $email];
        $this->legacyRegistration->setUserData($userData);

        $user = new FrontEndUser();
        $user->setData($userData);
        $this->legacyRegistration->setFrontEndUser($user);

        $result = $this->subject->renderUserValues($this->legacyRegistration, 'name , email');

        self::assertStringContainsString($name, $result);
        self::assertStringContainsString($email, $result);
    }

    /**
     * @test
     */
    public function renderUserValuesContainsLabel(): void
    {
        $email = 'max@example.com';
        $this->legacyRegistration->setUserData(['email' => $email]);

        $result = $this->subject->renderUserValues($this->legacyRegistration, 'email');

        $expected = LocalizationUtility::translate('label_email', 'seminars');
        self::assertIsString($expected);
        self::assertStringContainsString($expected, $result);
    }

    /**
     * @test
     */
    public function renderUserValuesForSpaceAroundCommaCanHaveTwoLabels(): void
    {
        $name = 'Max Doe';
        $email = 'max@example.com';
        $userData = ['name' => $name, 'email' => $email];
        $this->legacyRegistration->setUserData($userData);

        $user = new FrontEndUser();
        $user->setData($userData);
        $this->legacyRegistration->setFrontEndUser($user);

        $result = $this->subject->renderUserValues($this->legacyRegistration, 'name , email');

        $expectedNameLabel = LocalizationUtility::translate('label_name', 'seminars');
        self::assertIsString($expectedNameLabel);
        self::assertStringContainsString($expectedNameLabel, $result);
        $expectedEmailLabel = LocalizationUtility::translate('label_email', 'seminars');
        self::assertIsString($expectedEmailLabel);
        self::assertStringContainsString($expectedEmailLabel, $result);
    }

    /**
     * @test
     */
    public function renderUserValuesDoesNotContainRawLabelNameAsLabelForPid(): void
    {
        $this->legacyRegistration->setUserData(['pid' => 1234]);

        $result = $this->subject->renderUserValues($this->legacyRegistration, 'pid');

        self::assertStringNotContainsString('label_pid', $result);
    }

    /**
     * @test
     */
    public function renderUserValuesCanContainNonRegisteredField(): void
    {
        $this->legacyRegistration->setUserData(['pid' => 1]);

        self::assertStringContainsString(
            'Pid: 1',
            $this->subject->renderUserValues($this->legacyRegistration, 'pid'),
        );
    }

    /**
     * @test
     */
    public function renderRegistrationValuesCanContainUid(): void
    {
        $legacyRegistration = LegacyRegistration::fromData(['uid' => 123]);
        $expectedLabel = LocalizationUtility::translate('label_registration_uid', 'seminars');
        self::assertIsString($expectedLabel);

        $result = $this->subject->renderRegistrationValues($legacyRegistration, 'uid');

        self::assertStringContainsString((string)$legacyRegistration->getUid(), $result);
        self::assertStringContainsString($expectedLabel, $result);
    }

    /**
     * @test
     */
    public function renderRegistrationValuesContainsInterestsIfRequested(): void
    {
        $legacyRegistration = LegacyRegistration::fromData(['interests' => 'nothing']);

        self::assertStringContainsString(
            'nothing',
            $this->subject->renderRegistrationValues($legacyRegistration, 'interests'),
        );
    }

    /**
     * @test
     */
    public function renderRegistrationValuesTrimsSpacesAroundCommaInKeyList(): void
    {
        $legacyRegistration = LegacyRegistration::fromData(['interests' => 'nothing']);

        self::assertStringContainsString(
            'nothing',
            $this->subject->renderRegistrationValues($legacyRegistration, 'email , interests'),
        );
    }

    /**
     * @test
     */
    public function renderRegistrationValuesContainsLabel(): void
    {
        $legacyRegistration = LegacyRegistration::fromData(['interests' => 'nothing']);
        $expected = LocalizationUtility::translate('label_interests', 'seminars');
        self::assertIsString($expected);

        self::assertStringContainsString(
            $expected,
            $this->subject->renderRegistrationValues($legacyRegistration, 'interests'),
        );
    }

    /**
     * @test
     */
    public function renderRegistrationValuesStartsMultilineValueOnNewLine(): void
    {
        $legacyRegistration = LegacyRegistration::fromData(['background_knowledge' => "foo\nbar"]);

        self::assertStringContainsString(
            "\nfoo\nbar",
            $this->subject->renderRegistrationValues($legacyRegistration, 'background_knowledge'),
        );
    }

    /**
     * @test
     */
    public function renderRegistrationValuesReplacesCarriageReturnWithLineFeed(): void
    {
        $legacyRegistration = LegacyRegistration::fromData(['known_from' => "foo\rbar"]);

        self::assertStringContainsString(
            "\nfoo\nbar",
            $this->subject->renderRegistrationValues($legacyRegistration, 'known_from'),
        );
    }

    /**
     * @test
     */
    public function renderRegistrationValuesCanContainNonRegisteredField(): void
    {
        $legacyRegistration = LegacyRegistration::fromData(['pid' => 0]);

        self::assertStringContainsString(
            'label_pid: 0',
            $this->subject->renderRegistrationValues($legacyRegistration, 'pid'),
        );
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    public function renderableRegistrationFieldsDataProvider(): array
    {
        return $this->expandForDataProvider([
            'uid',
            'interests',
            'expectations',
            'background_knowledge',
            'lodgings',
            'accommodation',
            'foods',
            'food',
            'known_from',
            'notes',
            'checkboxes',
            'price',
            'seats',
            'total_price',
            'attendees_names',
            'kids',
            'method_of_payment',
            'company',
            'gender',
            'name',
            'address',
            'zip',
            'city',
            'country',
            'telephone',
            'email',
        ]);
    }

    /**
     * @test
     *
     * @param non-empty-string $fieldName
     *
     * @dataProvider renderableRegistrationFieldsDataProvider
     */
    public function renderRegistrationValuesDoesNotAddDoubleColonsAfterLabel(string $fieldName): void
    {
        $legacyRegistration = LegacyRegistration::fromData([
            $fieldName => '1234 some value',
            'seminar' => $this->legacyEvent->getUid(),
        ]);

        $result = $this->subject->renderRegistrationValues($legacyRegistration, $fieldName);

        self::assertStringNotContainsString('::', $result);
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    public function userDateAndTimeFieldsDataProvider(): array
    {
        return $this->expandForDataProvider(['crdate', 'tstamp']);
    }

    /**
     * @test
     *
     * @param non-empty-string $fieldName
     *
     * @dataProvider userDateAndTimeFieldsDataProvider
     */
    public function renderUserValuesCanRenderDateAndTimeField(string $fieldName): void
    {
        $value = 1579816569;
        $this->legacyRegistration->setUserData([$fieldName => $value]);

        $result = $this->subject->renderUserValues($this->legacyRegistration, $fieldName);

        $expected = \date('Y-m-d', $value) . ' ' . \date('H:i', $value);
        self::assertStringContainsString($expected, $result);
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    public function userDateFieldsDataProvider(): array
    {
        return $this->expandForDataProvider(['date_of_birth']);
    }

    /**
     * @test
     *
     * @param non-empty-string $fieldName
     *
     * @dataProvider userDateFieldsDataProvider
     */
    public function renderUserValuesCanRenderDate(string $fieldName): void
    {
        $value = 1579816569;
        $this->legacyRegistration->setUserData([$fieldName => $value]);

        $result = $this->subject->renderUserValues($this->legacyRegistration, $fieldName);

        self::assertStringContainsString(\date('Y-m-d', $value), $result);
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    public function renderableUserFieldsDataProvider(): array
    {
        return $this->expandForDataProvider([
            'uid',
            'username',
            'name',
            'first_name',
            'middle_name',
            'last_name',
            'address',
            'telephone',
            'email',
            'crdate',
            'title',
            'zip',
            'city',
            'country',
            'www',
            'company',
            'pseudonym',
            'gender',
            'date_of_birth',
            'mobilephone',
            'comments',
        ]);
    }

    /**
     * @param list<non-empty-string> $fields
     *
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    private function expandForDataProvider(array $fields): array
    {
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
     * @dataProvider renderableUserFieldsDataProvider
     */
    public function renderUserValuesCreatesNoDoubleColonsAfterLabel(string $fieldName): void
    {
        $userData = [$fieldName => '1234 some value'];
        $this->legacyRegistration->setUserData($userData);

        $user = new FrontEndUser();
        $user->setData($userData);
        $this->legacyRegistration->setFrontEndUser($user);

        self::assertStringNotContainsString(
            '::',
            $this->subject->renderUserValues($this->legacyRegistration, $fieldName),
        );
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    public function renderableStringUserFieldsDataProvider(): array
    {
        return $this->expandForDataProvider([
            'username',
            'name',
            'first_name',
            'middle_name',
            'last_name',
            'address',
            'telephone',
            'email',
            'title',
            'zip',
            'city',
            'country',
            'www',
            'company',
            'pseudonym',
            'mobilephone',
            'comments',
        ]);
    }

    /**
     * @test
     *
     * @param non-empty-string $fieldName
     *
     * @dataProvider renderableStringUserFieldsDataProvider
     */
    public function renderUserValuesCanRenderStringValues(string $fieldName): void
    {
        $value = 'some value';
        $userData = [$fieldName => $value];
        $this->legacyRegistration->setUserData($userData);

        $user = new FrontEndUser();
        $user->setData($userData);
        $this->legacyRegistration->setFrontEndUser($user);

        self::assertStringContainsString(
            $value,
            $this->subject->renderUserValues($this->legacyRegistration, $fieldName),
        );
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    public function renderableIntegerUserFieldsDataProvider(): array
    {
        return $this->expandForDataProvider(['uid', 'pid']);
    }

    /**
     * @test
     *
     * @param non-empty-string $fieldName
     *
     * @dataProvider renderableIntegerUserFieldsDataProvider
     */
    public function renderUserValuesCanRenderIntegerValues(string $fieldName): void
    {
        $value = 1234;
        $userData = [$fieldName => $value];
        $this->legacyRegistration->setUserData($userData);

        $user = new FrontEndUser();
        $user->setData($userData);
        $this->legacyRegistration->setFrontEndUser($user);

        self::assertStringContainsString(
            (string)$value,
            $this->subject->renderUserValues($this->legacyRegistration, $fieldName),
        );
    }

    /**
     * @return array<non-empty-string, array{0: int<0, max>}>
     */
    public function genderDataProvider(): array
    {
        return [
            'male' => [Gender::male()],
            'female' => [Gender::female()],
            'diverse' => [Gender::diverse()],
        ];
    }

    /**
     * @test
     *
     * @param int<0, max> $value
     *
     * @dataProvider genderDataProvider
     */
    public function renderUserValuesCanRenderGender(int $value): void
    {
        $this->legacyRegistration->setUserData(['gender' => $value]);

        $result = $this->subject->renderUserValues($this->legacyRegistration, 'gender');

        $expected = LocalizationUtility::translate('label_gender.I.' . $value, 'seminars');
        self::assertIsString($expected);
        self::assertStringContainsString($expected, $result);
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
