<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Domain\Model\Registration;

use OliverKlee\Seminars\Domain\Model\AccommodationOption;
use OliverKlee\Seminars\Domain\Model\Event\Event;
use OliverKlee\Seminars\Domain\Model\Event\EventDateInterface;
use OliverKlee\Seminars\Domain\Model\FoodOption;
use OliverKlee\Seminars\Domain\Model\FrontendUser;
use OliverKlee\Seminars\Domain\Model\PaymentMethod;
use OliverKlee\Seminars\Domain\Model\Price;
use OliverKlee\Seminars\Domain\Model\RawDataInterface;
use OliverKlee\Seminars\Domain\Model\RegistrationCheckbox;
use Symfony\Component\Uid\Uuid;
use TYPO3\CMS\Extbase\Annotation\ORM\Lazy;
use TYPO3\CMS\Extbase\Annotation\ORM\Transient;
use TYPO3\CMS\Extbase\Annotation\Validate;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;
use TYPO3\CMS\Extbase\Persistence\Generic\LazyLoadingProxy;
use TYPO3\CMS\Extbase\Persistence\ObjectStorage;

/**
 * This class represents a registration (or a waiting list entry or nonbinding reservation) for an event.
 */
class Registration extends AbstractEntity implements RawDataInterface
{
    public const STATUS_REGULAR = 0;
    public const STATUS_WAITING_LIST = 1;
    public const STATUS_NONBINDING_RESERVATION = 2;

    public const ATTENDANCE_MODE_NOT_SET = 0;
    public const ATTENDANCE_MODE_ON_SITE = 1;
    public const ATTENDANCE_MODE_ONLINE = 2;
    public const ATTENDANCE_MODE_HYBRID = 3;

    /**
     * @var list<self::ATTENDANCE_MODE_*>
     */
    private const PARTIALLY_ON_SITE_ATTENDANCE_MODES = [
        self::ATTENDANCE_MODE_ON_SITE,
        self::ATTENDANCE_MODE_HYBRID,
    ];

    /**
     * @var list<self::ATTENDANCE_MODE_*>
     */
    private const PARTIALLY_ONLINE_ATTENDANCE_MODES = [
        self::ATTENDANCE_MODE_ONLINE,
        self::ATTENDANCE_MODE_HYBRID,
    ];

    /**
     * @Validate("StringLength", options={"maximum": 36})
     */
    protected string $uuid = '';

    /**
     * @var array<string, string|int|float|null>|null
     * @Transient
     * @internal
     */
    protected ?array $rawData = null;

    /**
     * @Validate("StringLength", options={"maximum": 255})
     */
    protected string $title = '';

    /**
     * @var Event|null
     * @phpstan-var EventDateInterface|LazyLoadingProxy|null
     * @Lazy
     */
    protected $event;

    /**
     * @var self::ATTENDANCE_MODE_*
     */
    protected int $attendanceMode = self::ATTENDANCE_MODE_NOT_SET;

    /**
     * @var self::STATUS_*
     */
    protected int $status = self::STATUS_REGULAR;

    /**
     * @Validate("StringLength", options={"maximum": 16383})
     */
    protected string $interests = '';

    /**
     * @Validate("StringLength", options={"maximum": 16383})
     */
    protected string $expectations = '';

    /**
     * @Validate("StringLength", options={"maximum": 16383})
     */
    protected string $backgroundKnowledge = '';

    /**
     * @Validate("StringLength", options={"maximum": 16383})
     */
    protected string $comments = '';

    /**
     * @Validate("StringLength", options={"maximum": 16383})
     */
    protected string $knownFrom = '';

    /**
     * @Validate("StringLength", options={"maximum": 65535})
     */
    protected string $userAgent = '';

    /**
     * @var ObjectStorage<AccommodationOption>
     * @Lazy
     */
    protected $accommodationOptions;

    /**
     * @var ObjectStorage<FoodOption>
     * @Lazy
     */
    protected ObjectStorage $foodOptions;

    /**
     * @var ObjectStorage<RegistrationCheckbox>
     * @Lazy
     */
    protected ObjectStorage $registrationCheckboxes;

    /**
     * @Transient
     * @Validate(validator="Boolean", options={"is": "1"})
     */
    protected bool $consentedToTermsAndConditions = false;

