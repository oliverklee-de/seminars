<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Tests\Functional\OldModel;

use OliverKlee\Seminars\Tests\Unit\OldModel\Fixtures\TestingModel;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\DateTimeAspect;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * @covers \OliverKlee\Seminars\OldModel\AbstractModel
 */
final class AbstractModelTest extends FunctionalTestCase
{
    private const FIXTURES_PATH = __DIR__ . '/Fixtures';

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

    private Connection $testTableConnection;

    protected function setUp(): void
    {
        parent::setUp();

        $connectionPool = $this->get(ConnectionPool::class);
        $this->testTableConnection = $connectionPool->getConnectionForTable('tx_seminars_test');

        $context = $this->get(Context::class);
        $context->setAspect('date', new DateTimeAspect(new \DateTimeImmutable('2018-04-26 12:42:23')));
        $this->now = (int)$context->getPropertyFromAspect('date', 'timestamp');
    }

    /**
     * @test
     */
    public function fromUidWithZeroReturnsNull(): void
    {
        $result = TestingModel::fromUid(0);

        self::assertNull($result);
    }

    /**
     * @test
     */
    public function fromUidForNonExistentRecordReturnsNull(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/Test.csv');

        $result = TestingModel::fromUid(99);

        self::assertNull($result);
    }

    /**
     * @test
     */
    public function fromUidByDefaultIgnoresHiddenRecords(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/Test.csv');

        $result = TestingModel::fromUid(2);

        self::assertNull($result);
    }

    /**
     * @test
     */
    public function fromUidByDefaultIgnoresNotStartedRecords(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/Test.csv');

        $result = TestingModel::fromUid(4);

        self::assertNull($result);
    }

    /**
     * @test
     */
    public function fromUidByDefaultIgnoresExpiredRecords(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/Test.csv');

        $result = TestingModel::fromUid(5);

        self::assertNull($result);
    }

    /**
     * @test
     */
    public function fromUidByDefaultIgnoresDeletedRecords(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/Test.csv');

        $result = TestingModel::fromUid(3);

        self::assertNull($result);
    }

    /**
     * @test
     */
    public function fromUidByDefaultForHiddenAllowedFindsHiddenRecords(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/Test.csv');

        $result = TestingModel::fromUid(2, true);

        self::assertInstanceOf(TestingModel::class, $result);
    }

    /**
     * @test
     */
    public function fromUidByDefaultForHiddenAllowedFindsNotStartedRecords(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/Test.csv');

        $result = TestingModel::fromUid(4, true);

        self::assertInstanceOf(TestingModel::class, $result);
    }

    /**
     * @test
     */
    public function fromUidByDefaultForHiddenAllowedFindsExpiredRecords(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/Test.csv');

        $result = TestingModel::fromUid(5, true);

        self::assertInstanceOf(TestingModel::class, $result);
    }

    /**
     * @test
     */
    public function fromUidByDefaultForHiddenAllowedFindsVisibleRecords(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/Test.csv');

        $result = TestingModel::fromUid(1, true);

        self::assertInstanceOf(TestingModel::class, $result);
    }

    /**
     * @test
     */
    public function fromUidByDefaultForHiddenAllowedIgnoresDeletedRecords(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/Test.csv');

        $result = TestingModel::fromUid(3, true);

        self::assertNull($result);
    }

    /**
     * @test
     */
    public function fromUidForExistingRecordCreatesInstanceOfSubclass(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/Test.csv');

        $result = TestingModel::fromUid(1);

        self::assertInstanceOf(TestingModel::class, $result);
    }

    /**
     * @test
     */
    public function fromUidMapsDataFromDatabase(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/Test.csv');

        /** @var TestingModel $result */
        $result = TestingModel::fromUid(1);

        self::assertSame('the first one', $result->getTitle());
    }

    /**
     * @test
     */
    public function constructionByUidForNonExistentRecordReturnsModelWithoutUid(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/Test.csv');

        $result = new TestingModel(99);

        self::assertFalse($result->hasUid());
    }

    /**
     * @test
     */
    public function constructionByUidByDefaultIgnoresHiddenRecords(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/Test.csv');

        $result = new TestingModel(2);

        self::assertFalse($result->hasUid());
    }

    /**
     * @test
     */
    public function constructionByUidByDefaultIgnoresDeletedRecords(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/Test.csv');

        $result = new TestingModel(3);

        self::assertFalse($result->hasUid());
    }

    /**
     * @test
     */
    public function constructionByUidByDefaultForHiddenAllowedFindsHiddenRecords(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/Test.csv');

        $result = new TestingModel(2, true);

        self::assertTrue($result->hasUid());
    }

    /**
     * @test
     */
    public function constructionByUidByDefaultForHiddenAllowedFindsVisibleRecords(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/Test.csv');

        $result = new TestingModel(1, true);

        self::assertTrue($result->hasUid());
    }

