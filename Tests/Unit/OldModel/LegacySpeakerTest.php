<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Tests\Unit\OldModel;

use OliverKlee\Seminars\OldModel\AbstractModel;
use OliverKlee\Seminars\OldModel\LegacySpeaker;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * @covers \OliverKlee\Seminars\OldModel\AbstractModel
 * @covers \OliverKlee\Seminars\OldModel\LegacySpeaker
 */
final class LegacySpeakerTest extends UnitTestCase
{
    protected bool $resetSingletonInstances = true;

    private LegacySpeaker $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = new LegacySpeaker();
    }

    /**
     * @test
     */
    public function isAbstractModel(): void
    {
        self::assertInstanceOf(AbstractModel::class, $this->subject);
    }

    /**
     * @test
     */
    public function fromDataCreatesInstanceOfSubclass(): void
    {
        $result = LegacySpeaker::fromData([]);

        self::assertInstanceOf(LegacySpeaker::class, $result);
    }

    /**
     * @test
     */
    public function hasOrganizationWithNoOrganizationReturnsFalse(): void
    {
        $subject = LegacySpeaker::fromData(['organization' => '']);

        self::assertFalse($subject->hasOrganization());
    }

    /**
     * @test
     */
    public function hasOrganizationWithOrganizationReturnsTrue(): void
    {
        $organization = 'Foo inc.';
        $subject = LegacySpeaker::fromData(['organization' => $organization]);

        self::assertTrue($subject->hasOrganization());
    }

    /**
     * @test
     */
    public function hasHomepageWithNoHomepageReturnsFalse(): void
    {
        $subject = LegacySpeaker::fromData(['homepage' => '']);

        self::assertFalse($subject->hasHomepage());
    }

    /**
     * @test
     */
    public function hasHomepageWithHomepageReturnsTrue(): void
    {
        $homepage = 'Foo inc.';
        $subject = LegacySpeaker::fromData(['homepage' => $homepage]);

        self::assertTrue($subject->hasHomepage());
    }

    /**
     * @test
     */
    public function hasDescriptionWithNoDescriptionReturnsFalse(): void
    {
        $subject = LegacySpeaker::fromData(['description' => '']);

        self::assertFalse($subject->hasDescription());
    }

    /**
     * @test
     */
    public function hasDescriptionWithDescriptionReturnsTrue(): void
    {
        $description = 'Foo inc.';
        $subject = LegacySpeaker::fromData(['description' => $description]);

        self::assertTrue($subject->hasDescription());
    }
}
