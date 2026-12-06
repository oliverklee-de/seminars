<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Tests\Functional\Persistence\Event;

use OliverKlee\Seminars\Domain\Model\AccommodationOption;
use OliverKlee\Seminars\Domain\Model\Category;
use OliverKlee\Seminars\Domain\Model\Event\EventDate;
use OliverKlee\Seminars\Domain\Model\Event\EventDateInterface;
use OliverKlee\Seminars\Domain\Model\Event\EventInterface;
use OliverKlee\Seminars\Domain\Model\Event\EventTopic;
use OliverKlee\Seminars\Domain\Model\Event\SingleEvent;
use OliverKlee\Seminars\Domain\Model\Event\TimeSlot;
use OliverKlee\Seminars\Domain\Model\EventType;
use OliverKlee\Seminars\Domain\Model\FoodOption;
use OliverKlee\Seminars\Domain\Model\Organizer;
use OliverKlee\Seminars\Domain\Model\PaymentMethod;
use OliverKlee\Seminars\Domain\Model\RegistrationCheckbox;
use OliverKlee\Seminars\Domain\Model\Speaker;
use OliverKlee\Seminars\Domain\Model\TargetGroup;
use OliverKlee\Seminars\Domain\Model\Venue;
use TYPO3\CMS\Extbase\Domain\Model\FileReference;
use TYPO3\CMS\Extbase\Persistence\PersistenceManagerInterface;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * @covers \OliverKlee\Seminars\Domain\Model\Event\Event
 * @covers \OliverKlee\Seminars\Domain\Model\Event\EventDate
 * @covers \OliverKlee\Seminars\Domain\Model\Event\EventDateTrait
 * @covers \OliverKlee\Seminars\Domain\Model\Event\EventTopic
 * @covers \OliverKlee\Seminars\Domain\Model\Event\EventTopicTrait
 * @covers \OliverKlee\Seminars\Domain\Model\Event\EventTrait
 * @covers \OliverKlee\Seminars\Domain\Model\Event\SingleEvent
 */
final class EventTest extends FunctionalTestCase
{
    private const FIXTURES_PATH = __DIR__ . '/Fixtures/Event';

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
    public function canReadSingleEventFromTheDatabase(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithAllFields.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, SingleEvent::class);