    /**
     * @test
     */
    public function constructionByUidByDefaultForHiddenAllowedIgnoresDeletedRecords(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/Test.csv');

        $result = new TestingModel(3, true);

        self::assertFalse($result->hasUid());
    }

    /**
     * @test
     */
    public function constructionByUidSetsDataFromDatabase(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/Test.csv');

        /** @var TestingModel $result */
        $result = new TestingModel(1);

        self::assertSame('the first one', $result->getTitle());
    }

    /**
     * @test
     */
    public function commitToDatabaseCanCreateNewRecord(): void
    {
        $title = 'There is no spoon.';
        $model = new TestingModel();
        $model->setTitle($title);

        $model->commitToDatabase();

        self::assertSame(
            1,
            $this->testTableConnection->count('*', 'tx_seminars_test', ['title' => $title]),
        );
    }

    /**
     * @test
     */
    public function commitToDatabaseForNewRecordReturnsTrue(): void
    {
        $title = 'There is no spoon.';
        $model = new TestingModel();
        $model->setTitle($title);

        $result = $model->commitToDatabase();

        self::assertTrue($result);
    }

    /**
     * @test
     */
    public function commitToDatabaseProvidesNewRecordWithUid(): void
    {
        $model = new TestingModel();
        $model->setTitle('There is no spoon.');

        $model->commitToDatabase();

        self::assertGreaterThan(0, $model->getUid());
    }

    /**
     * @test
     */
    public function commitToDatabaseSetsCreationDateOfNewRecordToNow(): void
    {
        $model = new TestingModel();
        $model->setTitle('There is no spoon.');

        $model->commitToDatabase();

        $result = $this->testTableConnection->select(['*'], 'tx_seminars_test', ['uid' => $model->getUid()]);
        $recordInDatabase = $result->fetchAssociative();
        self::assertSame($this->now, (int)$recordInDatabase['crdate']);
    }

    /**
     * @test
     */
    public function commitToDatabaseSetsTimestampOfNewRecordToNow(): void
    {
        $model = new TestingModel();
        $model->setTitle('There is no spoon.');

        $model->commitToDatabase();

        $result = $this->testTableConnection->select(['*'], 'tx_seminars_test', ['uid' => $model->getUid()]);
        $recordInDatabase = $result->fetchAssociative();

        self::assertSame($this->now, (int)$recordInDatabase['tstamp']);
    }

    /**
     * @test
     */
    public function commitToDatabaseNotPersistsEmptyRecord(): void
    {
        $model = new TestingModel();

        $model->commitToDatabase();

        self::assertSame(
            0,
            $this->testTableConnection->count('*', 'tx_seminars_test', []),
        );
    }

    /**
     * @test
     */
    public function commitToDatabaseForEmptyRecordReturnsFalse(): void
    {
        $model = new TestingModel();

        $result = $model->commitToDatabase();

        self::assertFalse($result);
    }

    /**
     * @test
     */
    public function commitToDatabaseCanUpdateExistingRecord(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/Test.csv');

        $model = TestingModel::fromUid(1);
        $newTitle = 'new title';
        $model->setTitle($newTitle);

        $model->commitToDatabase();

        self::assertSame(
            1,
            $this->testTableConnection->count('*', 'tx_seminars_test', ['title' => $newTitle]),
        );
    }

    /**
     * @test
     */
    public function commitToDatabaseForExistingRecordReturnsTrue(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/Test.csv');

        $model = TestingModel::fromUid(1);
        $newTitle = 'new title';
        $model->setTitle($newTitle);

        $result = $model->commitToDatabase();

        self::assertTrue($result);
    }

    /**
     * @test
     */
    public function commitToDatabaseKeepsCreationDateOfExistingRecordUnchanged(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/Test.csv');

        $model = TestingModel::fromUid(1);
        self::assertInstanceOf(TestingModel::class, $model);
        $newTitle = 'new title';
        $model->setTitle($newTitle);

        $model->commitToDatabase();

        $result = $this->testTableConnection->select(['*'], 'tx_seminars_test', ['uid' => $model->getUid()]);
        $recordInDatabase = $result->fetchAssociative();
        self::assertSame(1574714377, (int)$recordInDatabase['crdate']);
    }

    /**
     * @test
     */
    public function commitToDatabaseSetsTimestampOfExistingRecordToNow(): void
    {
        $model = new TestingModel();
        $model->setTitle('There is no spoon.');

        $model->commitToDatabase();

        $result = $this->testTableConnection->select(['*'], 'tx_seminars_test', ['uid' => $model->getUid()]);
        $recordInDatabase = $result->fetchAssociative();
        self::assertSame($this->now, (int)$recordInDatabase['tstamp']);
    }
}
