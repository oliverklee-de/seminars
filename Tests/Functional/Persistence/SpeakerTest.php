<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Tests\Functional\Persistence;

use OliverKlee\Seminars\Domain\Model\Speaker;
use TYPO3\CMS\Extbase\Domain\Model\FileReference;
use TYPO3\CMS\Extbase\Persistence\PersistenceManagerInterface;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * @covers \OliverKlee\Seminars\Domain\Model\Speaker
 */
final class SpeakerTest extends FunctionalTestCase
{
    private const FIXTURES_PATH = __DIR__ . '/Fixtures/Speaker';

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
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SpeakerWithAllFields.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Speaker::class);

        self::assertInstanceOf(Speaker::class, $model);
    }

    /**
     * @test
     */
    public function mapsAllScalarData(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SpeakerWithAllFields.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Speaker::class);
        self::assertInstanceOf(Speaker::class, $model);

        self::assertSame('Dan Chase', $model->getName());
        self::assertSame('dan@example.com', $model->getEmailAddress());
        self::assertSame('Danish Institute for Theoretical Simulation', $model->getOrganization());
        self::assertSame('https://www.example.com/', $model->getHomepage());
    }

    /**
     * @test
     */
    public function fillsImageRelationForSpeaker(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SpeakerWithImage.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Speaker::class);
        self::assertInstanceOf(Speaker::class, $model);

        $image = $model->getImage();
        self::assertInstanceOf(FileReference::class, $image);
        self::assertSame(1, $image->getUid());
    }
}
