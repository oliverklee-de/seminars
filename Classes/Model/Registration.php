<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Model;

use OliverKlee\Oelib\DataStructures\Collection;
use OliverKlee\Oelib\Model\AbstractModel;
use OliverKlee\Oelib\Model\FrontEndUser;
use OliverKlee\Seminars\Domain\Model\Registration\Registration as ExtbaseRegistration;

/**
 * This class represents a registration for an event.
 */
class Registration extends AbstractModel
{
    public function getFrontEndUser(): ?FrontEndUser
    {
        $user = $this->getAsModel('user');
        assert(($user instanceof FrontEndUser) || ($user === null));

        return $user;
    }

    public function getEvent(): Event
    {
        $event = $this->getAsModel('seminar');
        assert($event instanceof Event);

        return $event;
    }

    /**
     * Returns the event of this registration.
     *
     * This is an alias for `getEvent` necessary for the relation to the event.
     */
    public function getSeminar(): Event
    {
        return $this->getEvent();
    }

    public function setEvent(Event $event): void
    {
        $this->set('seminar', $event);
    }

    /**
     * Sets the event of this registration.
     *
     * This is an alias for setEvent necessary for the relation to the event.
     */
    public function setSeminar(Event $event): void
    {
        $this->setEvent($event);
    }

    public function isOnRegistrationQueue(): bool
    {
        return $this->getAsInteger('registration_queue') === ExtbaseRegistration::STATUS_WAITING_LIST;
    }

    /**
     * Returns the number of registered seats of this registration.
     *
     * In older versions 0 equals 1 seat, which is deprecated.
     *
     * @return int<0, max> the number of registered seats of this registration, will be >= 0
     */
    public function getSeats(): int
    {
        return $this->getAsNonNegativeInteger('seats');
    }

    /**
     * Returns whether the front-end user registered themselves.
     */
    public function hasRegisteredThemselves(): bool
    {
        return $this->getAsBoolean('registered_themselves');
    }

    /**
     * @return string the names of the attendees of this registration separated by CRLF, might be empty
     */
    public function getAttendeesNames(): string
    {
        return $this->getAsString('attendees_names');
    }

    /**
     * Gets the additional persons (FE users) attached to this registration.
     *
     * @return Collection<FrontEndUser>
     */
    public function getAdditionalPersons(): Collection
    {
        /** @var Collection<FrontEndUser> $additionalPersons */
        $additionalPersons = $this->getAsCollection('additional_persons');

        return $additionalPersons;
    }
}