    /**
     * @Transient
     * @Validate(validator="Boolean", options={"is": "1"})
     */
    protected bool $consentedToAdditionalTerms = false;

    protected ?\DateTime $registrationDate = null;

    /**
     * @var FrontendUser|null
     * @phpstan-var FrontendUser|LazyLoadingProxy|null
     * @Lazy
     */
    protected $user;

    /**
     * @Validate("NumberRange", options={"minimum": 1, "maximum": 999})
     */
    protected int $seats = 1;

    protected bool $registeredThemselves = false;

    /**
     * @Validate("StringLength", options={"maximum": 16383})
     */
    protected string $attendeesNames = '';

    /**
     * @Validate("StringLength", options={"maximum": 1024})
     * @Transient
     */
    protected string $jsonEncodedAdditionAttendees = '{}';

    /**
     * @var ObjectStorage<FrontendUser>
     * @Lazy
     */
    protected ObjectStorage $additionalPersons;

    /**
     * @Validate("StringLength", options={"maximum": 80})
     */
    protected string $billingCompany = '';

    /**
     * @Validate("StringLength", options={"maximum": 80})
     */
    protected string $billingFullName = '';

    /**
     * @Validate("StringLength", options={"maximum": 40})
     */
    protected string $billingStreetAddress = '';

    /**
     * @Validate("StringLength", options={"maximum": 10})
     */
    protected string $billingZipCode = '';

    /**
     * @Validate("StringLength", options={"maximum": 40})
     */
    protected string $billingCity = '';

    /**
     * @Validate("StringLength", options={"maximum": 40})
     */
    protected string $billingCountry = '';

    /**
     * @Validate("StringLength", options={"maximum": 40})
     */
    protected string $billingPhoneNumber = '';

    /**
     * @Validate("StringLength", options={"maximum": 50})
     */
    protected string $billingEmailAddress = '';

    /**
     * @var Price::PRICE_*
     * @Validate("StringLength", options={"maximum": 32})
     */
    protected string $priceCode = Price::PRICE_STANDARD;

    /**
     * @Validate("StringLength", options={"maximum": 255})
     */
    protected string $humanReadablePrice = '';

    protected float $totalPrice = 0.0;

    /**
     * @var PaymentMethod|null
     * @phpstan-var PaymentMethod|LazyLoadingProxy|null
     * @Lazy
     */
    protected $paymentMethod;

    /**
     * @Validate("StringLength", options={"maximum": 50})
     */
    protected string $orderReference = '';

    protected ?\DateTime $invoiceDate = null;

    /**
     * @phpstan-var int<0, 99999999>|null
     */
    protected ?int $invoiceNumber = null;

    /**
     * @phpstan-var int<0, 99999999>|null
     */
    protected ?int $customerNumber = null;

    protected ?\DateTime $paymentDate = null;

    public function __construct()
    {
        $this->initializeObject();
    }

    public function initializeObject(): void
    {
        $this->additionalPersons = new ObjectStorage();
        $this->accommodationOptions = new ObjectStorage();
        $this->foodOptions = new ObjectStorage();
        $this->registrationCheckboxes = new ObjectStorage();
    }

    /**
     * @return string
     */
    public function getUuid(): string
    {
        return $this->uuid;
    }

    /**
     * @param string $uuid
     */
    public function setUuid(string $uuid): void
    {
        $this->uuid = $uuid;
    }

    public function createUuid(): void
    {
        if ($this->uuid !== '') {
            throw new \LogicException('Registration already has a UUID.', 1608000777);
        }

        $this->uuid = Uuid::v4()->toRfc4122();
    }

    /**
     * Returns the raw data as it is stored in the database.
     *
     * @return array<string, string|int|float|null>|null
     *
     * @internal
     */
    public function getRawData(): ?array
    {
        return $this->rawData;
    }

    /**
     * Sets the raw data as it is stored in the database.
     *
     * @param array<string, string|int|float|null> $rawData
     *
     * @internal
     */
    public function setRawData(array $rawData): void
    {
        $this->rawData = $rawData;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $name): void
    {
        $this->title = $name;
    }

    public function getEvent(): ?EventDateInterface
    {
        $event = $this->event;
        if ($event instanceof LazyLoadingProxy) {
            $event = $event->_loadRealInstance();
            $event = ($event instanceof EventDateInterface) ? $event : null;
            $this->event = $event;
        }

        return $event;
    }

