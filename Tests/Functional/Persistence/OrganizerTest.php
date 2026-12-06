<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Tests\Functional\Persistence;

use OliverKlee\Seminars\Domain\Model\Organizer;
use TYPO3\CMS\Extbase\Persistence\PersistenceManagerInterface;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * @covers \OliverKlee\Seminars\Domain\Model\Organizer
 */
final class OrganizerTest extends FunctionalTestCase
{
    private const FIXTURES_PATH = __DIR__ . '/Fixtures/Organizer';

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
        $this->importCSVDataSet(self::FIXTURES_PATH . '/OrganizerWithAllFields.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Organizer::class);

        self::assertInstanceOf(Organizer::class, $model);
    }

    /**
     * @test
     */
    public function mapsAllScalarData(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/OrganizerWithAllFields.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Organizer::class);
        self::assertInstanceOf(Organizer::class, $model);

        self::assertSame('Dan Chase', $model->getName());
        self::assertSame('dan@example.com', $model->getEmailAddress());
        self::assertSame('Always the best.', $model->getEmailFooter());
    }
}
