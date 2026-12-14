<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Tests\Functional\Persistence\Registration;

use OliverKlee\Seminars\Domain\Model\AccommodationOption;
use OliverKlee\Seminars\Domain\Model\Event\EventDate;
use OliverKlee\Seminars\Domain\Model\Event\SingleEvent;
use OliverKlee\Seminars\Domain\Model\FoodOption;
use OliverKlee\Seminars\Domain\Model\FrontendUser;
use OliverKlee\Seminars\Domain\Model\PaymentMethod;
use OliverKlee\Seminars\Domain\Model\Price;
use OliverKlee\Seminars\Domain\Model\Registration\Registration;
use OliverKlee\Seminars\Domain\Model\RegistrationCheckbox;
use TYPO3\CMS\Extbase\Persistence\ObjectStorage;
use TYPO3\CMS\Extbase\Persistence\PersistenceManagerInterface;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * @covers \OliverKlee\Seminars\Domain\Model\Registration\Registration
 */
final class RegistrationTest extends FunctionalTestCase
{
    private const FIXTURES_PATH = __DIR__ . '/Fixtures/Registration';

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
        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationWithAllFields.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Registration::class);

        self::assertInstanceOf(Registration::class, $model);
    }

    /**
     * @test
     */
    public function mapsAllModelFieldsFromTheBaseModel(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationWithAllFields.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Registration::class);
        self::assertInstanceOf(Registration::class, $model);

        self::assertSame('550e8400-e29b-41d4-a716-446655440000', $model->getUuid());
        self::assertSame('some new registration', $model->getTitle());
        self::assertNull($model->getEvent());
        self::assertSame(Registration::STATUS_WAITING_LIST, $model->getStatus());
        self::assertSame('escapism', $model->getInterests());
        self::assertSame('fast escapes', $model->getExpectations());
        self::assertSame('Looking forward to the event!', $model->getComments());
        self::assertSame('the internet', $model->getKnownFrom());
        self::assertSame('crash course', $model->getBackgroundKnowledge());
        self::assertSame(Registration::ATTENDANCE_MODE_ON_SITE, $model->getAttendanceMode());
        self::assertEquals(new \DateTime('2026-03-01 09:00:00'), $model->getRegistrationDate());
        self::assertSame('James Bond', $model->getUserAgent());
    }

    /**
     * @test
     */
    public function mapsAllAttendeeFields(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationWithAllFields.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Registration::class);

        self::assertInstanceOf(Registration::class, $model);
        self::assertNull($model->getUser());
        self::assertSame(3, $model->getSeats());
        self::assertTrue($model->hasRegisteredThemselves());
        self::assertSame('Max und Moritz', $model->getAttendeesNames());
    }

    /**
     * @test
     */
    public function mapsAllBillingAddressFields(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationWithAllFields.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Registration::class);
        self::assertInstanceOf(Registration::class, $model);

        self::assertSame('ACME Inc.', $model->getBillingCompany());
        self::assertSame('Dan Chase', $model->getBillingFullName());
        self::assertSame('Abenteuerland 5', $model->getBillingStreetAddress());
        self::assertSame('01234', $model->getBillingZipCode());
        self::assertSame('Solar City', $model->getBillingCity());
        self::assertSame('Solar Country', $model->getBillingCountry());
        self::assertSame('+49 0000 1928765', $model->getBillingPhoneNumber());
        self::assertSame('billing@example.com', $model->getBillingEmailAddress());
    }

    /**
     * @test
     */
    public function mapsAllPaymentFields(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationWithAllFields.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Registration::class);
        self::assertInstanceOf(Registration::class, $model);

        self::assertSame(Price::PRICE_EARLY_BIRD, $model->getPriceCode());
        self::assertSame('Standard price: 200€', $model->getHumanReadablePrice());
        self::assertSame(199.99, $model->getTotalPrice());
        self::assertNull($model->getPaymentMethod());
        self::assertSame('order-1234', $model->getOrderReference());
        self::assertEquals(new \DateTime('2025-04-01T10:00:00'), $model->getPaymentDate());
        self::assertEquals(new \DateTime('2023-04-01T10:00:00'), $model->getInvoiceDate());
        self::assertSame(45, $model->getCustomerNumber());
        self::assertSame(1000003, $model->getInvoiceNumber());
    }

    /**
     * @test
     */
    public function collmexInvoiceNumberDefaultsToNull(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationWithoutData.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Registration::class);
        self::assertInstanceOf(Registration::class, $model);

        self::assertNull($model->getInvoiceNumber());
    }

    /**
     * @test
     */
    public function collmexCustomerNumberDefaultsToNull(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationWithoutData.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Registration::class);
        self::assertInstanceOf(Registration::class, $model);

        self::assertNull($model->getCustomerNumber());
    }

    /**
     * @test
     */
    public function mapsEventAssociationWithSingleEvent(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationWithSingleEvent.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Registration::class);
        self::assertInstanceOf(Registration::class, $model);

        self::assertInstanceOf(SingleEvent::class, $model->getEvent());
    }

    /**
     * @test
     */
    public function mapsDeletedEventAssociationAsNull(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationWithDeletedEvent.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Registration::class);
        self::assertInstanceOf(Registration::class, $model);

        self::assertNull($model->getEvent());
    }

    /**
     * @test
     */
    public function mapsEventAssociationWithEventDate(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationWithEventDate.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Registration::class);
        self::assertInstanceOf(Registration::class, $model);

        self::assertInstanceOf(EventDate::class, $model->getEvent());
    }

    /**
     * @test
     */
    public function mapsUserAssociation(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationWithUser.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Registration::class);
        self::assertInstanceOf(Registration::class, $model);

        self::assertInstanceOf(FrontendUser::class, $model->getUser());
    }

    /**
     * @test
     */
    public function mapsDeletedUserAssociationAsNull(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationWithDeletedUser.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Registration::class);
        self::assertInstanceOf(Registration::class, $model);

        self::assertNull($model->getUser());
    }

    /**
     * @test
     */
    public function mapsAdditionalPersonsAssociation(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationWithAdditionalPerson.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Registration::class);
        self::assertInstanceOf(Registration::class, $model);

        $association = $model->getAdditionalPersons();
        self::assertInstanceOf(ObjectStorage::class, $association);
        self::assertCount(1, $association);
        self::assertInstanceOf(FrontendUser::class, $association->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsAccommodationOptionsAssociation(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationWithAccommodationOption.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Registration::class);
        self::assertInstanceOf(Registration::class, $model);

        $association = $model->getAccommodationOptions();
        self::assertInstanceOf(ObjectStorage::class, $association);
        self::assertCount(1, $association);
        self::assertInstanceOf(AccommodationOption::class, $association->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsFoodOptionsAssociation(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationWithFoodOption.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Registration::class);
        self::assertInstanceOf(Registration::class, $model);

        $association = $model->getFoodOptions();
        self::assertInstanceOf(ObjectStorage::class, $association);
        self::assertCount(1, $association);
        self::assertInstanceOf(FoodOption::class, $association->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsRegistrationCheckboxesAssociation(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationWithRegistrationCheckbox.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Registration::class);
        self::assertInstanceOf(Registration::class, $model);

        $association = $model->getRegistrationCheckboxes();
        self::assertInstanceOf(ObjectStorage::class, $association);
        self::assertCount(1, $association);
        self::assertInstanceOf(RegistrationCheckbox::class, $association->toArray()[0]);
    }

    /**
     * @test
     */
    public function mapsPaymentMethodAssociation(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationWithPaymentMethod.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Registration::class);
        self::assertInstanceOf(Registration::class, $model);

        self::assertInstanceOf(PaymentMethod::class, $model->getPaymentMethod());
    }

    /**
     * @test
     */
    public function mapsDeletedPaymentMethodAssociationAsNull(): void
    {
        $this->importCSVDataSet(self::FIXTURES_PATH . '/RegistrationWithDeletedPaymentMethod.csv');

        $model = $this->persistenceManager->getObjectByIdentifier(1, Registration::class);
        self::assertInstanceOf(Registration::class, $model);

        self::assertNull($model->getPaymentMethod());
    }
}
