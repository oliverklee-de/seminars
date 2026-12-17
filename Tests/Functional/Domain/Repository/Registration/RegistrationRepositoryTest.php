<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Tests\Functional\Domain\Repository\Registration;

use OliverKlee\Seminars\Domain\Model\Registration\Registration;
use OliverKlee\Seminars\Domain\Repository\AbstractRawDataCapableRepository;
use OliverKlee\Seminars\Domain\Repository\Event\EventRepository;
use OliverKlee\Seminars\Domain\Repository\Registration\RegistrationRepository;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Extbase\Persistence\Repository;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * @covers \OliverKlee\Seminars\Domain\Repository\AbstractRawDataCapableRepository
 * @covers \OliverKlee\Seminars\Domain\Repository\Registration\RegistrationRepository
 */
final class RegistrationRepositoryTest extends FunctionalTestCase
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

    private RegistrationRepository $subject;

    private EventRepository $eventRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = $this->get(RegistrationRepository::class);
        $this->eventRepository = $this->get(EventRepository::class);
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
    public function findsRecordOnPages(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findAll/RegistrationOnPage.csv');

        $result = $this->subject->findAll();

        self::assertCount(1, $result);
    }

    /**
     * @test
     */
    public function findOneByUidIncludingHiddenForNoMatchReturnsNull(): void
    {
        $result = $this->subject->findOneByUidIncludingHidden(1);

        self::assertNull($result);
    }

    /**
     * @test
     */
    public function findOneByUidIncludingHiddenCanFindVisibleRecord(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findOneByUidIncludingHidden/VisibleRegistration.csv');

        $result = $this->subject->findOneByUidIncludingHidden(1);

        self::assertInstanceOf(Registration::class, $result);
    }

    /**
     * @test
     */
    public function findOneByUidIncludingHiddenCanFindRecordOnPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findOneByUidIncludingHidden/RegistrationOnPage.csv');

        $result = $this->subject->findOneByUidIncludingHidden(1);

        self::assertInstanceOf(Registration::class, $result);
    }

    /**
     * @test
     */
    public function findOneByUidIncludingHiddenCanFindHiddenRecord(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findOneByUidIncludingHidden/HiddenRegistration.csv');

        $result = $this->subject->findOneByUidIncludingHidden(1);

        self::assertInstanceOf(Registration::class, $result);
    }

    /**
     * @test
     */
    public function findOneByUidIncludingHiddenIgnoresDeletedRecord(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findOneByUidIncludingHidden/DeletedRegistration.csv');

        $result = $this->subject->findOneByUidIncludingHidden(1);

        self::assertNull($result);
    }

    /**
     * @test
     */
    public function existsRegistrationForEventAndUserForZeroUserUidReturnsFalse(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/existsRegistrationForEventAndUser/RegistrationWithEventAndUser.csv',
        );
        $event = $this->eventRepository->findByUid(1);

        self::assertFalse($this->subject->existsRegistrationForEventAndUser($event, 0));
    }

    /**
     * @test
     */
    public function existsRegistrationForEventAndOtherUserUidReturnsFalse(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/existsRegistrationForEventAndUser/RegistrationWithEventAndUser.csv',
        );
        $event = $this->eventRepository->findByUid(1);

        self::assertFalse($this->subject->existsRegistrationForEventAndUser($event, 2));
    }

    /**
     * @test
     */
    public function existsRegistrationWithUuidForUuidWithEmptyStringReturnsFalse(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/existsRegistrationWithUuid/RegistrationWithUuidWithEmptyString.csv',
        );
        $result = $this->subject->existsRegistrationWithUuid('');

        self::assertFalse($result);
    }

    /*
     * You cant edit or create a UUID yet, there must be a PR before
     *
    public function existsRegistrationWithUuidForExistingRegistrationReturnsTrue(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/existsRegistrationWithUuid/RegistrationsWithExistingUuid.csv',
        );

        $result = $this->subject->existsRegistrationWithUuid('11111111-1111-1111-1111-111111111111');

        self::assertTrue($result);
    }
    */

    /**
     * @test
     */
    public function existsRegistrationWithUuidForTwoExistingRegistrationWithTheSameUuidReturnsTrue(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/existsRegistrationWithUuid/TwoRegistrationsWithTheSameUuid.csv',
        );

        $result = $this->subject->existsRegistrationWithUuid('11111111-1111-1111-1111-111111111111');

        self::assertTrue($result);
    }

    /**
     * @test
     */
    public function existsRegistrationWithUuidIgnoresStoragePid(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/existsRegistrationWithUuid/RegistrationWithPid.csv',
        );

        $result = $this->subject->existsRegistrationWithUuid('11111111-1111-1111-1111-111111111111');

        self::assertTrue($result);
    }

    /**
     * @test
     */
    public function existsRegistrationWithUuidIgnoresHiddenRegistrations(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/existsRegistrationWithUuid/HiddenRegistrationWithUuid.csv',
        );

        $result = $this->subject->existsRegistrationWithUuid('11111111-1111-1111-1111-111111111111');

        self::assertTrue($result);
    }

    /**
     * @test
     */
    public function existsRegistrationWithUuidIgnoresDeletedRegistrations(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/existsRegistrationWithUuid/DeletedRegistrationWithUuid.csv',
        );

        $result = $this->subject->existsRegistrationWithUuid('11111111-1111-1111-1111-111111111111');

        self::assertFalse($result);
    }

    /*
     * You cant edit or create a UUID yet, there must be a PR before
     *
    public function existsRegistrationWithUuidForUuidWithInexistentUuidReturnsFalse(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/existsRegistrationWithUuid/RegistrationWithInexistentUuid.csv',
        );
        $result = $this->subject->existsRegistrationWithUuid('inexistent-uuid');

        self::assertFalse($result);
    }
    */

    /**
     * @test
     */
    public function existsRegistrationForOtherEventAndThisUserUidReturnsFalse(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationWithEventAndUserAndAdditionalEvent.csv');
        $event = $this->eventRepository->findByUid(2);

        self::assertFalse($this->subject->existsRegistrationForEventAndUser($event, 1));
    }

    /**
     * @test
     */
    public function existsRegistrationForHiddenMatchingRegistrationReturnsFalse(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/existsRegistrationForEventAndUser/HiddenRegistrationWithEventAndUser.csv',
        );
        $event = $this->eventRepository->findByUid(1);

        self::assertFalse($this->subject->existsRegistrationForEventAndUser($event, 1));
    }

    /**
     * @test
     */
    public function existsRegistrationForDeletedMatchingRegistrationReturnsFalse(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/existsRegistrationForEventAndUser/DeletedRegistrationWithEventAndUser.csv',
        );
        $event = $this->eventRepository->findByUid(1);

        self::assertFalse($this->subject->existsRegistrationForEventAndUser($event, 1));
    }

    /**
     * @test
     */
    public function existsRegistrationForEventAndUserForMatchingRegistrationReturnsTrue(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/existsRegistrationForEventAndUser/RegistrationWithEventAndUser.csv',
        );
        $event = $this->eventRepository->findByUid(1);

        self::assertTrue($this->subject->existsRegistrationForEventAndUser($event, 1));
    }

    /**
     * @test
     */
    public function existsRegistrationTwoMatchingRegistrationsReturnsTrue(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/existsRegistrationForEventAndUser/TwoRegistrationsWithSameEventAndUser.csv',
        );
        $event = $this->eventRepository->findByUid(1);

        self::assertTrue($this->subject->existsRegistrationForEventAndUser($event, 1));
    }

    /**
     * @test
     */
    public function countRegularRegistrationsByPageUidForNoRegistrationsInDatabaseReturnsZero(): void
    {
        self::assertSame(0, $this->subject->countRegularRegistrationsByPageUid(1));
    }

    /**
     * @test
     */
    public function countRegularRegistrationsByPageUidCountsRegularRegistrationsOnTheGivenPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/countRegularRegistrationsByPageUid/RegistrationOnPage.csv');

        self::assertSame(1, $this->subject->countRegularRegistrationsByPageUid(1));
    }

    /**
     * @test
     */
    public function countRegularRegistrationsByPageUidIgnoresRegistrationsOnOtherPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/countRegularRegistrationsByPageUid/RegistrationOnPage.csv');

        self::assertSame(0, $this->subject->countRegularRegistrationsByPageUid(2));
    }

    /**
     * @test
     */
    public function countRegularRegistrationsByPageUidIgnoresWaitingListRegistrationsOnTheGivenPage(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/countRegularRegistrationsByPageUid/WaitingListRegistrationOnPage.csv',
        );

        self::assertSame(0, $this->subject->countRegularRegistrationsByPageUid(1));
    }

    /**
     * @test
     */
    public function countRegularRegistrationsByPageUidIgnoresNonbindingReservationsOnTheGivenPage(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/countRegularRegistrationsByPageUid/NonbindingReservationOnPage.csv',
        );

        self::assertSame(0, $this->subject->countRegularRegistrationsByPageUid(1));
    }

    /**
     * @test
     */
    public function countRegularRegistrationsByPageUidIgnoresHiddenRegistrationsOnTheGivenPage(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/countRegularRegistrationsByPageUid/HiddenRegistrationOnPage.csv',
        );

        self::assertSame(0, $this->subject->countRegularRegistrationsByPageUid(1));
    }

    /**
     * @test
     */
    public function countRegularRegistrationsByPageUidIgnoresDeletedRegistrationsOnTheGivenPage(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/countRegularRegistrationsByPageUid/DeletedRegistrationOnPage.csv',
        );

        self::assertSame(0, $this->subject->countRegularRegistrationsByPageUid(1));
    }

    /**
     * @test
     */
    public function countRegularSeatsByEventForNonExistentEventUidReturnsZero(): void
    {
        self::assertSame(0, $this->subject->countRegularSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function countRegularSeatsByEventIgnoresRegularRegistrationsWithZeroSeats(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/countRegularSeatsByEvent/RegularRegistrationWithZeroSeats.csv');

        self::assertSame(0, $this->subject->countRegularSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function countRegularSeatsByEventSumsUpSingleSeatRegistrations(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/countRegularSeatsByEvent/TwoRegistrationsWithSameEventAndUser.csv',
        );

        self::assertSame(2, $this->subject->countRegularSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function countRegularSeatsByEventIgnoresSeatFromOtherEvents(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/countRegularSeatsByEvent/RegistrationWithEventAndAdditionalEvent.csv',
        );

        self::assertSame(0, $this->subject->countRegularSeatsByEvent(2));
    }

    /**
     * @test
     */
    public function countRegularSeatsByEventSumsUpMultiSeatRegistrations(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/countRegularSeatsByEvent/TwoMultiSeatRegistrationsWithSameEvent.csv',
        );

        self::assertSame(5, $this->subject->countRegularSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function countRegularSeatsByEventIgnoresHiddenRegistration(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/countRegularSeatsByEvent/HiddenRegistrationWithEvent.csv');

        self::assertSame(0, $this->subject->countRegularSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function countRegularSeatsByEventIgnoresDeletedRegistration(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/countRegularSeatsByEvent/DeletedRegistrationWithEvent.csv');

        self::assertSame(0, $this->subject->countRegularSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function countRegularSeatsByEventIgnoresWaitingListRegistration(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/countRegularSeatsByEvent/WaitingListRegistrationWithEvent.csv');

        self::assertSame(0, $this->subject->countRegularSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function countRegularSeatsByEventIgnoresNonbindingReservation(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/countRegularSeatsByEvent/NonbindingReservationWithEvent.csv');

        self::assertSame(0, $this->subject->countRegularSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function countWaitingListSeatsByEventForNonExistentEventUidReturnsZero(): void
    {
        self::assertSame(0, $this->subject->countWaitingListSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function countWaitingListSeatsByEventIgnoresRegistrationsWithZeroSeats(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/countWaitingListSeatsByEvent/WaitingListRegistrationWithZeroSeats.csv',
        );

        self::assertSame(0, $this->subject->countWaitingListSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function countWaitingListSeatsByEventSumsUpSingleSeatRegistrations(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/countWaitingListSeatsByEvent/TwoWaitingListRegistrationsWithSameEventAndUser.csv',
        );

        self::assertSame(2, $this->subject->countWaitingListSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function countWaitingListSeatsByEventIgnoresSeatFromOtherEvents(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/countWaitingListSeatsByEvent/TwoWaitingListRegistrationsWithSameEventAndUser.csv',
        );

        self::assertSame(0, $this->subject->countWaitingListSeatsByEvent(2));
    }

    /**
     * @test
     */
    public function countWaitingListSeatsByEventSumsUpMultiSeatRegistrations(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/countWaitingListSeatsByEvent/TwoMultiSeatWaitingListRegistrationsWithSameEvent.csv',
        );

        self::assertSame(5, $this->subject->countWaitingListSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function countWaitingListSeatsByEventIgnoresHiddenRegistration(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/countWaitingListSeatsByEvent/HiddenWaitingListRegistrationWithEvent.csv',
        );

        self::assertSame(0, $this->subject->countWaitingListSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function countWaitingListSeatsByEventIgnoresDeletedRegistration(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/countWaitingListSeatsByEvent/DeletedWaitingListRegistrationWithEvent.csv',
        );

        self::assertSame(0, $this->subject->countWaitingListSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function countWaitingListSeatsByEventIgnoresRegularRegistration(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/countWaitingListSeatsByEvent/RegularRegistrationWithEvent.csv');

        self::assertSame(0, $this->subject->countWaitingListSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function countWaitingListSeatsByEventIgnoresNonbindingReservation(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/countWaitingListSeatsByEvent/NonbindingReservationWithEvent.csv',
        );

        self::assertSame(0, $this->subject->countWaitingListSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function countNonbindingReservationSeatsByEventForNonExistentEventUidReturnsZero(): void
    {
        self::assertSame(0, $this->subject->countNonbindingReservationSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function countNonbindingReservationSeatsByEventIgnoresReservationWithZeroSeats(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/countNonbindingReservationSeatsByEvent/NonbindingReservationWithZeroSeats.csv',
        );

        self::assertSame(0, $this->subject->countNonbindingReservationSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function countNonbindingReservationSeatsByEventSumsUpSingleSeatRegistrations(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH
            . '/countNonbindingReservationSeatsByEvent/TwoNonbindingReservationsWithSameEventAndUser.csv',
        );

        self::assertSame(2, $this->subject->countNonbindingReservationSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function countNonbindingReservationSeatsByEventIgnoresSeatFromOtherEvents(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH
            . '/countNonbindingReservationSeatsByEvent/TwoNonbindingReservationsWithSameEventAndUser.csv',
        );

        self::assertSame(0, $this->subject->countNonbindingReservationSeatsByEvent(2));
    }

    /**
     * @test
     */
    public function countNonbindingReservationSeatsByEventSumsUpMultiSeatReservations(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH
            . '/countNonbindingReservationSeatsByEvent/TwoMultiSeatNonbindingReservationsWithSameEvent.csv',
        );

        self::assertSame(5, $this->subject->countNonbindingReservationSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function countNonbindingReservationSeatsByEventIgnoresHiddenReservation(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/countNonbindingReservationSeatsByEvent/HiddenNonbindingReservationWithEvent.csv',
        );

        self::assertSame(0, $this->subject->countNonbindingReservationSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function countNonbindingReservationSeatsByEventIgnoresDeletedReservation(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/countNonbindingReservationSeatsByEvent/DeletedNonbindingReservationWithEvent.csv',
        );

        self::assertSame(0, $this->subject->countNonbindingReservationSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function countNonbindingReservationSeatsByEventIgnoresRegularRegistration(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/countNonbindingReservationSeatsByEvent/RegularRegistrationWithEvent.csv',
        );

        self::assertSame(0, $this->subject->countNonbindingReservationSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function countNonbindingReservationSeatsByEventIgnoresWaitingListRegistration(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/countNonbindingReservationSeatsByEvent/WaitingListRegistrationWithEvent.csv',
        );

        self::assertSame(0, $this->subject->countNonbindingReservationSeatsByEvent(1));
    }

    /**
     * @test
     */
    public function findRegularRegistrationsByEventForNoDataReturnsEmptyArray(): void
    {
        $result = $this->subject->findRegularRegistrationsByEvent(1);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findRegularRegistrationsByEventFindsRegularRegistrationsForTheGivenEvent(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findRegularRegistrationsByEvent/RegularRegistrationWithEventAndUser.csv',
        );

        $result = $this->subject->findRegularRegistrationsByEvent(1);

        self::assertCount(1, $result);
        $firstRegistration = $result[0];
        self::assertInstanceOf(Registration::class, $firstRegistration);
    }

    /**
     * @test
     */
    public function findRegularRegistrationsByEventIgnoresWaitingListRegistrationsForTheGivenEvent(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findRegularRegistrationsByEvent/WaitingListRegistrationWithEvent.csv',
        );

        $result = $this->subject->findRegularRegistrationsByEvent(1);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findRegularRegistrationsByEventIgnoresNonbindingReservationForTheGivenEvent(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findRegularRegistrationsByEvent/NonbindingReservationWithEvent.csv',
        );

        $result = $this->subject->findRegularRegistrationsByEvent(1);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findRegularRegistrationsByEventFindsRegistrationsOnAnyPage(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findRegularRegistrationsByEvent/RegistrationWithEventAndUserOnPage.csv',
        );

        $result = $this->subject->findRegularRegistrationsByEvent(1);

        self::assertCount(1, $result);
        $firstRegistration = $result[0];
        self::assertInstanceOf(Registration::class, $firstRegistration);
    }

    /**
     * @test
     */
    public function findRegularRegistrationsByEventIgnoresRegistrationsForDifferentEvent(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findRegularRegistrationsByEvent/RegularRegistrationWithEventAndUser.csv',
        );

        $result = $this->subject->findRegularRegistrationsByEvent(2);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findRegularRegistrationsByEventIgnoresHiddenRegistrations(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findRegularRegistrationsByEvent/HiddenRegistrationWithEventAndUser.csv',
        );

        $result = $this->subject->findRegularRegistrationsByEvent(1);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findRegularRegistrationsByEventIgnoresDeletedRegistrations(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findRegularRegistrationsByEvent/DeletedRegistrationWithEventAndUser.csv',
        );

        $result = $this->subject->findRegularRegistrationsByEvent(1);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findRegularRegistrationsOrdersByCreationDateNewestFirst(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findRegularRegistrationsByEvent/TwoRegistrationsWithSameEventAndUser.csv',
        );

        $result = $this->subject->findRegularRegistrationsByEvent(1);

        $firstRegistration = $result[0];
        self::assertInstanceOf(Registration::class, $firstRegistration);
        self::assertSame(2, $firstRegistration->getUid());
    }

    /**
     * @test
     */
    public function findWaitingListRegistrationsByEventForNoDataReturnsEmptyArray(): void
    {
        $result = $this->subject->findWaitingListRegistrationsByEvent(1);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findWaitingListRegistrationsByEventFindsWaitingListRegistrationsForTheGivenEvent(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findWaitingListRegistrationsByEvent/WaitingListRegistrationWithEvent.csv',
        );

        $result = $this->subject->findWaitingListRegistrationsByEvent(1);

        self::assertCount(1, $result);
        $firstRegistration = $result[0];
        self::assertInstanceOf(Registration::class, $firstRegistration);
    }

    /**
     * @test
     */
    public function findWaitingListRegistrationsByEventIgnoresRegularRegistrationsForTheGivenEvent(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findWaitingListRegistrationsByEvent/RegularRegistrationWithEventAndUser.csv',
        );

        $result = $this->subject->findWaitingListRegistrationsByEvent(1);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findWaitingListRegistrationsByEventIgnoresNonbindingReservationForTheGivenEvent(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findWaitingListRegistrationsByEvent/NonbindingReservationWithEvent.csv',
        );

        $result = $this->subject->findWaitingListRegistrationsByEvent(1);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findWaitingListRegistrationsByEventFindsRegistrationsOnAnyPage(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH
            . '/findWaitingListRegistrationsByEvent/WaitingListRegistrationWithEventAndUserOnPage.csv',
        );

        $result = $this->subject->findWaitingListRegistrationsByEvent(1);

        self::assertCount(1, $result);
        $firstRegistration = $result[0];
        self::assertInstanceOf(Registration::class, $firstRegistration);
    }

    /**
     * @test
     */
    public function findWaitingListRegistrationsByEventIgnoresRegistrationsForDifferentEvent(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findWaitingListRegistrationsByEvent/WaitingListRegistrationWithEvent.csv',
        );

        $result = $this->subject->findWaitingListRegistrationsByEvent(2);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findWaitingListRegistrationsByEventIgnoresHiddenRegistrations(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH
            . '/findWaitingListRegistrationsByEvent/HiddenWaitingListRegistrationWithEventAndUser.csv',
        );

        $result = $this->subject->findWaitingListRegistrationsByEvent(1);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findWaitingListRegistrationsByEventIgnoresDeletedRegistrations(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findWaitingListRegistrationsByEvent/DeletedWaitingListRegistrationWithEvent.csv',
        );

        $result = $this->subject->findWaitingListRegistrationsByEvent(1);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findWaitingListRegistrationsByEventOrdersByCreationDateNewestFirst(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH
            . '/findWaitingListRegistrationsByEvent/TwoWaitingListRegistrationsWithSameEventAndUser.csv',
        );

        $result = $this->subject->findWaitingListRegistrationsByEvent(1);

        $firstRegistration = $result[0];
        self::assertInstanceOf(Registration::class, $firstRegistration);
        self::assertSame(2, $firstRegistration->getUid());
    }

    /**
     * @test
     */
    public function findNonbindingReservationsByEventForNoDataReturnsEmptyArray(): void
    {
        $result = $this->subject->findNonbindingReservationsByEvent(1);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findNonbindingReservationsByEventFindsNonbindingReservationForTheGivenEvent(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findNonbindingReservationsByEvent/NonbindingReservationWithEvent.csv',
        );

        $result = $this->subject->findNonbindingReservationsByEvent(1);

        self::assertCount(1, $result);
        $firstRegistration = $result[0];
        self::assertInstanceOf(Registration::class, $firstRegistration);
    }

    /**
     * @test
     */
    public function findNonbindingReservationsByEventIgnoresRegularRegistrationsForTheGivenEvent(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findNonbindingReservationsByEvent/RegularRegistrationWithEventAndUser.csv',
        );

        $result = $this->subject->findNonbindingReservationsByEvent(1);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findNonbindingReservationsByEventIgnoresWaitingListRegistrationForTheGivenEvent(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findNonbindingReservationsByEvent/WaitingListRegistrationWithEvent.csv',
        );

        $result = $this->subject->findNonbindingReservationsByEvent(1);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findNonbindingReservationsByEventFindsReservationOnAnyPage(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findNonbindingReservationsByEvent/NonbindingReservationWithEventAndUserOnPage.csv',
        );

        $result = $this->subject->findNonbindingReservationsByEvent(1);

        self::assertCount(1, $result);
        $firstRegistration = $result[0];
        self::assertInstanceOf(Registration::class, $firstRegistration);
    }

    /**
     * @test
     */
    public function findNonbindingReservationsByEventIgnoresNonbindingReservationForDifferentEvent(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findNonbindingReservationsByEvent/NonbindingReservationWithEvent.csv',
        );

        $result = $this->subject->findNonbindingReservationsByEvent(2);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findNonbindingReservationsByEventIgnoresHiddenReservation(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findNonbindingReservationsByEvent/HiddenNonbindingReservationWithEventAndUser.csv',
        );

        $result = $this->subject->findNonbindingReservationsByEvent(1);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findNonbindingReservationsByEventIgnoresDeletedReservation(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findNonbindingReservationsByEvent/DeletedNonbindingReservationWithEvent.csv',
        );

        $result = $this->subject->findNonbindingReservationsByEvent(1);

        self::assertSame([], $result);
    }

    /**
     * @test
     */
    public function findNonbindingReservationsByEventOrdersByCreationDateNewestFirst(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH
            . '/findNonbindingReservationsByEvent/TwoNonbindingReservationsWithSameEventAndUser.csv',
        );

        $result = $this->subject->findNonbindingReservationsByEvent(1);

        $firstRegistration = $result[0];
        self::assertInstanceOf(Registration::class, $firstRegistration);
        self::assertSame(2, $firstRegistration->getUid());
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
    public function enrichWithRawDataAddsRawDataToRegistrations(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/enrichWithRawData/RegistrationWithAllFields.csv');
        $registration = $this->subject->findByUid(1);
        self::assertInstanceOf(Registration::class, $registration);
        $registrations = [$registration];

        $this->subject->enrichWithRawData($registrations);

        $rawData = $registration->getRawData();
        self::assertIsArray($rawData);
        self::assertSame(1, $rawData['uid']);
        self::assertSame('some new registration', $rawData['title']);
    }

    /**
     * @test
     */
    public function deleteViaDataHandlerWithUidOfExistingVisibleRegistrationMarksRegistrationAsDeleted(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/deleteViaDataHandler/RegistrationOnPage.csv');

        $this->subject->deleteViaDataHandler(1);

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/deleteViaDataHandler/DeletedRegistrationOnPage.csv');
    }

    /**
     * @test
     */
    public function deleteViaDataHandlerWithUidOfExistingHiddenRegistrationMarksRegistrationAsDeleted(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/deleteViaDataHandler/HiddenRegistrationOnPage.csv');

        $this->subject->deleteViaDataHandler(1);

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/deleteViaDataHandler/DeletedHiddenRegistrationOnPage.csv');
    }

    /**
     * @test
     */
    public function deleteViaDataHandlerWithUidOfInexistentRegistrationKeepsOtherVisibleRegistrationsUnchanged(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/deleteViaDataHandler/RegistrationOnPage.csv');

        $this->subject->deleteViaDataHandler(2);

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/deleteViaDataHandler/RegistrationOnPage.csv');
    }

    /**
     * @test
     */
    public function deleteViaDataHandlerWithUidOfExistingDeletedRegistrationKeepsRegistrationDeleted(): void
    {
        $this->initializeBackEndUser();
        $this->importCSVDataSet(self::FIXTURES_PATH . '/deleteViaDataHandler/DeletedRegistrationOnPage.csv');

        $this->subject->deleteViaDataHandler(1);

        $this->assertCSVDataSet(self::ASSERTIONS_PATH . '/deleteViaDataHandler/DeletedRegistrationOnPage.csv');
    }

    /**
     * @test
     */
    public function findActiveRegistrationsByUserCreatesResultWithRegistrations(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findActiveRegistrationsByUser/RegularRegistration.csv');

        $result = $this->subject->findActiveRegistrationsByUser(1);

        $firstResult = $result[0] ?? null;
        self::assertInstanceOf(Registration::class, $firstResult);
    }

    /**
     * @test
     */
    public function findActiveRegistrationsByUserFindsActiveRegularRegistrationWithMatchingUser(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findActiveRegistrationsByUser/RegularRegistration.csv');

        $result = $this->subject->findActiveRegistrationsByUser(1);

        self::assertCount(1, $result);
    }

    /**
     * @test
     */
    public function findActiveRegistrationsByUserFindsRegistrationsOnAnyPage(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findActiveRegistrationsByUser/RegistrationOnPage.csv');

        $result = $this->subject->findActiveRegistrationsByUser(1);

        self::assertCount(1, $result);
    }

    /**
     * @test
     */
    public function findActiveRegistrationsByUserIgnoresRegistrationsWithDifferentUser(): void
    {
        $this->importCSVDataSet(
            self::FIXTURES_PATH . '/findActiveRegistrationsByUser/RegistrationFromDifferentUser.csv',
        );

        $result = $this->subject->findActiveRegistrationsByUser(1);

        self::assertCount(0, $result);
    }

    /**
     * @test
     */
    public function findActiveRegistrationsByUserIgnoresHiddenRegistration(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findActiveRegistrationsByUser/HiddenRegistration.csv');

        $result = $this->subject->findActiveRegistrationsByUser(1);

        self::assertCount(0, $result);
    }

    /**
     * @test
     */
    public function findActiveRegistrationsByUserIgnoresDeletedRegistrations(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findActiveRegistrationsByUser/DeletedRegistration.csv');

        $result = $this->subject->findActiveRegistrationsByUser(1);

        self::assertCount(0, $result);
    }

    /**
     * @test
     */
    public function findActiveRegistrationsByUserFindsWaitingListRegistrations(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findActiveRegistrationsByUser/WaitingListRegistration.csv');

        $result = $this->subject->findActiveRegistrationsByUser(1);

        self::assertCount(1, $result);
    }

    /**
     * @test
     */
    public function findActiveRegistrationsByUserFindsNonbindingReservations(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findActiveRegistrationsByUser/NonbindingReservation.csv');

        $result = $this->subject->findActiveRegistrationsByUser(1);

        self::assertCount(1, $result);
    }

    /**
     * @test
     */
    public function findActiveRegistrationsByUserSortsByRegistrationUidInDescendingOrder(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/findActiveRegistrationsByUser/RegistrationsForTwoEvents.csv');

        $result = $this->subject->findActiveRegistrationsByUser(1);

        self::assertCount(2, $result);
        $firstResult = $result[0];
        self::assertInstanceOf(Registration::class, $firstResult);
        self::assertSame(2, $firstResult->getUid());
    }
}
