<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Tests\Functional\Persistence;

use OliverKlee\Seminars\Domain\Model\Venue;
use TYPO3\CMS\Extbase\Persistence\PersistenceManagerInterface;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * @covers \OliverKlee\Seminars\Domain\Model\Venue
 */
final class VenueTest extends FunctionalTestCase
{
    private const FIXTURES_PATH = __DIR__ . '/Fixtures/Venue';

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

    private PersistenceManagerInterface $persistenceManager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->persistenceManager = $this->get(PersistenceManagerInterface::class);
    }

    /**
     * @test
     */
    public function canBeReadFromTheDatabase(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/VenueWithAllFields.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Venue::class);

        self::assertInstanceOf(Venue::class, $model);
    }

    /**
     * @test
     */
    public function mapsAllScalarData(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/VenueWithAllFields.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Venue::class);
        self::assertInstanceOf(Venue::class, $model);

        self::assertSame('JH Köln-Deutz', $model->getTitle());
        self::assertSame('Alex', $model->getContactPerson());
        self::assertSame('alex@example.com', $model->getEmailAddress());
        self::assertSame('+49 1234 56789', $model->getPhoneNumber());
        self::assertSame('Markplatz 1, 12345 Bonn', $model->getFullAddress());
        self::assertSame('Bonn', $model->getCity());
    }
}
