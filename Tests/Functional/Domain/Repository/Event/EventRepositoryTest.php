<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Tests\Functional\Domain\Repository\Event;

use OliverKlee\Seminars\Domain\Model\AccommodationOption;
use OliverKlee\Seminars\Domain\Model\Category;
use OliverKlee\Seminars\Domain\Model\Event\EventDate;
use OliverKlee\Seminars\Domain\Model\Event\EventDateInterface;
use OliverKlee\Seminars\Domain\Model\Event\EventInterface;
use OliverKlee\Seminars\Domain\Model\Event\EventStatistics;
use OliverKlee\Seminars\Domain\Model\Event\EventTopic;
use OliverKlee\Seminars\Domain\Model\Event\NullEventTopic;
use OliverKlee\Seminars\Domain\Model\Event\SingleEvent;
use OliverKlee\Seminars\Domain\Model\Event\TimeSlot;
use OliverKlee\Seminars\Domain\Model\EventType;
use OliverKlee\Seminars\Domain\Model\FoodOption;
use OliverKlee\Seminars\Domain\Model\FrontendUser;
use OliverKlee\Seminars\Domain\Model\Organizer;
use OliverKlee\Seminars\Domain\Model\PaymentMethod;
use OliverKlee\Seminars\Domain\Model\RegistrationCheckbox;
use OliverKlee\Seminars\Domain\Model\Speaker;
use OliverKlee\Seminars\Domain\Model\TargetGroup;
use OliverKlee\Seminars\Domain\Model\Venue;
use OliverKlee\Seminars\Domain\Repository\AbstractRawDataCapableRepository;
use OliverKlee\Seminars\Domain\Repository\Event\EventRepository;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Extbase\Domain\Model\FileReference;
use TYPO3\CMS\Extbase\Persistence\Repository;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * @covers \OliverKlee\Seminars\Domain\Model\Event\Event
 * @covers \OliverKlee\Seminars\Domain\Model\Event\EventDate
 * @covers \OliverKlee\Seminars\Domain\Model\Event\EventDateTrait
 * @covers \OliverKlee\Seminars\Domain\Model\Event\EventTopic
 * @covers \OliverKlee\Seminars\Domain\Model\Event\EventTopicTrait
 * @covers \OliverKlee\Seminars\Domain\Model\Event\EventTrait
 * @covers \OliverKlee\Seminars\Domain\Model\Event\SingleEvent
 * @covers \OliverKlee\Seminars\Domain\Repository\AbstractRawDataCapableRepository
 * @covers \OliverKlee\Seminars\Domain\Repository\Event\EventRepository
 */
final class EventRepositoryTest extends FunctionalTestCase
{
    private const ASSERTIONS_PATH = __DIR__ . '/Assertions';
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