    public function setEvent(EventDateInterface $event): void
    {
        $this->event = $event;
    }

    /**
     * @return self::ATTENDANCE_MODE_*
     */
    public function getAttendanceMode(): int
    {
        return $this->attendanceMode;
    }

    public function isAtLeastPartiallyOnSite(): bool
    {
        return \in_array($this->getAttendanceMode(), self::PARTIALLY_ON_SITE_ATTENDANCE_MODES, true);
    }

    public function isAtLeastPartiallyOnline(): bool
    {
        return \in_array($this->getAttendanceMode(), self::PARTIALLY_ONLINE_ATTENDANCE_MODES, true);
    }

    /**
     * @param self::ATTENDANCE_MODE_* $attendanceMode
     */
    public function setAttendanceMode(int $attendanceMode): void
    {
        $this->attendanceMode = $attendanceMode;
    }

    public function isRegularRegistration(): bool
    {
        return $this->getStatus() === self::STATUS_REGULAR;
    }

    public function isOnWaitingList(): bool
    {
        return $this->getStatus() === self::STATUS_WAITING_LIST;
    }

    public function isNonbindingReservation(): bool
    {
        return $this->getStatus() === self::STATUS_NONBINDING_RESERVATION;
    }

    public function convertToRegularRegistration(): void
    {
        $this->setStatus(self::STATUS_REGULAR);
    }

    public function moveToWaitingList(): void
    {
        $this->setStatus(self::STATUS_WAITING_LIST);
    }

    /**
     * @return self::STATUS_*
     */
    public function getStatus(): int
    {
        return $this->status;
    }

    /**
     * @param self::STATUS_* $status
     */
    public function setStatus(int $status): void
    {
        $this->status = $status;
    }

    public function getInterests(): string
    {
        return $this->interests;
    }

    public function setInterests(string $interests): void
    {
        $this->interests = $interests;
    }

    public function getExpectations(): string
    {
        return $this->expectations;
    }

    public function setExpectations(string $expectations): void
    {
        $this->expectations = $expectations;
    }

    public function getBackgroundKnowledge(): string
    {
        return $this->backgroundKnowledge;
    }

    public function setBackgroundKnowledge(string $backgroundKnowledge): void
    {
        $this->backgroundKnowledge = $backgroundKnowledge;
    }

    public function getComments(): string
    {
        return $this->comments;
    }

    public function setComments(string $comments): void
    {
        $this->comments = $comments;
    }

    public function getKnownFrom(): string
    {
        return $this->knownFrom;
    }

    public function setKnownFrom(string $knownFrom): void
    {
        $this->knownFrom = $knownFrom;
    }

    public function getUserAgent(): string
    {
        return $this->userAgent;
    }

    public function setUserAgent(string $userAgent): void
    {
        $this->userAgent = $userAgent;
    }

    /**
     * @return ObjectStorage<AccommodationOption>
     */
    public function getAccommodationOptions(): ObjectStorage
    {
        return $this->accommodationOptions;
    }

    /**
     * @param ObjectStorage<AccommodationOption> $accommodationOptions
     */
    public function setAccommodationOptions(ObjectStorage $accommodationOptions): void
    {
        $this->accommodationOptions = $accommodationOptions;
    }

    /**
     * This method can be used to work around that iterating over the accommodation options on the registration
     * confirmation page only provides the first selected one.
     *
     * @return list<string>
     */
    public function getAccommodationOptionTitles(): array
    {
        $titles = [];

        foreach ($this->getAccommodationOptions() as $option) {
            $titles[] = $option->getTitle();
        }

        return $titles;
    }

    /**
     * @return ObjectStorage<FoodOption>
     */
    public function getFoodOptions(): ObjectStorage
    {
        return $this->foodOptions;
    }

    /**
     * @param ObjectStorage<FoodOption> $foodOptions
     */
    public function setFoodOptions(ObjectStorage $foodOptions): void
    {
        $this->foodOptions = $foodOptions;
    }

    /**
     * This method can be used to work around that iterating over the food options on the registration
     * confirmation page only provides the first selected one.
     *
     * @return list<string>
     */
    public function getFoodOptionTitles(): array
    {
        $titles = [];

        foreach ($this->getFoodOptions() as $option) {
            $titles[] = $option->getTitle();
        }

        return $titles;
    }

