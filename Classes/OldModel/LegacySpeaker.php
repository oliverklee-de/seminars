<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\OldModel;

/**
 * This class represents a speaker.
 */
class LegacySpeaker extends AbstractModel
{
    /**
     * @var string the name of the SQL table this class corresponds to
     */
    protected static string $tableName = 'tx_seminars_speakers';

    /**
     * Gets our organization.
     *
     * @return string our organization (or '' if there is an error)
     */
    public function getOrganization(): string
    {
        return $this->getRecordPropertyString('organization');
    }

    /**
     * Returns TRUE if this speaker has an organization, FALSE otherwise.
     *
     * @return bool TRUE if this speaker has an organization, FALSE otherwise
     */
    public function hasOrganization(): bool
    {
        return $this->hasRecordPropertyString('organization');
    }

    /**
     * Gets our homepage.
     *
     * @return string our homepage (or '' if there is an error)
     */
    public function getHomepage(): string
    {
        return $this->getRecordPropertyString('homepage');
    }

    /**
     * Returns TRUE if this speaker has a homepage, FALSE otherwise.
     *
     * @return bool TRUE if this speaker has a homepage, FALSE otherwise
     */
    public function hasHomepage(): bool
    {
        return $this->hasRecordPropertyString('homepage');
    }

    public function getDescription(): string
    {
        return $this->renderAsRichText($this->getRecordPropertyString('description'));
    }

    /**
     * Gets our description without RTE processing.
     *
     * @return string our description (or '' if there is an error)
     */
    public function getDescriptionRaw(): string
    {
        return $this->getRecordPropertyString('description');
    }

    /**
     * Returns TRUE if this speaker has a description, FALSE otherwise.
     *
     * @return bool TRUE if this speaker has a description, FALSE otherwise
     */
    public function hasDescription(): bool
    {
        return $this->hasRecordPropertyString('description');
    }

    /**
     * Gets our address.
     *
     * @return string our address (or '' if there is an error)
     */
    public function getAddress(): string
    {
        return $this->getRecordPropertyString('address');
    }

    /**
     * Gets our email address.
     *
     * @return string our email address (or '' if there is an error)
     */
    public function getEmail(): string
    {
        return $this->getRecordPropertyString('email');
    }

    /**
     * Returns the cancelation period of this speaker in days.
     *
     * @return int<0, max>
     */
    public function getCancelationPeriodInDays(): int
    {
        $period = $this->getRecordPropertyInteger('cancelation_period');
        \assert($period >= 0);

        return $period;
    }
}