    private EventRepository $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = $this->get(EventRepository::class);
    }

    private function initializeBackEndUser(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/BackEndUser.csv');
        $GLOBALS['LANG'] = $this
            ->get(LanguageServiceFactory::class)
            ->createFromUserPreferences($this->setUpBackendUser(1));
    }

    /**
     * @test
     */
    public function isRepository(): void
    {
        self::assertInstanceOf(Repository::class, $this->subject);
    }

    /**
     * @test
     */
    public function isRawDataCapableRepository(): void
    {
        self::assertInstanceOf(AbstractRawDataCapableRepository::class, $this->subject);
    }

    /**
     * @test
     */
    public function mapsSingleEventWithAllFields(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/SingleEventWithAllFields.csv');

        $result = $this->subject->findByUid(1);

        self::assertInstanceOf(SingleEvent::class, $result);
        self::assertFalse($result->isHidden());
        self::assertSame('Jousting', $result->getInternalTitle());
        self::assertSame('Jousting', $result->getDisplayTitle());
        self::assertSame('There is no glory in prevention.', $result->getDescription());
        self::assertSame('WE LIKE TEASER', $result->getTeaser());
        self::assertEquals(new \DateTime('2022-04-02 10:00'), $result->getStart());
        self::assertEquals(new \DateTime('2022-04-03 18:00'), $result->getEnd());
        self::assertEquals(new \DateTime('2022-01-01 00:00'), $result->getRegistrationStart());
        self::assertEquals(new \DateTime('2022-03-02 10:00'), $result->getEarlyBirdDeadline());
        self::assertEquals(new \DateTime('2022-04-01 10:00'), $result->getRegistrationDeadline());
        self::assertEquals(new \DateTime('2023-04-01 10:00'), $result->getDownloadStartDate());
        self::assertEquals(new \DateTime('2025-04-01 10:00'), $result->getBillingStart());
        self::assertTrue($result->isRegistrationRequired());
        self::assertTrue($result->hasWaitingList());
        self::assertSame(5, $result->getMinimumNumberOfRegistrations());
        self::assertSame(20, $result->getMaximumNumberOfRegistrations());
        self::assertEqualsWithDelta(150.0, $result->getStandardPrice(), 0.0001);
        self::assertEqualsWithDelta(125.0, $result->getEarlyBirdPrice(), 0.0001);
        self::assertSame(15, $result->getOwnerUid());
        self::assertNull($result->getEventType());
        self::assertTrue($result->hasAdditionalTerms());
        self::assertTrue($result->isMultipleRegistrationPossible());
        self::assertSame(5, $result->getNumberOfOfflineRegistrations());
        self::assertSame(EventInterface::STATUS_CONFIRMED, $result->getStatus());
        self::assertEqualsWithDelta(100.0, $result->getSpecialPrice(), 0.0001);
        self::assertEqualsWithDelta(75.0, $result->getSpecialEarlyBirdPrice(), 0.0001);
        self::assertSame(EventDateInterface::EVENT_FORMAT_ONLINE, $result->getEventFormat());
        self::assertSame('https://webinar.example.com/', $result->getWebinarUrl());
        self::assertSame('Some more text for the attendees', $result->getAdditionalEmailText());
        self::assertSame('conference room 2', $result->getRoom());
        self::assertSame('jousting/1', $result->getSlug());
    }

    /**
     * @test
     */
    public function mapsNotSetDateTimesForSingleEventAsNull(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithoutData.csv');

        $result = $this->subject->findByUid(1);

        self::assertInstanceOf(SingleEvent::class, $result);
        self::assertNull($result->getStart());
        self::assertNull($result->getEnd());
        self::assertNull($result->getEarlyBirdDeadline());
        self::assertNull($result->getRegistrationDeadline());
    }

    /**
     * @test
     */
    public function mapsEventTopicWithAllFields(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/EventTopicWithAllFields.csv');

        $result = $this->subject->findByUid(1);

        self::assertInstanceOf(EventTopic::class, $result);
        self::assertSame('Jousting topic', $result->getInternalTitle());
        self::assertSame('Jousting topic', $result->getDisplayTitle());
        self::assertSame('There is no glory in prevention.', $result->getDescription());
        self::assertSame('WE LIKE TEASER', $result->getTeaser());
        self::assertEqualsWithDelta(150.0, $result->getStandardPrice(), 0.0001);
        self::assertEqualsWithDelta(125.0, $result->getEarlyBirdPrice(), 0.0001);
        self::assertSame(15, $result->getOwnerUid());
        self::assertNull($result->getEventType());
        self::assertTrue($result->hasAdditionalTerms());
        self::assertTrue($result->isMultipleRegistrationPossible());
        self::assertEqualsWithDelta(100.0, $result->getSpecialPrice(), 0.0001);
        self::assertEqualsWithDelta(75.0, $result->getSpecialEarlyBirdPrice(), 0.0001);
    }

    /**
     * @test
     */
    public function mapsEventDateWithAllFields(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/EventDateAndTopicWithAllFields.csv');

        $result = $this->subject->findByUid(1);

        self::assertInstanceOf(EventDate::class, $result);
        self::assertSame('Jousting date', $result->getInternalTitle());
        self::assertSame('Jousting topic', $result->getDisplayTitle());
        self::assertSame('There is no glory in prevention.', $result->getDescription());
        self::assertSame('WE LIKE TEASER', $result->getTeaser());
        self::assertEquals(new \DateTime('2022-04-02 10:00'), $result->getStart());
        self::assertEquals(new \DateTime('2022-04-03 18:00'), $result->getEnd());
        self::assertEquals(new \DateTime('2022-01-01 00:00'), $result->getRegistrationStart());
        self::assertEquals(new \DateTime('2022-03-02 10:00'), $result->getEarlyBirdDeadline());
        self::assertEquals(new \DateTime('2022-04-01 10:00'), $result->getRegistrationDeadline());
        self::assertEquals(new \DateTime('2023-04-01 10:00'), $result->getDownloadStartDate());
        self::assertEquals(new \DateTime('2025-04-01 10:00'), $result->getBillingStart());
        self::assertTrue($result->isRegistrationRequired());
        self::assertTrue($result->hasWaitingList());
        self::assertSame(5, $result->getMinimumNumberOfRegistrations());
        self::assertSame(20, $result->getMaximumNumberOfRegistrations());
        self::assertSame(15, $result->getOwnerUid());
        self::assertSame(5, $result->getNumberOfOfflineRegistrations());
        self::assertSame(EventInterface::STATUS_CONFIRMED, $result->getStatus());
    }

    /**
     * @test
     */
    public function mapsNotSetDateTimesForEventDateAsNull(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithoutData.csv');

        $result = $this->subject->findByUid(1);

        self::assertInstanceOf(SingleEvent::class, $result);
        self::assertNull($result->getStart());
        self::assertNull($result->getEnd());
        self::assertNull($result->getEarlyBirdDeadline());
        self::assertNull($result->getRegistrationDeadline());
    }

    /**
     * @test
     */
    public function canPersistSingleEvent(): void
    {
        $event = new SingleEvent();
        $this->subject->add($event);
        $this->subject->persistAll();

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/persistence/SingleEvent.csv');
    }

    /**
     * @test
     */
    public function canPersistEventTopic(): void
    {
        $event = new EventTopic();
        $this->subject->add($event);
        $this->subject->persistAll();

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/persistence/EventTopic.csv');
    }

    /**
     * @test
     */
    public function canPersistEventDate(): void
    {
        $event = new EventDate();
        $this->subject->add($event);
        $this->subject->persistAll();

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/persistence/EventDate.csv');
    }

    /**
     * @test
     */
    public function canPersistSingleEventWithStatistics(): void
    {
        $event = new SingleEvent();
        $event->setStatistics(new EventStatistics(0, 0, 0, 0, 0, 0, false));
        $this->subject->add($event);
        $this->subject->persistAll();

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/persistence/SingleEvent.csv');
    }

    /**
     * @test
     */
    public function mapsEventTopicAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/EventDateAndTopicWithAllFields.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(EventDate::class, $result);

        $topic = $result->getTopic();
        self::assertInstanceOf(EventTopic::class, $topic);
        self::assertSame(2, $topic->getUid());
        self::assertSame('Jousting topic', $topic->getInternalTitle());
    }

    /**
     * @test
     */
    public function mapsEmptyEventTypeAssociationForSingleEventAsNull(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/SingleEventWithAllFields.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(SingleEvent::class, $result);

        self::assertNull($result->getEventType());
    }

    /**
     * @test
     */
    public function mapsDeletedEventTypeAssociationForSingleEventAsNull(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/SingleEventWithDeletedEventType.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(SingleEvent::class, $result);

        self::assertNull($result->getEventType());
    }

    /**
     * @test
     */
    public function mapsEmptyEventTypeAssociationForEventTopicAsNull(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/EventTopicWithAllFields.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(EventTopic::class, $result);

        self::assertNull($result->getEventType());
    }

    /**
     * @test
     */
    public function mapsEmptyEventTypeAssociationForEventDateAsNull(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/EventDateAndTopicWithAllFields.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(EventDate::class, $result);

        self::assertNull($result->getEventType());
    }

    /**
     * @test
     */
    public function mapsEventTypeAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithEventType.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(SingleEvent::class, $result);

        $eventType = $result->getEventType();
        self::assertInstanceOf(EventType::class, $eventType);
        self::assertSame(1, $eventType->getUid());
    }

    /**
     * @test
     */
    public function mapsEventTypeAssociationForEventTopic(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventTopicWithEventType.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(EventTopic::class, $result);

        $eventType = $result->getEventType();
        self::assertInstanceOf(EventType::class, $eventType);
        self::assertSame(1, $eventType->getUid());
    }

    /**
     * @test
     */
    public function mapsEventTypeAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateAndTopicWithEventType.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(EventDate::class, $result);

        $eventType = $result->getEventType();
        self::assertInstanceOf(EventType::class, $eventType);
        self::assertSame(1, $eventType->getUid());
    }

    /**
     * @test
     */
    public function mapsVenuesAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithVenue.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(SingleEvent::class, $result);

        $associatedModels = $result->getVenues();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(Venue::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsVenuesAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateWithVenue.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(EventDate::class, $result);

        $associatedModels = $result->getVenues();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(Venue::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsSpeakersAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithSpeaker.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(SingleEvent::class, $result);

        $associatedModels = $result->getSpeakers();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(Speaker::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsSpeakersAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateWithSpeaker.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(EventDate::class, $result);

        $associatedModels = $result->getSpeakers();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(Speaker::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsOrganizersAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithOrganizer.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(SingleEvent::class, $result);

        $associatedModels = $result->getOrganizers();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(Organizer::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsOrganizersAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateWithOrganizer.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(EventDate::class, $result);

        $associatedModels = $result->getOrganizers();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(Organizer::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsAccommodationOptionsAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithAccommodationOption.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(SingleEvent::class, $result);

        $associatedModels = $result->getAccommodationOptions();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(AccommodationOption::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsAccommodationOptionsAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateWithAccommodationOption.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(EventDate::class, $result);

        $associatedModels = $result->getAccommodationOptions();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(AccommodationOption::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsFoodOptionsAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithFoodOption.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(SingleEvent::class, $result);

        $associatedModels = $result->getFoodOptions();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(FoodOption::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsFoodOptionsAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateWithFoodOption.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(EventDate::class, $result);

        $associatedModels = $result->getFoodOptions();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(FoodOption::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsRegistrationCheckboxesAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithRegistrationCheckbox.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(SingleEvent::class, $result);

        $associatedModels = $result->getRegistrationCheckboxes();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(RegistrationCheckbox::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsRegistrationCheckboxesAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateWithRegistrationCheckbox.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(EventDate::class, $result);

        $associatedModels = $result->getRegistrationCheckboxes();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(RegistrationCheckbox::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsPaymentMethodsAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithPaymentMethod.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(SingleEvent::class, $result);

        $associatedModels = $result->getPaymentMethods();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(PaymentMethod::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsPaymentMethodsAssociationForEventTopic(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventTopicWithPaymentMethod.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(EventTopic::class, $result);

        $associatedModels = $result->getPaymentMethods();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(PaymentMethod::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsDownloadsForAttendeesAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/SingleEventWithOneDownloadForAttendees.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(SingleEvent::class, $result);

        $associatedModels = $result->getDownloadsForAttendees();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(FileReference::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsDownloadsForAttendeesAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/EventDateWithOneDownloadForAttendees.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(EventDate::class, $result);

        $associatedModels = $result->getDownloadsForAttendees();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(FileReference::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsCategoriesAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/SingleEventWithCategory.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(SingleEvent::class, $result);

        $associatedModels = $result->getCategories();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(Category::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsCategoriesAssociationForEventTopic(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/EventTopicWithCategory.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(EventTopic::class, $result);

        $associatedModels = $result->getCategories();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(Category::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsCategoriesAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/EventDateWithTopicWithCategory.csv');

        $result = $this->subject->findByUid(2);
        self::assertInstanceOf(EventDate::class, $result);

        $associatedModels = $result->getCategories();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(Category::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsTargetGroupsAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/SingleEventWithTargetGroup.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(SingleEvent::class, $result);

        $associatedModels = $result->getTargetGroups();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(TargetGroup::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsTargetGroupsAssociationForEventTopic(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/EventTopicWithTargetGroup.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(EventTopic::class, $result);

        $associatedModels = $result->getTargetGroups();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(TargetGroup::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsTargetGroupsAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/EventDateWithTopicWithTargetGroup.csv');

        $result = $this->subject->findByUid(2);
        self::assertInstanceOf(EventDate::class, $result);

        $associatedModels = $result->getTargetGroups();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(TargetGroup::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function findOneByUidForBackendCanFindVisibleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventOnPage.csv');

        $result = $this->subject->findOneByUidForBackend(1);

        self::assertInstanceOf(SingleEvent::class, $result);
    }

    /**
     * @test
     */
    public function findOneByUidForBackendIgnoresDeletedEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/DeletedSingleEventOnPage.csv');

        $result = $this->subject->findOneByUidForBackend(1);

        self::assertNull($result);
    }

    /**
     * @test
     */
    public function findOneByUidForBackendCanFindHiddenEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/HiddenSingleEventOnPage.csv');

        $result = $this->subject->findOneByUidForBackend(1);

        self::assertInstanceOf(SingleEvent::class, $result);
        self::assertTrue($result->isHidden());
    }

    /**
     * @test
     */
    public function findSingleEventsAndEventDatesByOwnerUidFindsSingleEventWithTheProvidedOwnerUid(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findSingleEventsAndEventDatesByOwnerUid/SingleEventWithOwner.csv');

        $result = $this->subject->findSingleEventsAndEventDatesByOwnerUid(42);

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findSingleEventsAndEventDatesByOwnerUidForUidZeroIgnoresEventWithoutOwner(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findSingleEventsAndEventDatesByOwnerUid/SingleEventWithoutOwner.csv',
        );

        $result = $this->subject->findSingleEventsAndEventDatesByOwnerUid(0);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findSingleEventsAndEventDatesByOwnerUidFindsSingleEventWithTheProvidedOwnerUidOnAnyPage(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findSingleEventsAndEventDatesByOwnerUid/SingleEventWithOwnerOnPage.csv',
        );

        $result = $this->subject->findSingleEventsAndEventDatesByOwnerUid(42);

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findSingleEventsAndEventDatesByOwnerUidIgnoresSingleEventWithOtherOwnerUid(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findSingleEventsAndEventDatesByOwnerUid/SingleEventWithOwner.csv');

        $result = $this->subject->findSingleEventsAndEventDatesByOwnerUid(5);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findSingleEventsAndEventDatesByOwnerUidFindsEventDatesWithTheProvidedOwnerUid(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findSingleEventsAndEventDatesByOwnerUid/EventDateWithOwner.csv');

        $result = $this->subject->findSingleEventsAndEventDatesByOwnerUid(42);

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(EventDate::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findSingleEventsAndEventDatesByOwnerUidIgnoresEventTopicsWithTheProvidedOwnerUid(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findSingleEventsAndEventDatesByOwnerUid/EventTopicWithOwner.csv');

        $result = $this->subject->findSingleEventsAndEventDatesByOwnerUid(42);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findSingleEventsAndEventDatesByOwnerUidSortsEventByInternalTitleInAscendingOrder(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findSingleEventsAndEventDatesByOwnerUid/TwoSingleEventsWithOwner.csv',
        );

        $result = $this->subject->findSingleEventsAndEventDatesByOwnerUid(42);

        self::assertCount(2, $result);
        $firstMatch = $result[0];
        self::assertSame(2, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function updateRegistrationCounterCacheForNoRegistrationsSetsCounterCacheToZero(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/SingleEventWithAllFields.csv');
        $event = $this->subject->findByUid(1);

        $this->subject->updateRegistrationCounterCache($event);

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/persistence/SingleEventWithZeroRegistrations.csv');
    }

    /**
     * @test
     */
    public function updateRegistrationCounterCacheForRegistrationsSetsCounterCacheToRegistrationsCount(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/persistence/SingleEventWithTwoRegistrationsWithZeroCounterCache.csv',
        );
        $event = $this->subject->findByUid(1);

        $this->subject->updateRegistrationCounterCache($event);

        $this->assertCSVDataSet(
            self::ASSERTIONS_PATH . '/persistence/SingleEventWithTwoRegistrationsWithTwoCounterCache.csv',
        );
    }

    /**
     * @test
     */
    public function updateRegistrationCounterCacheIgnoresHiddenRegistrations(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/persistence/SingleEventWithHiddenRegistrationWithZeroCounterCache.csv',
        );
        $event = $this->subject->findByUid(1);

        $this->subject->updateRegistrationCounterCache($event);

        $this->assertCSVDataSet(
            self::ASSERTIONS_PATH . '/persistence/SingleEventWithHiddenRegistrationWithZeroCounterCache.csv',
        );
    }

    /**
     * @test
     */
    public function updateRegistrationCounterCacheIgnoresDeletedRegistrations(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/persistence/SingleEventWithDeletedRegistrationWithZeroCounterCache.csv',
        );
        $event = $this->subject->findByUid(1);

        $this->subject->updateRegistrationCounterCache($event);

        $this->assertCSVDataSet(
            self::ASSERTIONS_PATH . '/persistence/SingleEventWithDeletedRegistrationWithZeroCounterCache.csv',
        );
    }

    /**
     * @test
     */
    public function findByPageUidInBackEndModeForNoEventsReturnsEmptyArray(): void
    {
        $result = $this->subject->findByPageUidInBackEndMode(0);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findByPageUidInBackEndModeFindsSingleEventOnGivenPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventOnPage.csv');

        $result = $this->subject->findByPageUidInBackEndMode(1);

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findByPageUidInBackEndModeFindsEventDateOnGivenPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateOnPage.csv');

        $result = $this->subject->findByPageUidInBackEndMode(1);

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(EventDate::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findByPageUidInBackEndModeFindsEventTopicOnGivenPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventTopicOnPage.csv');

        $result = $this->subject->findByPageUidInBackEndMode(1);

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(EventTopic::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findByPageUidInBackEndModeIgnoresSingleEventOnOtherPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventOnPage.csv');

        $result = $this->subject->findByPageUidInBackEndMode(2);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findByPageUidInBackEndModeIgnoresDeletedEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/DeletedSingleEventOnPage.csv');

        $result = $this->subject->findByPageUidInBackEndMode(1);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findByPageUidInBackEndModeCanFindHiddenEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/HiddenSingleEventOnPage.csv');

        $result = $this->subject->findByPageUidInBackEndMode(1);

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findByPageUidInBackEndModeCanFindTimedEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/TimedSingleEventOnPage.csv');

        $result = $this->subject->findByPageUidInBackEndMode(1);

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findByPageUidInBackEndModeSortsEventByBeginDateInDescendingOrder(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/TwoSingleEventsOnPage.csv');

        $result = $this->subject->findByPageUidInBackEndMode(1);

        self::assertCount(2, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(2, $firstMatch->getUid());
    }

    /**
     * @return array<non-empty-string, array{0: string}>
     */
    public static function emptySearchTermDataProvider(): array
    {
        return [
            'empty string' => [''],
            'whitespace only' => [" \t\n\r"],
        ];
    }

    /**
     * @test
     *
     * @dataProvider emptySearchTermDataProvider
     */
    public function findBySearchTermInBackEndModeWithEmptySearchTermForNoEventsReturnsEmptyArray(
        string $searchTerm
    ): void {
        $result = $this->subject->findBySearchTermInBackEndMode(0, $searchTerm);

        self::assertSame([], $result);
    }

    /**
     * @test
     *
     * @dataProvider emptySearchTermDataProvider
     */
    public function findBySearchTermInBackEndModeWithEmptySearchTermFindsSingleEventOnGivenPage(
        string $searchTerm
    ): void {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, $searchTerm);

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     *
     * @dataProvider emptySearchTermDataProvider
     */
    public function findBySearchTermInBackEndModeWithEmptySearchTermFindsEventDateOnGivenPage(string $searchTerm): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, $searchTerm);

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(EventDate::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     *
     * @dataProvider emptySearchTermDataProvider
     */
    public function findBySearchTermInBackEndModeWithEmptySearchTermFindsEventTopicOnGivenPage(string $searchTerm): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventTopicOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, $searchTerm);

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(EventTopic::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     *
     * @dataProvider emptySearchTermDataProvider
     */
    public function findBySearchTermInBackEndModeWithEmptySearchTermIgnoresSingleEventOnOtherPage(
        string $searchTerm
    ): void {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(2, $searchTerm);

        self::assertSame([], $result);
    }

    /**
     * @test
     *
     * @dataProvider emptySearchTermDataProvider
     */
    public function findBySearchTermInBackEndModeWithEmptySearchTermIgnoresDeletedEvent(string $searchTerm): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/DeletedSingleEventOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, $searchTerm);

        self::assertSame([], $result);
    }

    /**
     * @test
     *
     * @dataProvider emptySearchTermDataProvider
     */
    public function findBySearchTermInBackEndModeWithEmptySearchTermCanFindHiddenEvent(string $searchTerm): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/HiddenSingleEventOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, $searchTerm);

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     *
     * @dataProvider emptySearchTermDataProvider
     */
    public function findBySearchTermInBackEndModeWithEmptySearchTermCanFindTimedEvent(string $searchTerm): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/TimedSingleEventOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, $searchTerm);

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     *
     * @dataProvider emptySearchTermDataProvider
     */
    public function findBySearchTermInBackEndModeWithEmptySearchTermSortsEventByBeginDateInDescendingOrder(
        string $searchTerm
    ): void {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/TwoSingleEventsOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, $searchTerm);

        self::assertCount(2, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(2, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeFindsVisibleSingleEventWithMatchingUidOnPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, '1');

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeFindsVisibleEventDateWithMatchingUidOnPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, '1');

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(EventDate::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeFindsVisibleEventTopicWithMatchingUidOnPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventTopicOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, '1');

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(EventTopic::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeFindsVisibleEventWithMatchingUidMinusWhitespaceOnPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, ' 1 ');

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeFindsHiddenEventWithMatchingUidOnPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/HiddenSingleEventOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, '1');

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeFindsTimedEventWithMatchingUidOnPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/TimedSingleEventOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, '1');

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeIgnoresDeletedEventWithMatchingUidOnPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/DeletedSingleEventOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, '1');

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeIgnoresVisibleEventWithMatchingUidOnOtherPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(2, '1');

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeIgnoresVisibleEventWithNonMatchingUidOnPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, '15');

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeIgnoresVisibleEventWithUidOnlyInTitleOnPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithIntegerTitleOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, '9');

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeIgnoresVisibleEventWithSubstringUidOnlyInTitleOnPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithWhitespaceIntegerTitleOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, '9');

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeFindsVisibleSingleEventWithExactlyMatchingTitleOnPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithTitleOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, 'single event');

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeFindsVisibleSingleEventWithLeftSubstringMatch(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithTitleOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, 'sing');

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeFindsVisibleSingleEventWithRightSubstringMatch(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithTitleOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, 'vent');

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeFindsVisibleSingleEventWithMiddleStringMatch(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithTitleOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, 'gle ev');

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeFindsVisibleSingleEventWithSingleCharacterSubstringMatch(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithTitleOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, 'e');

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @return array<non-empty-string, array{0: non-empty-string}>
     */
    public static function sqlCharactersDataProvider(): array
    {
        return [
            ';' => [';'],
            ',' => [','],
            '(' => ['('],
            ')' => [')'],
            'double quote' => ['"'],
            'single quote' => ["'"],
            '%' => ['%'],
            '-' => ['-'],
            '_' => ['_'],
        ];
    }

    /**
     * @test
     *
     * @param non-empty-string $searchTerm
     *
     * @dataProvider sqlCharactersDataProvider
     */
    public function findBySearchTermInBackEndModeFindsVisibleSingleEventWithSqlCharacterMatch(string $searchTerm): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithSqlCharactersTitleOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, $searchTerm);

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeSortsEventByBeginDateInDescendingOrder(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/TwoSingleEventsOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, 'single event');

        self::assertCount(2, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(2, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeFindsVisibleEventDateWithMatchingTitleOnPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventDateWithTitleOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, 'event date');

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(EventDate::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeFindsVisibleEventTopicWithMatchingTitleOnPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/EventTopicWithTitleOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, 'event topic');

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(EventTopic::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeFindsVisibleEventWithTitleMatchMinusWhitespaceOnPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithTitleOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, ' single event ');

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeFindsHiddenEventWithMatchingTitleOnPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/HiddenSingleEventWithTitleOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, 'Hidden single event on page');

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeFindsTimedEventWithMatchingTitleOnPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/TimedSingleEventWithTitleOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(
            1,
            'Timed single event with title on page',
        );

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeIgnoresDeletedEventWithMatchingTitleOnPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/DeletedSingleEventWithTitleOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(
            1,
            'Deleted single event with title on page',
        );

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeIgnoresVisibleEventWithMatchingTitleOnOtherPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithTitleOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(2, 'single event');

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeIgnoresVisibleEventWithCompletelyDifferentTitleOnPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithTitleOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, 'no dice');

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findBySearchTermInBackEndModeIgnoresVisibleEventWithTwoSearchWordsInReverseOrder(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventWithTitleOnPage.csv');

        $result = $this->subject->findBySearchTermInBackEndMode(1, 'event single');

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function enrichWithRawDataCanBeCalledWithEmptyArray(): void
    {
        $events = [];

        $this->subject->enrichWithRawData($events);

        self::assertSame([], $events);
    }

    /**
     * @test
     */
    public function enrichWithRawDataAddsRawDataToEvents(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/SingleEventWithAllFields.csv');
        $event = $this->subject->findByUid(1);
        self::assertInstanceOf(SingleEvent::class, $event);
        $events = [$event];

        $this->subject->enrichWithRawData($events);

        $rawData = $event->getRawData();
        self::assertIsArray($rawData);
        self::assertSame(1, $rawData['uid']);
        self::assertSame('Jousting', $rawData['title']);
    }

    /**
     * @test
     */
    public function enrichWithRawDataCanEnrichHiddenEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/HiddenSingleEventWithTitleOnPage.csv');
        $events = $this->subject->findByPageUidInBackEndMode(1);
        $this->subject->findByUid(1);
        self::assertCount(1, $events);
        $event = $events[0];
        self::assertInstanceOf(SingleEvent::class, $event);

        $this->subject->enrichWithRawData($events);

        $rawData = $event->getRawData();
        self::assertIsArray($rawData);
        self::assertSame(1, $rawData['uid']);
        self::assertSame('Hidden single event on page', $rawData['title']);
    }

    /**
     * @test
     */
    public function hideViaDataHandlerWithUidOfExistingVisibleEventMarksEventAsHidden(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventOnPage.csv');

        $this->subject->hideViaDataHandler(1);

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/HiddenSingleEventOnPage.csv');
    }

    /**
     * @test
     */
    public function hideViaDataHandlerWithUidOfInexistentEventKeepsOtherVisibleEventsUnchanged(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventOnPage.csv');

        $this->subject->hideViaDataHandler(2);

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/SingleEventOnPage.csv');
    }

    /**
     * @test
     */
    public function hideViaDataHandlerWithUidOfExistingHiddenEventKeepsEventHidden(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/HiddenSingleEventOnPage.csv');

        $this->subject->hideViaDataHandler(1);

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/HiddenSingleEventOnPage.csv');
    }

    /**
     * @test
     */
    public function unhideViaDataHandlerWithUidOfExistingHiddenEventMarksEventAsVisible(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/HiddenSingleEventOnPage.csv');

        $this->subject->unhideViaDataHandler(1);

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/SingleEventOnPage.csv');
    }

    /**
     * @test
     */
    public function unhideViaDataHandlerWithUidOfInexistentEventKeepsOtherHiddenEventsUnchanged(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/HiddenSingleEventOnPage.csv');

        $this->subject->unhideViaDataHandler(2);

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/HiddenSingleEventOnPage.csv');
    }

    /**
     * @test
     */
    public function unhideViaDataHandlerWithUidOfExistingVisibleEventKeepsEventVisible(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventOnPage.csv');

        $this->subject->unhideViaDataHandler(1);

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/SingleEventOnPage.csv');
    }

    /**
     * @test
     */
    public function deleteViaDataHandlerWithUidOfExistingVisibleEventMarksEventAsDeleted(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventOnPage.csv');

        $this->subject->deleteViaDataHandler(1);

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/DeletedSingleEventOnPage.csv');
    }

    /**
     * @test
     */
    public function deleteViaDataHandlerWithUidOfExistingHiddenEventMarksEventAsDeleted(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/HiddenSingleEventOnPage.csv');

        $this->subject->deleteViaDataHandler(1);

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/DeletedHiddenSingleEventOnPage.csv');
    }

    /**
     * @test
     */
    public function deleteViaDataHandlerWithUidOfInexistentEventKeepsOtherVisibleEventsUnchanged(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/SingleEventOnPage.csv');

        $this->subject->deleteViaDataHandler(2);

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/SingleEventOnPage.csv');
    }

    /**
     * @test
     */
    public function deleteViaDataHandlerWithUidOfExistingDeletedEventKeepsEventDeleted(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/DeletedSingleEventOnPage.csv');

        $this->subject->deleteViaDataHandler(1);

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/DeletedSingleEventOnPage.csv');
    }

    /**
     * @test
     */
    public function duplicateViaDataHandlerCreatesCopyOnSamePage(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/duplicateViaDataHandler/SingleEventOnPage.csv');

        $this->subject->duplicateViaDataHandler(1);

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/duplicateViaDataHandler/SingleEventAndDuplicateOnPage.csv');
    }

    /**
     * @test
     */
    public function duplicateViaDataHandlerMakesCopyHidden(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/duplicateViaDataHandler/VisibleSingleEvent.csv');

        $this->subject->duplicateViaDataHandler(1);

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/duplicateViaDataHandler/VisibleSingleEventAndDuplicate.csv');
    }

    /**
     * @test
     */
    public function duplicateViaDataHandlerCanCreateCopyOfHiddenEvent(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/duplicateViaDataHandler/HiddenSingleEvent.csv');

        $this->subject->duplicateViaDataHandler(1);

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/duplicateViaDataHandler/HiddenSingleEventAndDuplicate.csv');
    }

    /**
     * @test
     */
    public function duplicateViaDataHandlerCopiesScalarData(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/duplicateViaDataHandler/SingleEventWithScalarData.csv');

        $this->subject->duplicateViaDataHandler(1);

        $this->assertCSVDataSet(
            self::ASSERTIONS_PATH . '/duplicateViaDataHandler/SingleEventWithScalarDataAndDuplicate.csv',
        );
    }

    /**
     * @test
     */
    public function duplicateViaDataHandlerCopiesToOneRelations(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/duplicateViaDataHandler/SingleEventWithToOneRelations.csv');

        $this->subject->duplicateViaDataHandler(1);

        $this->assertCSVDataSet(
            self::ASSERTIONS_PATH . '/duplicateViaDataHandler/SingleEventWithToOneRelationsAndDuplicate.csv',
        );
    }

    /**
     * @test
     */
    public function duplicateViaDataHandlerKeepsTopicForDate(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/duplicateViaDataHandler/EventDate.csv');

        $this->subject->duplicateViaDataHandler(2);

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/duplicateViaDataHandler/EventDateAndDuplicate.csv');
    }

    /**
     * @test
     */
    public function duplicateViaDataHandlerCopiesToManyRelations(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/duplicateViaDataHandler/SingleEventWithOrganizer.csv');

        $this->subject->duplicateViaDataHandler(1);

        $this->assertCSVDataSet(
            self::ASSERTIONS_PATH . '/duplicateViaDataHandler/SingleEventWithOrganizerAndDuplicate.csv',
        );
    }

    /**
     * @test
     */
    public function duplicateViaDataHandlerSetsSomeFieldsToDefaultValues(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/duplicateViaDataHandler/SingleEventWithDataToReset.csv');

        $this->subject->duplicateViaDataHandler(1);

        $this->assertCSVDataSet(
            self::ASSERTIONS_PATH . '/duplicateViaDataHandler/SingleEventAndDuplicateWithResetData.csv',
        );
    }

    /**
     * @test
     *
     * @deprecated #1324 will be removed in seminars 6.0
     */
    public function duplicateViaDataHandlerForEventWithRegistrationsResetsRegistrationsCounterToZero(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/duplicateViaDataHandler/SingleEventWithOneRegistration.csv');

        $this->subject->duplicateViaDataHandler(1);

        $this->assertCSVDataSet(
            self::ASSERTIONS_PATH
            . '/duplicateViaDataHandler/SingleEventWithOneRegistrationAndDuplicateWithoutRegistrations.csv',
        );
    }

    /**
     * @test
     *
     * @deprecated #1324 will be removed in seminars 6.0
     */
    public function duplicateViaDataHandlerForEventWithRegistrationsDoesNotDuplicateRegistrations(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/duplicateViaDataHandler/SingleEventWithOneRegistration.csv');

        $this->subject->duplicateViaDataHandler(1);

        $this->assertCSVDataSet(
            self::ASSERTIONS_PATH
            . '/duplicateViaDataHandler/SingleEventWithOneRegistrationAndDuplicateWithRegistrations.csv',
        );
    }

    /**
     * @test
     */
    public function findInPastForNoEventsReturnsEmptyResult(): void
    {
        $result = $this->subject->findInPast();

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findInPastFindsPlannedSingleEventWithStartAndEndInPast(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findInPast/PlannedSingleEventInPast.csv');

        $result = $this->subject->findInPast();

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findInPastIgnoresHiddenPlannedSingleEventWithStartAndEndInPast(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findInPast/HiddenPlannedSingleEventInPast.csv');

        $result = $this->subject->findInPast();

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findInPastIgnoresDeletedPlannedSingleEventWithStartAndEndInPast(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findInPast/DeletedPlannedSingleEventInPast.csv');

        $result = $this->subject->findInPast();

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findInPastFindsConfirmedSingleEventWithStartAndEndInPast(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findInPast/ConfirmedSingleEventInPast.csv');

        $result = $this->subject->findInPast();

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findInPastIgnoresCanceledSingleEventWithStartAndEndInPast(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findInPast/CanceledSingleEventInPast.csv');

        $result = $this->subject->findInPast();

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findInPastIgnoresPlannedSingleEventWithStartAndEndInFuture(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findInPast/PlannedSingleEventInFuture.csv');

        $result = $this->subject->findInPast();

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findInPastIgnoresConfirmedSingleEventWithStartAndEndInFuture(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findInPast/ConfirmedSingleEventInFuture.csv');

        $result = $this->subject->findInPast();

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findInPastIgnoresCanceledSingleEventWithStartAndEndInFuture(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findInPast/CanceledSingleEventInFuture.csv');

        $result = $this->subject->findInPast();

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findInPastIgnoresCurrentlyRunningSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findInPast/PlannedRunningSingleEvent.csv');

        $result = $this->subject->findInPast();

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findInPastIgnoresPlannedSingleEventWithoutStartAndWithoutEnd(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findInPast/PlannedSingleEventWithoutStartAndWithoutEnd.csv');

        $result = $this->subject->findInPast();

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findInPastIgnoresSingleEventWithPastStartAndWithoutEnd(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findInPast/PlannedSingleEventWithPastStartAndWithoutEnd.csv');

        $result = $this->subject->findInPast();

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findInPastIgnoresSingleEventWithoutStartAndWithPastEnd(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findInPast/PlannedSingleEventWithoutStartAndWithPastEnd.csv');

        $result = $this->subject->findInPast();

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findInPastFindsPlannedEventDateWithStartAndEndInPast(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findInPast/PlannedEventDateInPast.csv');

        $result = $this->subject->findInPast();

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(EventDate::class, $firstMatch);
        self::assertSame(2, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findInPastIgnoresEventTopicWithStartAndEndInPast(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findInPast/EventTopicInPast.csv');

        $result = $this->subject->findInPast();

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findInPastOrdersSubsequentEventsFromLatestToOldest(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findInPast/TwoSubsequentPlannedSingleEventsInPast.csv');

        $result = $this->subject->findInPast();

        self::assertCount(2, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(2, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findInPastOrdersOverlappingEventsFromLatestToOldestStartDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findInPast/TwoOverlappingPlannedSingleEventsInPast.csv');

        $result = $this->subject->findInPast();

        self::assertCount(2, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(2, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findUpcomingForNoEventsReturnsEmptyResult(): void
    {
        $result = $this->subject->findUpcoming();

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findUpcomingIgnoresPlannedSingleEventWithStartAndEndInPast(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findUpcoming/PlannedSingleEventInPast.csv');

        $result = $this->subject->findUpcoming();

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findUpcomingIgnoresHiddenPlannedSingleEventWithStartAndEndInPast(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findUpcoming/HiddenPlannedSingleEventInPast.csv');

        $result = $this->subject->findUpcoming();

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findUpcomingIgnoresDeletedPlannedSingleEventWithStartAndEndInPast(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findUpcoming/DeletedPlannedSingleEventInPast.csv');

        $result = $this->subject->findUpcoming();

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findUpcomingIgnoresConfirmedSingleEventWithStartAndEndInPast(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findUpcoming/ConfirmedSingleEventInPast.csv');

        $result = $this->subject->findUpcoming();

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findUpcomingIgnoresCanceledSingleEventWithStartAndEndInPast(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findUpcoming/CanceledSingleEventInPast.csv');

        $result = $this->subject->findUpcoming();

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findUpcomingFindsPlannedSingleEventWithStartAndEndInFuture(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findUpcoming/PlannedSingleEventInFuture.csv');

        $result = $this->subject->findUpcoming();

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findUpcomingFindsConfirmedSingleEventWithStartAndEndInFuture(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findUpcoming/ConfirmedSingleEventInFuture.csv');

        $result = $this->subject->findUpcoming();

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findUpcomingIgnoresCanceledSingleEventWithStartAndEndInFuture(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findUpcoming/CanceledSingleEventInFuture.csv');

        $result = $this->subject->findUpcoming();

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findUpcomingFindsCurrentlyRunningSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findUpcoming/PlannedRunningSingleEvent.csv');

        $result = $this->subject->findUpcoming();

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findUpcomingFindsPlannedSingleEventWithoutStartAndWithoutEnd(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findUpcoming/PlannedSingleEventWithoutStartAndWithoutEnd.csv');

        $result = $this->subject->findUpcoming();

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(1, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findUpcomingIgnoresSingleEventWithPastStartAndWithoutEnd(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findUpcoming/PlannedSingleEventWithPastStartAndWithoutEnd.csv');

        $result = $this->subject->findUpcoming();

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findUpcomingIgnoresSingleEventWithOutStartAndWithEndInFuture(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findUpcoming/PlannedSingleEventWithoutStartAndWithEndInFuture.csv',
        );

        $result = $this->subject->findUpcoming();

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findUpcomingIgnoresSingleEventWithoutStartAndWithPastEnd(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findUpcoming/PlannedSingleEventWithoutStartAndWithPastEnd.csv');

        $result = $this->subject->findUpcoming();

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findUpcomingFindsPlannedEventDateWithStartAndEndInFuture(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findUpcoming/PlannedEventDateInFuture.csv');

        $result = $this->subject->findUpcoming();

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(EventDate::class, $firstMatch);
        self::assertSame(2, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findUpcomingIgnoresEventTopicWithStartAndEndInFuture(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findUpcoming/EventTopicInFuture.csv');

        $result = $this->subject->findUpcoming();

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findUpcomingOrdersSubsequentEventsFromOldestLatest(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findUpcoming/TwoSubsequentPlannedSingleEventsInFuture.csv');

        $result = $this->subject->findUpcoming();

        self::assertCount(2, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(2, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findUpcomingOrdersOverlappingEventsFromLatestToOldestStartDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findUpcoming/TwoOverlappingPlannedSingleEventsInFuture.csv');

        $result = $this->subject->findUpcoming();

        self::assertCount(2, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(SingleEvent::class, $firstMatch);
        self::assertSame(2, $firstMatch->getUid());
    }

    /**
     * @test
     */
    public function findAllTopicsPlusNullTopicForNoEventsReturnsNullEventTopicOnly(): void
    {
        $result = $this->subject->findAllTopicsPlusNullTopic();

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(NullEventTopic::class, $firstMatch);
    }

    /**
     * @test
     */
    public function findAllTopicsPlusNullTopicFindsEventTopic(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findAllTopicsPlusNullTopic/EventTopic.csv');

        $result = $this->subject->findAllTopicsPlusNullTopic();

        self::assertCount(2, $result);
        $firstMatch = $result[1];
        self::assertInstanceOf(EventTopic::class, $firstMatch);
    }

    /**
     * @test
     */
    public function findAllTopicsPlusNullTopicIgnoresEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findAllTopicsPlusNullTopic/EventDate.csv');

        $result = $this->subject->findAllTopicsPlusNullTopic();

        self::assertCount(1, $result);
    }

    /**
     * @test
     */
    public function findAllTopicsPlusNullTopicIgnoresSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findAllTopicsPlusNullTopic/SingleEvent.csv');

        $result = $this->subject->findAllTopicsPlusNullTopic();

        self::assertCount(1, $result);
    }

    /**
     * @test
     */
    public function findAllTopicsPlusNullTopicFindsTopicOnPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findAllTopicsPlusNullTopic/EventTopicOnPage.csv');

        $result = $this->subject->findAllTopicsPlusNullTopic();

        self::assertCount(2, $result);
        $firstMatch = $result[1];
        self::assertInstanceOf(EventTopic::class, $firstMatch);
    }

    /**
     * @test
     */
    public function findAllTopicsPlusNullTopicIgnoresHiddenTopic(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findAllTopicsPlusNullTopic/HiddenEventTopic.csv');

        $result = $this->subject->findAllTopicsPlusNullTopic();

        self::assertCount(1, $result);
    }

    /**
     * @test
     */
    public function findAllTopicsPlusNullTopicIgnoresDeletedTopic(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findAllTopicsPlusNullTopic/DeletedEventTopic.csv');

        $result = $this->subject->findAllTopicsPlusNullTopic();

        self::assertCount(1, $result);
    }

    /**
     * @test
     */
    public function findAllTopicsPlusNullTopicOrdersInAscendingOrderByInternalTitle(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findAllTopicsPlusNullTopic/TwoEventTopicsInReverseOrder.csv');

        $result = $this->subject->findAllTopicsPlusNullTopic();

        self::assertCount(3, $result);
        $firstTopic = $result[1];
        self::assertInstanceOf(EventTopic::class, $firstTopic);
        self::assertSame('acrobatics', $firstTopic->getInternalTitle());
        $secondTopic = $result[2];
        self::assertInstanceOf(EventTopic::class, $secondTopic);
        self::assertSame('juggling', $secondTopic->getInternalTitle());
    }

    /**
     * @test
     */
    public function findTopicsPlusNullTopicByUidsWithoutEventsReturnsNullEventTopicOnly(): void
    {
        $result = $this->subject->findTopicsPlusNullTopicByUids([1]);

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(NullEventTopic::class, $firstMatch);
    }

    /**
     * @test
     */
    public function findTopicsPlusNullTopicByUidsFindsEventTopicWithMatchingOnlyUid(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findTopicsPlusNullTopicByUids/EventTopic.csv');

        $result = $this->subject->findTopicsPlusNullTopicByUids([1]);

        self::assertCount(2, $result);
        $firstMatch = $result[1];
        self::assertInstanceOf(EventTopic::class, $firstMatch);
    }

    /**
     * @test
     */
    public function findTopicsPlusNullTopicByUidsFindsEventTopicWithMatchingFirstUidOfTwo(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findTopicsPlusNullTopicByUids/EventTopic.csv');

        $result = $this->subject->findTopicsPlusNullTopicByUids([1, 2]);

        self::assertCount(2, $result);
        $firstMatch = $result[1];
        self::assertInstanceOf(EventTopic::class, $firstMatch);
    }

    /**
     * @test
     */
    public function findTopicsPlusNullTopicByUidsFindsEventTopicWithMatchingLastUidOfTwo(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findTopicsPlusNullTopicByUids/EventTopic.csv');

        $result = $this->subject->findTopicsPlusNullTopicByUids([2, 1]);

        self::assertCount(2, $result);
        $firstMatch = $result[1];
        self::assertInstanceOf(EventTopic::class, $firstMatch);
    }

    /**
     * @test
     */
    public function findTopicsPlusNullTopicByUidsIgnoresEventTopicWithNonMatchingUid(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findTopicsPlusNullTopicByUids/EventTopic.csv');

        $result = $this->subject->findTopicsPlusNullTopicByUids([2]);

        self::assertCount(1, $result);
    }

    /**
     * @test
     */
    public function findTopicsPlusNullTopicByUidsIgnoresEventDateWithMatchingUid(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findTopicsPlusNullTopicByUids/EventDate.csv');

        $result = $this->subject->findTopicsPlusNullTopicByUids([1]);

        self::assertCount(1, $result);
    }

    /**
     * @test
     */
    public function findTopicsPlusNullTopicByUidsIgnoresSingleEventWithMatchingUid(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findTopicsPlusNullTopicByUids/SingleEvent.csv');

        $result = $this->subject->findTopicsPlusNullTopicByUids([1]);

        self::assertCount(1, $result);
    }

    /**
     * @test
     */
    public function findTopicsPlusNullTopicByUidsFindsTopicOnPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findTopicsPlusNullTopicByUids/EventTopicOnPage.csv');

        $result = $this->subject->findTopicsPlusNullTopicByUids([1]);

        self::assertCount(2, $result);
        $firstMatch = $result[1];
        self::assertInstanceOf(EventTopic::class, $firstMatch);
    }

    /**
     * @test
     */
    public function findTopicsPlusNullTopicByUidsIgnoresHiddenTopic(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findTopicsPlusNullTopicByUids/HiddenEventTopic.csv');

        $result = $this->subject->findTopicsPlusNullTopicByUids([1]);

        self::assertCount(1, $result);
    }

    /**
     * @test
     */
    public function findTopicsPlusNullTopicByUidsIgnoresDeletedTopic(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findTopicsPlusNullTopicByUids/DeletedEventTopic.csv');

        $result = $this->subject->findTopicsPlusNullTopicByUids([1]);

        self::assertCount(1, $result);
    }

    /**
     * @test
     */
    public function findTopicsPlusNullTopicByUidsOrdersInAscendingOrderByInternalTitle(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findTopicsPlusNullTopicByUids/TwoEventTopicsInReverseOrder.csv');

        $result = $this->subject->findTopicsPlusNullTopicByUids([1, 2]);

        self::assertCount(3, $result);
        $firstMatch = $result[1];
        self::assertInstanceOf(EventTopic::class, $firstMatch);
        self::assertSame('acrobatics', $firstMatch->getInternalTitle());
        $secondMatch = $result[2];
        self::assertInstanceOf(EventTopic::class, $secondMatch);
        self::assertSame('juggling', $secondMatch->getInternalTitle());
    }

    /**
     * @test
     */
    public function findTopicsAccessibleToFrontendUserForNoEventsAndUserWithoutLimitReturnsNullEventTopicOnly(): void
    {
        $user = new FrontendUser();

        $result = $this->subject->findTopicsAccessibleToFrontendUser($user);

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(NullEventTopic::class, $firstMatch);
    }

    /**
     * @test
     */
    public function findTopicsAccessibleToFrontendUserForUserWithoutLimitFindsEventTopic(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findTopicsAccessibleToFrontendUser/EventTopic.csv');
        $user = new FrontendUser();

        $result = $this->subject->findTopicsAccessibleToFrontendUser($user);

        self::assertCount(2, $result);
        $firstMatch = $result[1];
        self::assertInstanceOf(EventTopic::class, $firstMatch);
    }

    /**
     * @test
     */
    public function findTopicsAccessibleToFrontendUserForUserWithoutLimitIgnoresEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findTopicsAccessibleToFrontendUser/EventDate.csv');
        $user = new FrontendUser();

        $result = $this->subject->findTopicsAccessibleToFrontendUser($user);

        self::assertCount(1, $result);
    }

    /**
     * @test
     */
    public function findTopicsAccessibleToFrontendUserForUserWithoutLimitIgnoresSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findTopicsAccessibleToFrontendUser/SingleEvent.csv');
        $user = new FrontendUser();

        $result = $this->subject->findTopicsAccessibleToFrontendUser($user);

        self::assertCount(1, $result);
    }

    /**
     * @test
     */
    public function findTopicsAccessibleToFrontendUserForUserWithoutLimitFindsTopicOnPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findTopicsAccessibleToFrontendUser/EventTopicOnPage.csv');
        $user = new FrontendUser();

        $result = $this->subject->findTopicsAccessibleToFrontendUser($user);

        self::assertCount(2, $result);
        $firstMatch = $result[1];
        self::assertInstanceOf(EventTopic::class, $firstMatch);
    }

    /**
     * @test
     */
    public function findTopicsAccessibleToFrontendUserForUserWithoutLimitIgnoresHiddenTopic(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findTopicsAccessibleToFrontendUser/HiddenEventTopic.csv');
        $user = new FrontendUser();

        $result = $this->subject->findTopicsAccessibleToFrontendUser($user);

        self::assertCount(1, $result);
    }

    /**
     * @test
     */
    public function findTopicsAccessibleToFrontendUserForUserWithoutLimitIgnoresDeletedTopic(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findTopicsAccessibleToFrontendUser/DeletedEventTopic.csv');
        $user = new FrontendUser();

        $result = $this->subject->findTopicsAccessibleToFrontendUser($user);

        self::assertCount(1, $result);
    }

    /**
     * @test
     */
    public function findTopicsAccessibleToFrontendUserForUserWithoutLimitOrdersInAscendingOrderByInternalTitle(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findTopicsAccessibleToFrontendUser/TwoEventTopicsInReverseOrder.csv',
        );
        $user = new FrontendUser();

        $result = $this->subject->findTopicsAccessibleToFrontendUser($user);

        self::assertCount(3, $result);
        $firstTopic = $result[1];
        self::assertInstanceOf(EventTopic::class, $firstTopic);
        self::assertSame('acrobatics', $firstTopic->getInternalTitle());
        $secondTopic = $result[2];
        self::assertInstanceOf(EventTopic::class, $secondTopic);
        self::assertSame('juggling', $secondTopic->getInternalTitle());
    }

    /**
     * @test
     */
    public function findTopicsAccessibleToFrontendUserForNoEventsAndUserWithLimitReturnsNullEventTopicOnly(): void
    {
        $user = new FrontendUser();
        $user->setConcatenatedUidsOfAvailableTopicsForFrontEndEditor('1');

        $result = $this->subject->findTopicsAccessibleToFrontendUser($user);

        self::assertCount(1, $result);
        $firstMatch = $result[0];
        self::assertInstanceOf(NullEventTopic::class, $firstMatch);
    }

    /**
     * @test
     */
    public function findTopicsAccessibleToFrontendUserForUserWithLimitFindsEventTopicWithMatchingUid(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findTopicsAccessibleToFrontendUser/EventTopic.csv');
        $user = new FrontendUser();
        $user->setConcatenatedUidsOfAvailableTopicsForFrontEndEditor('1');

        $result = $this->subject->findTopicsAccessibleToFrontendUser($user);

        self::assertCount(2, $result);
        $firstMatch = $result[1];
        self::assertInstanceOf(EventTopic::class, $firstMatch);
    }

    /**
     * @test
     */
    public function findTopicsAccessibleToFrontendUserForUserWithLimitIgnoresEventTopicWithNonMatchingUid(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findTopicsAccessibleToFrontendUser/EventTopic.csv');
        $user = new FrontendUser();
        $user->setConcatenatedUidsOfAvailableTopicsForFrontEndEditor('2');

        $result = $this->subject->findTopicsAccessibleToFrontendUser($user);

        self::assertCount(1, $result);
        self::assertInstanceOf(NullEventTopic::class, $result[0]);
    }

    /**
     * @test
     */
    public function findTopicsAccessibleToFrontendUserForUserWithLimitIgnoresEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findTopicsAccessibleToFrontendUser/EventDate.csv');
        $user = new FrontendUser();
        $user->setConcatenatedUidsOfAvailableTopicsForFrontEndEditor('1');

        $result = $this->subject->findTopicsAccessibleToFrontendUser($user);

        self::assertCount(1, $result);
    }

    /**
     * @test
     */
    public function findTopicsAccessibleToFrontendUserForUserWithLimitIgnoresSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findTopicsAccessibleToFrontendUser/SingleEvent.csv');
        $user = new FrontendUser();
        $user->setConcatenatedUidsOfAvailableTopicsForFrontEndEditor('1');

        $result = $this->subject->findTopicsAccessibleToFrontendUser($user);

        self::assertCount(1, $result);
    }

    /**
     * @test
     */
    public function findTopicsAccessibleToFrontendUserForUserWithLimitFindsTopicOnPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findTopicsAccessibleToFrontendUser/EventTopicOnPage.csv');
        $user = new FrontendUser();
        $user->setConcatenatedUidsOfAvailableTopicsForFrontEndEditor('1');

        $result = $this->subject->findTopicsAccessibleToFrontendUser($user);

        self::assertCount(2, $result);
        $firstMatch = $result[1];
        self::assertInstanceOf(EventTopic::class, $firstMatch);
    }

    /**
     * @test
     */
    public function findTopicsAccessibleToFrontendUserForUserWithLimitIgnoresHiddenTopic(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findTopicsAccessibleToFrontendUser/HiddenEventTopic.csv');
        $user = new FrontendUser();
        $user->setConcatenatedUidsOfAvailableTopicsForFrontEndEditor('1');

        $result = $this->subject->findTopicsAccessibleToFrontendUser($user);

        self::assertCount(1, $result);
    }

    /**
     * @test
     */
    public function findTopicsAccessibleToFrontendUserForUserWithLimitIgnoresDeletedTopic(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findTopicsAccessibleToFrontendUser/DeletedEventTopic.csv');
        $user = new FrontendUser();
        $user->setConcatenatedUidsOfAvailableTopicsForFrontEndEditor('1');

        $result = $this->subject->findTopicsAccessibleToFrontendUser($user);

        self::assertCount(1, $result);
    }

    /**
     * @test
     */
    public function findTopicsAccessibleToFrontendUserForUserWithLimitOrdersInAscendingOrderByInternalTitle(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findTopicsAccessibleToFrontendUser/TwoEventTopicsInReverseOrder.csv',
        );
        $user = new FrontendUser();
        $user->setConcatenatedUidsOfAvailableTopicsForFrontEndEditor('1,2');

        $result = $this->subject->findTopicsAccessibleToFrontendUser($user);

        self::assertCount(3, $result);
        $firstTopic = $result[1];
        self::assertInstanceOf(EventTopic::class, $firstTopic);
        self::assertSame('acrobatics', $firstTopic->getInternalTitle());
        $secondTopic = $result[2];
        self::assertInstanceOf(EventTopic::class, $secondTopic);
        self::assertSame('juggling', $secondTopic->getInternalTitle());
    }

    /**
     * @test
     */
    public function mapsTimeSlotAssociationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/SingleEventWithTimeSlot.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(SingleEvent::class, $result);

        $associatedModels = $result->getTimeSlots();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(TimeSlot::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsTimeSlotAssociationForEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/EventDateWithTimeSlot.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(EventDate::class, $result);

        $associatedModels = $result->getTimeSlots();
        self::assertCount(1, $associatedModels);
        self::assertInstanceOf(TimeSlot::class, $associatedModels->toArray()[0]);
    }

    /**
     * @test
     */
    public function fillsImageRelationForSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/SingleEventWithImage.csv');

        $result = $this->subject->findByUid(1);
        self::assertInstanceOf(SingleEvent::class, $result);

        $image = $result->getImage();
        self::assertInstanceOf(FileReference::class, $image);
        self::assertSame(1, $image->getUid());
    }

    /**
     * @test
     */
    public function fillsImageRelationForEventTopic(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/EventTopicWithImage.csv');

        $model = $this->subject->findByUid(1);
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
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/SingleEventWithMissingImage.csv');

        $model = $this->subject->findByUid(1);
        self::assertInstanceOf(SingleEvent::class, $model);

        self::assertNull($model->getImage());
    }

    /**
     * @test
     */
    public function mapsMissingImageRelationToNullForEventTopic(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/propertyMapping/EventTopicWithMissingImage.csv');

        $model = $this->subject->findByUid(1);
        self::assertInstanceOf(EventTopic::class, $model);

        self::assertNull($model->getImage());
    }
}
