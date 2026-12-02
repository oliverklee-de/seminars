<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Tests\Unit\OldModel\Fixtures;

use OliverKlee\Seminars\OldModel\AbstractModel;

/**
 * This class represents a test object from the database.
 */
final class TestingModel extends AbstractModel
{
    /**
     * @var string the name of the SQL table this class corresponds to
     */
    protected static string $tableName = 'tx_seminars_test';

    /**
     * Sets the test field of this record to a boolean value.
     *
     * @param bool $test the boolean value to set
     */
    public function setBooleanTest(bool $test): void
    {
        $this->setRecordPropertyBoolean('test', $test);
    }

    /**
     * Returns TRUE if the test field of this record is set, FALSE otherwise.
     *
     * @return bool TRUE if the test field of this record is set, FALSE
     *                 otherwise
     */
    public function getBooleanTest(): bool
    {
        return $this->getRecordPropertyBoolean('test');
    }

    /**
     * Sets the title element of the record data array.
     *
     * @param string $title the value that will be written into the title element
     */
    public function setTitle(string $title): void
    {
        $this->setRecordPropertyString('title', $title);
    }
}
