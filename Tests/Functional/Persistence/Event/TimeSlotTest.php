<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Tests\Functional\Persistence\Event;

use OliverKlee\Seminars\Domain\Model\Event\TimeSlot;
use OliverKlee\Seminars\Domain\Model\Venue;
use TYPO3\CMS\Extbase\Persistence\PersistenceManagerInterface;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * @covers \OliverKlee\Seminars\Domain\Model\Event\TimeSlot
 */
final class TimeSlotTest extends FunctionalTestCase
{
    private const FIXTURES_PATH = __DIR__ . '/Fixtures/TimeSlot';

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
        $this->importCSVDataSet(self::FIXTURES_PATH . '/TimeSlotWithAllFields.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, TimeSlot::class);

        self::assertInstanceOf(TimeSlot::class, $model);
    }

    /**
     * @test
     */
    public function mapsAllScalarData(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/TimeSlotWithAllFields.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, TimeSlot::class);
        self::assertInstanceOf(TimeSlot::class, $model);

        self::assertEquals(new \DateTime('2025-04-02 10:00'), $model->getStart());
        self::assertEquals(new \DateTime('2025-04-03 18:00'), $model->getEnd());
        self::assertSame('Leuchtturm', $model->getRoom());
    }

    /**
     * @test
     */
    public function mapsVenueRelation(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/TimeSlotWithVenue.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, TimeSlot::class);
        self::assertInstanceOf(TimeSlot::class, $model);

        $venue = $model->getVenue();

        self::assertInstanceOf(Venue::class, $venue);
        self::assertSame('AKA', $venue->getTitle());
    }
}