    /**
     * @return ObjectStorage<RegistrationCheckbox>
     */
    public function getRegistrationCheckboxes(): ObjectStorage
    {
        return $this->registrationCheckboxes;
    }

    /**
     * @param ObjectStorage<RegistrationCheckbox> $registrationCheckboxes
     */
    public function setRegistrationCheckboxes(ObjectStorage $registrationCheckboxes): void
    {
        $this->registrationCheckboxes = $registrationCheckboxes;
    }

    /**
     * This method can be used to work around that iterating over the registration checkboxes on the registration
     * confirmation page only provides the first selected one.
     *
     * @return list<string>
     */
    public function getRegistrationCheckboxTitles(): array
    {
        $titles = [];

        foreach ($this->getRegistrationCheckboxes() as $checkbox) {
            $titles[] = $checkbox->getTitle();
        }

        return $titles;
    }

    public function hasConsentedToTermsAndConditions(): bool
    {
        return $this->consentedToTermsAndConditions;
    }

    public function setConsentedToTermsAndConditions(bool $consent): void
    {
        $this->consentedToTermsAndConditions = $consent;
    }

    public function hasConsentedToAdditionalTerms(): bool
    {
        return $this->consentedToAdditionalTerms;
    }

    public function setConsentedToAdditionalTerms(bool $consent): void
    {
        $this->consentedToAdditionalTerms = $consent;
    }

    /**
     * This is a stub method that gets overwritten by the `seminars_premium` extension.
     */
    public function hasDownloadableCertificate(): bool
    {
        return false;
    }

    public function getRegistrationDate(): ?\DateTime
    {
        return $this->registrationDate;
    }

    public function setRegistrationDate(\DateTime $registrationDate): void
    {
        $this->registrationDate = $registrationDate;
    }

    public function getUser(): ?FrontendUser
    {
        $user = $this->user;
        if ($user instanceof LazyLoadingProxy) {
            $user = $user->_loadRealInstance();
            $user = ($user instanceof FrontendUser) ? $user : null;
            $this->user = $user;
        }

        return $user;
    }

    public function setUser(FrontendUser $user): void
    {
        $this->user = $user;
    }

    public function belongsToUser(int $userUid): bool
    {
        if ($userUid <= 0) {
            return false;
        }
        $user = $this->getUser();
        if (!($user instanceof FrontendUser)) {
            return false;
        }

        return $user->getUid() === $userUid;
    }

    public function getSeats(): int
    {
        return $this->seats;
    }

    public function setSeats(int $seats): void
    {
        $this->seats = $seats;
    }

    public function hasRegisteredThemselves(): bool
    {
        return $this->registeredThemselves;
    }

    public function setRegisteredThemselves(bool $registeredThemselves): void
    {
        $this->registeredThemselves = $registeredThemselves;
    }

    public function getAttendeesNames(): string
    {
        return $this->attendeesNames;
    }

    public function setAttendeesNames(string $attendeesNames): void
    {
        $this->attendeesNames = $attendeesNames;
    }

    public function getJsonEncodedAdditionAttendees(): string
    {
        return $this->jsonEncodedAdditionAttendees;
    }

    public function setJsonEncodedAdditionAttendees(string $json): void
    {
        $this->jsonEncodedAdditionAttendees = $json;
    }

    /**
     * @return ObjectStorage<FrontendUser>
     */
    public function getAdditionalPersons(): ObjectStorage
    {
        return $this->additionalPersons;
    }

    /**
     * @param ObjectStorage<FrontendUser> $persons
     */
    public function setAdditionalPersons(ObjectStorage $persons): void
    {
        $this->additionalPersons = $persons;
    }

    public function addAdditionalPerson(FrontendUser $person): void
    {
        $this->additionalPersons->attach($person);
    }

    public function getBillingCompany(): string
    {
        return $this->billingCompany;
    }

    public function setBillingCompany(string $billingCompany): void
    {
        $this->billingCompany = $billingCompany;
    }

    public function getBillingFullName(): string
    {
        return $this->billingFullName;
    }

    public function setBillingFullName(string $billingFullName): void
    {
        $this->billingFullName = $billingFullName;
    }

    public function getBillingStreetAddress(): string
    {
        return $this->billingStreetAddress;
    }

