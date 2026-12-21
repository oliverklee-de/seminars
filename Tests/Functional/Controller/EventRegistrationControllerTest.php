<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Tests\Functional\Controller;

use OliverKlee\Oelib\Configuration\ConfigurationRegistry;
use OliverKlee\Oelib\Configuration\DummyConfiguration;
use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequestContext;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * @covers \OliverKlee\Seminars\Controller\EventRegistrationController
 */
final class EventRegistrationControllerTest extends FunctionalTestCase
{
    private const FIXTURES_PATH = __DIR__ . '/Fixtures/EventRegistrationController';
    private const SHARED_FIXTURES_PATH = __DIR__ . '/Fixtures';
    private const PAGE_UID = 6;

    protected array $testExtensionsToLoad = [
        'sjbr/static-info-tables',
        'oliverklee/feuserextrafields',
        'oliverklee/oelib',
        'oliverklee/seminars',
    ];

    protected array $coreExtensionsToLoad = [
        'typo3/cms-extensionmanager',
        'typo3/cms-install',
        'typo3/cms-fluid-styled-content',
    ];

    protected array $pathsToLinkInTestInstance = [
        'typo3conf/ext/seminars/Tests/Functional/Controller/Fixtures/Sites/' => 'typo3conf/sites',
    ];

    protected array $configurationToUseInTestInstance = [
        'FE' => [
            'cacheHash' => [
                'enforceValidation' => false,
            ],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->importCSVDataSet(self::SHARED_FIXTURES_PATH . '/Sites/SiteStructure.csv');
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventRegistrationContentElement.csv');
        $this->importCSVDataSet(self::FIXTURES_PATH . '/FutureSingleHybridEventWithPrice.csv');
        $this->importCSVDataSet(self::FIXTURES_PATH . '/FrontEndUserAndGroup.csv');

        $this->get(ConfigurationRegistry::class)->set('plugin.tx_seminars', new DummyConfiguration());

        if ((new Typo3Version())->getMajorVersion() <= 11) {
            $this->importCSVDataSet(self::FIXTURES_PATH . '/AdminBackendUser.csv');
            $GLOBALS['LANG'] = $this
                ->get(LanguageServiceFactory::class)
                ->createFromUserPreferences($this->setUpBackendUser(1));
        }

        $this->setUpFrontendRootPage(1, [
            'constants' => [
                'EXT:fluid_styled_content/Configuration/TypoScript/constants.typoscript',
                'EXT:seminars/Configuration/TypoScript/constants.typoscript',
            ],
            'setup' => [
                'EXT:fluid_styled_content/Configuration/TypoScript/setup.typoscript',
                'EXT:seminars/Configuration/TypoScript/setup.typoscript',
                'EXT:seminars/Tests/Functional/Controller/Fixtures/TypoScript/Setup/Rendering.typoscript',
                'EXT:seminars/Tests/Functional/Controller/Fixtures/TypoScript/Setup/PluginConfiguration.typoscript',
            ],
        ]);
    }

    /**
     * @test
     */
    public function newActionHasHeadline(): void
    {
        $request = (new InternalRequest())
            ->withPageId(self::PAGE_UID)
            ->withQueryParameters([
                'tx_seminars_eventregistration[action]' => 'new',
                'tx_seminars_eventregistration[event]' => 1,
            ]);

        $context = (new InternalRequestContext())->withFrontendUserId(1);

        $html = (string)$this->executeFrontendSubRequest($request, $context)->getBody();

        $expected = LocalizationUtility::translate('plugin.eventRegistration.heading.eventRegistration', 'seminars');
        self::assertIsString($expected);
        self::assertStringContainsString($expected, $html);
    }

    /**
     * @test
     */
    public function newActionHasEventTitle(): void
    {
        $request = (new InternalRequest())
            ->withPageId(self::PAGE_UID)
            ->withQueryParameters([
                'tx_seminars_eventregistration[action]' => 'new',
                'tx_seminars_eventregistration[event]' => 1,
            ]);
        $context = (new InternalRequestContext())->withFrontendUserId(1);

        $html = (string)$this->executeFrontendSubRequest($request, $context)->getBody();

        self::assertStringContainsString('Extension Development with Extbase and Fluid', $html);
    }

    /**
     * @test
     */
    public function newActionHasEventDate(): void
    {
        $request = (new InternalRequest())
            ->withPageId(self::PAGE_UID)
            ->withQueryParameters([
                'tx_seminars_eventregistration[action]' => 'new',
                'tx_seminars_eventregistration[event]' => 1,
            ]);
        $context = (new InternalRequestContext())->withFrontendUserId(1);

        $html = (string)$this->executeFrontendSubRequest($request, $context)->getBody();

        self::assertStringContainsString('2049-12-31', $html);
    }

    /**
     * @return array<string, array{0: non-empty-string}>
     */
    public static function formFieldsDataProvider(): array
    {
        return [
            'attendanceMode' => ['attendanceMode'],
            'seats' => ['seats'],
            'registeredThemselves' => ['registeredThemselves'],
            'attendeesNames' => ['attendeesNames'],
            'interests' => ['interests'],
            'expectations' => ['expectations'],
            'backgroundKnowledge' => ['backgroundKnowledge'],
            'knownFrom' => ['knownFrom'],
            'comments' => ['comments'],
            'priceCode' => ['priceCode'],
            'orderReference' => ['orderReference'],
            'billingCompany' => ['billingCompany'],
            'billingFullName' => ['billingFullName'],
            'billingStreetAddress' => ['billingStreetAddress'],
            'billingZipCode' => ['billingZipCode'],
            'billingCity' => ['billingCity'],
            'billingCountry' => ['billingCountry'],
            'billingPhoneNumber' => ['billingPhoneNumber'],
            'billingEmailAddress' => ['billingEmailAddress'],
            'consentedToTermsAndConditions' => ['consentedToTermsAndConditions'],
        ];
    }

    /**
     * @test
     *
     * @param non-empty-string $key
     *
     * @dataProvider formFieldsDataProvider
     */
    public function newActionHasAllFormFields(string $key): void
    {
        $request = (new InternalRequest())
            ->withPageId(self::PAGE_UID)
            ->withQueryParameters([
                'tx_seminars_eventregistration[action]' => 'new',
                'tx_seminars_eventregistration[event]' => 1,
            ]);
        $context = (new InternalRequestContext())->withFrontendUserId(1);

        $html = (string)$this->executeFrontendSubRequest($request, $context)->getBody();

        self::assertStringContainsString('name="tx_seminars_eventregistration[registration][' . $key . ']', $html);
    }
}