        self::assertInstanceOf(SingleEvent::class, $model);
    }

    /**
     * @test
     */
    public function canReadEventTopicFromTheDatabase(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventTopicWithAllFields.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, EventTopic::class);

        self::assertInstanceOf(EventTopic::class, $model);
    }

    /**
     * @test
     */
    public function canReadEventDateFromTheDatabase(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateAndTopicWithAllFields.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, EventDate::class);

        self::assertInstanceOf(EventDate::class, $model);
    }

    /**
     * @test
     */
    public function mapsSingleEventWithAllFields(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithAllFields.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, SingleEvent::class);
        self::assertInstanceOf(SingleEvent::class, $model);

        self::assertFalse($model->isHidden());
        self::assertSame('Jousting', $model->getInternalTitle());
        self::assertSame('Jousting', $model->getDisplayTitle());
        self::assertSame('There is no glory in prevention.', $model->getDescription());
        self::assertSame('WE LIKE TEASER', $model->getTeaser());
        self::assertEquals(new \DateTime('2022-04-02 10:00'), $model->getStart());
        self::assertEquals(new \DateTime('2022-04-03 18:00'), $model->getEnd());
        self::assertEquals(new \DateTime('2022-01-01 00:00'), $model->getRegistrationStart());
        self::assertEquals(new \DateTime('2022-03-02 10:00'), $model->getEarlyBirdDeadline());
        self::assertEquals(new \DateTime('2022-04-01 10:00'), $model->getRegistrationDeadline());
        self::assertEquals(new \DateTime('2023-04-01 10:00'), $model->getDownloadStartDate());
        self::assertEquals(new \DateTime('2025-04-01 10:00'), $model->getBillingStart());
        self::assertTrue($model->isRegistrationRequired());
        self::assertTrue($model->hasWaitingList());
        self::assertSame(5, $model->getMinimumNumberOfRegistrations());
        self::assertSame(20, $model->getMaximumNumberOfRegistrations());
        self::assertEqualsWithDelta(150.0, $model->getStandardPrice(), 0.0001);
        self::assertEqualsWithDelta(125.0, $model->getEarlyBirdPrice(), 0.0001);
        self::assertSame(15, $model->getOwnerUid());
        self::assertNull($model->getEventType());
        self::assertTrue($model->hasAdditionalTerms());
        self::assertTrue($model->isMultipleRegistrationPossible());
        self::assertSame(5, $model->getNumberOfOfflineRegistrations());
        self::assertSame(EventInterface::STATUS_CONFIRMED, $model->getStatus());
        self::assertEqualsWithDelta(100.0, $model->getSpecialPrice(), 0.0001);
        self::assertEqualsWithDelta(75.0, $model->getSpecialEarlyBirdPrice(), 0.0001);
        self::assertSame(EventDateInterface::EVENT_FORMAT_ONLINE, $model->getEventFormat());
        self::assertSame('https://webinar.example.com/', $model->getWebinarUrl());
        self::assertSame('Some more text for the attendees', $model->getAdditionalEmailText());
        self::assertSame('conference room 2', $model->getRoom());
        self::assertSame('jousting/1', $model->getSlug());
    }

    /**
     * @test
     */
    public function mapsNotSetDateTimesForSingleEventAsNull(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithoutData.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, SingleEvent::class);
        self::assertInstanceOf(SingleEvent::class, $model);

        self::assertNull($model->getStart());
        self::assertNull($model->getEnd());
        self::assertNull($model->getEarlyBirdDeadline());
        self::assertNull($model->getRegistrationDeadline());
    }

    /**
     * @test
     */
    public function mapsEventTopicWithAllFields(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventTopicWithAllFields.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, EventTopic::class);
        self::assertInstanceOf(EventTopic::class, $model);

        self::assertSame('Jousting topic', $model->getInternalTitle());
        self::assertSame('Jousting topic', $model->getDisplayTitle());
        self::assertSame('There is no glory in prevention.', $model->getDescription());
        self::assertSame('WE LIKE TEASER', $model->getTeaser());
        self::assertEqualsWithDelta(150.0, $model->getStandardPrice(), 0.0001);
        self::assertEqualsWithDelta(125.0, $model->getEarlyBirdPrice(), 0.0001);
        self::assertSame(15, $model->getOwnerUid());
        self::assertNull($model->getEventType());
        self::assertTrue($model->hasAdditionalTerms());
        self::assertTrue($model->isMultipleRegistrationPossible());
        self::assertEqualsWithDelta(100.0, $model->getSpecialPrice(), 0.0001);
        self::assertEqualsWithDelta(75.0, $model->getSpecialEarlyBirdPrice(), 0.0001);
    }

    /**
     * @test
     */
    public function mapsEventDateWithAllFields(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateAndTopicWithAllFields.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, EventDate::class);
        self::assertInstanceOf(EventDate::class, $model);

        self::assertSame('Jousting date', $model->getInternalTitle());
        self::assertSame('Jousting topic', $model->getDisplayTitle());
        self::assertSame('There is no glory in prevention.', $model->getDescription());
        self::assertSame('WE LIKE TEASER', $model->getTeaser());
        self::assertEquals(new \DateTime('2022-04-02 10:00'), $model->getStart());
        self::assertEquals(new \DateTime('2022-04-03 18:00'), $model->getEnd());
        self::assertEquals(new \DateTime('2022-01-01 00:00'), $model->getRegistrationStart());
        self::assertEquals(new \DateTime('2022-03-02 10:00'), $model->getEarlyBirdDeadline());
        self::assertEquals(new \DateTime('2022-04-01 10:00'), $model->getRegistrationDeadline());
        self::assertEquals(new \DateTime('2023-04-01 10:00'), $model->getDownloadStartDate());
        self::assertEquals(new \DateTime('2025-04-01 10:00'), $model->getBillingStart());
        self::assertTrue($model->isRegistrationRequired());
        self::assertTrue($model->hasWaitingList());
        self::assertSame(5, $model->getMinimumNumberOfRegistrations());
        self::assertSame(20, $model->getMaximumNumberOfRegistrations());
        self::assertSame(15, $model->getOwnerUid());
        self::assertSame(5, $model->getNumberOfOfflineRegistrations());
        self::assertSame(EventInterface::STATUS_CONFIRMED, $model->getStatus());
    }

    /**
     * @test
     */
    public function mapsNotSetDateTimesForEventDateAsNull(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateAndTopicWithoutData.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, EventDate::class);
        self::assertInstanceOf(EventDate::class, $model);

        self::assertNull($model->getStart());
        self::assertNull($model->getEnd());
        self::assertNull($model->getEarlyBirdDeadline());
        self::assertNull($model->getRegistrationDeadline());
    }

    /**
     * @test
     */
    public function mapsEventTopicAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateAndTopicWithAllFields.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, EventDate::class);
        self::assertInstanceOf(EventDate::class, $model);

        $topic = $model->getTopic();
        self::assertInstanceOf(EventTopic::class, $topic);
        self::assertSame(2, $topic->getUid());
        self::assertSame('Jousting topic', $topic->getInternalTitle());
    }

    /**
     * @test
     */
    public function mapsEmptyEventTypeAssociationForSingleEventAsNull(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithAllFields.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, SingleEvent::class);
        self::assertInstanceOf(SingleEvent::class, $model);

        self::assertNull($model->getEventType());
    }

    /**
     * @test
     */
    public function mapsDeletedEventTypeAssociationForSingleEventAsNull(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithDeletedEventType.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, SingleEvent::class);
        self::assertInstanceOf(SingleEvent::class, $model);

        self::assertNull($model->getEventType());
    }

    /**
     * @test
     */
    public function mapsEmptyEventTypeAssociationForEventTopicAsNull(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventTopicWithAllFields.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, EventTopic::class);
        self::assertInstanceOf(EventTopic::class, $model);

        self::assertNull($model->getEventType());
    }

    /**
     * @test
     */
    public function mapsEmptyEventTypeAssociationForEventDateAsNull(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateAndTopicWithAllFields.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, EventDate::class);
        self::assertInstanceOf(EventDate::class, $model);

        self::assertNull($model->getEventType());
    }

    /**
     * @test
     */
    public function mapsEventTypeAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithEventType.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, SingleEvent::class);
        self::assertInstanceOf(SingleEvent::class, $model);

        $eventType = $model->getEventType();
        self::assertInstanceOf(EventType::class, $eventType);
        self::assertSame(1, $eventType->getUid());
    }

    /**
     * @test
     */
    public function mapsEventTypeAssociationForEventTopic(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventTopicWithEventType.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, EventTopic::class);
        self::assertInstanceOf(EventTopic::class, $model);

        $eventType = $model->getEventType();
        self::assertInstanceOf(EventType::class, $eventType);
        self::assertSame(1, $eventType->getUid());
    }

    /**
     * @test
     */
    public function mapsEventTypeAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateAndTopicWithEventType.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, EventDate::class);
        self::assertInstanceOf(EventDate::class, $model);

        $eventType = $model->getEventType();
        self::assertInstanceOf(EventType::class, $eventType);
        self::assertSame(1, $eventType->getUid());
    }

    /**
     * @test
     */
    public function mapsVenuesAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithVenue.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, SingleEvent::class);
        self::assertInstanceOf(SingleEvent::class, $model);

        $associatedModels = $model->getVenues();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(Venue::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsVenuesAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateWithVenue.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, EventDate::class);
        self::assertInstanceOf(EventDate::class, $model);

        $associatedModels = $model->getVenues();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(Venue::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsSpeakersAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithSpeaker.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, SingleEvent::class);
        self::assertInstanceOf(SingleEvent::class, $model);

        $associatedModels = $model->getSpeakers();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(Speaker::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsSpeakersAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateWithSpeaker.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, EventDate::class);
        self::assertInstanceOf(EventDate::class, $model);

        $associatedModels = $model->getSpeakers();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(Speaker::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsOrganizersAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithOrganizer.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, SingleEvent::class);
        self::assertInstanceOf(SingleEvent::class, $model);

        $associatedModels = $model->getOrganizers();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(Organizer::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsOrganizersAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateWithOrganizer.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, EventDate::class);
        self::assertInstanceOf(EventDate::class, $model);

        $associatedModels = $model->getOrganizers();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(Organizer::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsAccommodationOptionsAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithAccommodationOption.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, SingleEvent::class);
        self::assertInstanceOf(SingleEvent::class, $model);

        $associatedModels = $model->getAccommodationOptions();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(AccommodationOption::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsAccommodationOptionsAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateWithAccommodationOption.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, EventDate::class);
        self::assertInstanceOf(EventDate::class, $model);

        $associatedModels = $model->getAccommodationOptions();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(AccommodationOption::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsFoodOptionsAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithFoodOption.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, SingleEvent::class);
        self::assertInstanceOf(SingleEvent::class, $model);

        $associatedModels = $model->getFoodOptions();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(FoodOption::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsFoodOptionsAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateWithFoodOption.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, EventDate::class);
        self::assertInstanceOf(EventDate::class, $model);

        $associatedModels = $model->getFoodOptions();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(FoodOption::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsRegistrationCheckboxesAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithRegistrationCheckbox.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, SingleEvent::class);
        self::assertInstanceOf(SingleEvent::class, $model);

        $associatedModels = $model->getRegistrationCheckboxes();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(RegistrationCheckbox::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsRegistrationCheckboxesAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateWithRegistrationCheckbox.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, EventDate::class);
        self::assertInstanceOf(EventDate::class, $model);

        $associatedModels = $model->getRegistrationCheckboxes();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(RegistrationCheckbox::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsPaymentMethodsAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithPaymentMethod.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, SingleEvent::class);
        self::assertInstanceOf(SingleEvent::class, $model);

        $associatedModels = $model->getPaymentMethods();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(PaymentMethod::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsPaymentMethodsAssociationForEventTopic(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventTopicWithPaymentMethod.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, EventTopic::class);
        self::assertInstanceOf(EventTopic::class, $model);

        $associatedModels = $model->getPaymentMethods();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(PaymentMethod::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsDownloadsForAttendeesAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithOneDownloadForAttendees.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, SingleEvent::class);
        self::assertInstanceOf(SingleEvent::class, $model);

        $associatedModels = $model->getDownloadsForAttendees();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(FileReference::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsDownloadsForAttendeesAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateWithOneDownloadForAttendees.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, EventDate::class);
        self::assertInstanceOf(EventDate::class, $model);

        $associatedModels = $model->getDownloadsForAttendees();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(FileReference::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsCategoriesAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithCategory.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, SingleEvent::class);
        self::assertInstanceOf(SingleEvent::class, $model);

        $associatedModels = $model->getCategories();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(Category::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsCategoriesAssociationForEventTopic(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventTopicWithCategory.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, EventTopic::class);
        self::assertInstanceOf(EventTopic::class, $model);

        $associatedModels = $model->getCategories();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(Category::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsCategoriesAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateWithTopicWithCategory.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(2, EventDate::class);
        self::assertInstanceOf(EventDate::class, $model);

        $associatedModels = $model->getCategories();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(Category::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsTargetGroupsAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithTargetGroup.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, SingleEvent::class);
        self::assertInstanceOf(SingleEvent::class, $model);

        $associatedModels = $model->getTargetGroups();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(TargetGroup::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsTargetGroupsAssociationForEventTopic(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventTopicWithTargetGroup.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, EventTopic::class);
        self::assertInstanceOf(EventTopic::class, $model);

        $associatedModels = $model->getTargetGroups();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(TargetGroup::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsTargetGroupsAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateWithTopicWithTargetGroup.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(2, EventDate::class);
        self::assertInstanceOf(EventDate::class, $model);

        $associatedModels = $model->getTargetGroups();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(TargetGroup::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsTimeSlotAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithTimeSlot.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, SingleEvent::class);
        self::assertInstanceOf(SingleEvent::class, $model);

        $associatedModels = $model->getTimeSlots();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(TimeSlot::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsTimeSlotAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateWithTimeSlot.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, EventDate::class);
        self::assertInstanceOf(EventDate::class, $model);

        $associatedModels = $model->getTimeSlots();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(TimeSlot::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function fillsImageRelationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithImage.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, SingleEvent::class);
        self::assertInstanceOf(SingleEvent::class, $model);

        $image = $model->getImage();
        self::assertInstanceOf(FileReference::class, $image);
        self::assertSame(1, $image->getUid());
    }

    /**
     * @test
     */
    public function fillsImageRelationForEventTopic(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventTopicWithImage.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, EventTopic::class);
        self::assertInstanceOf(EventTopic::class, $model);

        $image = $model->getImage();
        self::assertInstanceOf(FileReference::class, $image);
        self::assertSame(1, $image->getUid());
    }

    /**
     * @test
     */
    public function mapsMissingImageRelationToNullForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithMissingImage.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, SingleEvent::class);
        self::assertInstanceOf(SingleEvent::class, $model);

        self::assertNull($model->getImage());
    }

    /**
     * @test
     */
    public function mapsMissingImageRelationToNullForEventTopic(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventTopicWithMissingImage.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, EventTopic::class);
        self::assertInstanceOf(EventTopic::class, $model);

        self::assertNull($model->getImage());
    }
}