    public function setBillingStreetAddress(string $billingStreetAddress): void
    {
        $this->billingStreetAddress = $billingStreetAddress;
    }

    public function getBillingZipCode(): string
    {
        return $this->billingZipCode;
    }

    public function setBillingZipCode(string $billingZipCode): void
    {
        $this->billingZipCode = $billingZipCode;
    }

    public function getBillingCity(): string
    {
        return $this->billingCity;
    }

    public function setBillingCity(string $billingCity): void
    {
        $this->billingCity = $billingCity;
    }

    public function getBillingCountry(): string
    {
        return $this->billingCountry;
    }

    public function setBillingCountry(string $billingCountry): void
    {
        $this->billingCountry = $billingCountry;
    }

    public function getBillingPhoneNumber(): string
    {
        return $this->billingPhoneNumber;
    }

    public function setBillingPhoneNumber(string $billingPhoneNumber): void
    {
        $this->billingPhoneNumber = $billingPhoneNumber;
    }

    public function getBillingEmailAddress(): string
    {
        return $this->billingEmailAddress;
    }

    public function setBillingEmailAddress(string $billingEmailAddress): void
    {
        $this->billingEmailAddress = $billingEmailAddress;
    }

    /**
     * @return Price::PRICE_*
     */
    public function getPriceCode(): string
    {
        $priceCode = $this->priceCode;
        if (!Price::isPriceCodeValid($priceCode)) {
            $priceCode = Price::PRICE_STANDARD;
        }

        return $priceCode;
    }

    /**
     * @param Price::PRICE_* $priceCode
     */
    public function setPriceCode(string $priceCode): void
    {
        $this->priceCode = $priceCode;
    }

    public function getHumanReadablePrice(): string
    {
        return $this->humanReadablePrice;
    }

    public function setHumanReadablePrice(string $humanReadablePrice): void
    {
        $this->humanReadablePrice = $humanReadablePrice;
    }

    public function getTotalPrice(): float
    {
        return $this->totalPrice;
    }

    public function setTotalPrice(float $totalPrice): void
    {
        $this->totalPrice = $totalPrice;
    }

    public function getPaymentMethod(): ?PaymentMethod
    {
        $paymentMethod = $this->paymentMethod;
        if ($paymentMethod instanceof LazyLoadingProxy) {
            $paymentMethod = $paymentMethod->_loadRealInstance();
            $paymentMethod = ($paymentMethod instanceof PaymentMethod) ? $paymentMethod : null;
            $this->paymentMethod = $paymentMethod;
        }

        return $paymentMethod;
    }

    public function setPaymentMethod(?PaymentMethod $paymentMethod): void
    {
        $this->paymentMethod = $paymentMethod;
    }

    public function getOrderReference(): string
    {
        return $this->orderReference;
    }

    public function setOrderReference(string $orderReference): void
    {
        $this->orderReference = $orderReference;
    }

    public function getInvoiceDate(): ?\DateTime
    {
        return $this->invoiceDate;
    }

    public function setInvoiceDate(\DateTime $invoiceDate): void
    {
        $this->invoiceDate = $invoiceDate;
    }

    /**
     * @return int<0, 99999999>|null
     */
    public function getInvoiceNumber(): ?int
    {
        return $this->invoiceNumber;
    }

    /**
     * @param int<0, 99999999> $invoiceNumber
     */
    public function setInvoiceNumber(int $invoiceNumber): void
    {
        $this->invoiceNumber = $invoiceNumber;
    }

    public function hasInvoice(): bool
    {
        $invoiceNumber = $this->getInvoiceNumber();
        return \is_int($invoiceNumber) && $invoiceNumber > 0
            && ($this->getInvoiceDate() instanceof \DateTime);
    }

    /**
     * @return int<0, 99999999>|null
     */
    public function getCustomerNumber(): ?int
    {
        return $this->customerNumber;
    }

    /**
     * @param int<0, 99999999> $customerNumber
     */
    public function setCustomerNumber(int $customerNumber): void
    {
        $this->customerNumber = $customerNumber;
    }

    public function getPaymentDate(): ?\DateTime
    {
        return $this->paymentDate;
    }

    public function setPaymentDate(\DateTime $paymentDate): void
    {
        $this->paymentDate = $paymentDate;
    }

    public function isPaid(): bool
    {
        return $this->getPaymentDate() instanceof \DateTime;
    }
}
