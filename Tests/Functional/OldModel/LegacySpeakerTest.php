<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Tests\Functional\OldModel;

use OliverKlee\Seminars\OldModel\LegacySpeaker;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * @covers \OliverKlee\Seminars\OldModel\AbstractModel
 * @covers \OliverKlee\Seminars\OldModel\LegacySpeaker
 */
final class LegacySpeakerTest extends FunctionalTestCase
{
    private const FIXTURES_PATH = __DIR__ . '/Fixtures';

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

    /**
     * @test
     */
    public function fromUidMapsDataFromDatabase(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/Speakers.csv');

        $subject = LegacySpeaker::fromUid(1);

        self::assertSame('Max Delagio', $subject->getTitle());
        self::assertSame('Aperture Laboratories', $subject->getOrganization());
        self::assertSame('https://www.example.com/', $subject->getHomepage());
        self::assertSame('Lots of experience.', $subject->getDescriptionRaw());
        self::assertSame('down the road', $subject->getAddress());
        self::assertSame('max@example.com', $subject->getEmail());
        self::assertSame(4, $subject->getCancelationPeriodInDays());
    }
}
