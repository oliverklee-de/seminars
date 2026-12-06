<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Csv;

use OliverKlee\Seminars\OldModel\LegacyEvent;
use OliverKlee\Seminars\OldModel\LegacyRegistration;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;

/**
 * Renders legacy registration event and FE user data for CSV exports.
 */
class LegacyCsvRenderer
{
    /**
     * Gets a plain text list of event property values (if they exist), formatted as strings.
     *
     * @param string $keysList comma-separated list of key names
     */
    public function renderEventValues(LegacyEvent $legacyEvent, string $keysList): string
    {
        $keys = GeneralUtility::trimExplode(',', $keysList, true);
        $keysWithLabels = [];

        $maxLength = 0;
        foreach ($keys as $currentKey) {
            $loweredKey = \strtolower($currentKey);
            $currentLabel = \rtrim($this->translate('label_' . $currentKey), ':');
            $keysWithLabels[$loweredKey] = $currentLabel;
            $maxLength = \max($maxLength, \mb_strlen($currentLabel, 'utf-8'));
        }

        $result = '';
        foreach ($keysWithLabels as $currentKey => $currentLabel) {
            switch ($currentKey) {
                case 'date':
                    $value = $legacyEvent->getDate();
                    break;
                case 'place':
                    $value = $legacyEvent->getPlaceShort();
                    break;
                case 'price_regular':
                    $value = $legacyEvent->getPriceRegular();
                    break;
                case 'price_regular_early':
                    $value = $legacyEvent->getEarlyBirdPriceRegular();
                    break;
                case 'price_special':
                    $value = $legacyEvent->getPriceSpecial();
                    break;
                case 'price_special_early':
                    $value = $legacyEvent->getEarlyBirdPriceSpecial();
                    break;
                case 'speakers':
                    $value = $legacyEvent->getSpeakersShort();
                    break;
                case 'time':
                    $value = $legacyEvent->getTime();
                    break;
                case 'titleanddate':
                    $value = $legacyEvent->getTitleAndDate('-');
                    break;
                case 'event_type':
                    $value = $legacyEvent->getEventType();
                    break;
                case 'vacancies':
                    if ($legacyEvent->hasUnlimitedVacancies()) {
                        $value = $this->translate('label_unlimited');
                    } else {
                        $value = (string)$legacyEvent->getVacancies();
                    }
                    break;
                case 'title':
                    $value = $legacyEvent->getTitle();
                    break;
                case 'attendees':
                    $value = $legacyEvent->getAttendances();
                    break;
                case 'enough_attendees':
                    $value = $legacyEvent->hasEnoughAttendances()
                        ? $this->translate('label_yes')
                        : $this->translate('label_no');
                    break;
                case 'is_full':
                    $value = $legacyEvent->isFull()
                        ? $this->translate('label_yes')
                        : $this->translate('label_no');
                    break;
                default:
                    $value = $legacyEvent->getRecordPropertyString($currentKey);
            }

            // Check whether there is a value to display.
            // If not, we will not use the padding and break the line directly after the label.
            if ($value !== '') {
                $padding = \str_pad('', $maxLength - \mb_strlen($currentLabel, 'utf-8'));
                $result .= $currentLabel . ': ' . $padding . $value . "\n";
            } else {
                $result .= $currentLabel . ":\n";
            }
        }

        return $result;
    }

    /**
     * Gets a plain text list of front-end user property values (if they exist), formatted as strings.
     *
     * @param string $keysList comma-separated list of key names
     */
    public function renderUserValues(LegacyRegistration $legacyRegistration, string $keysList): string
    {
        $keys = GeneralUtility::trimExplode(',', $keysList, true);
        $labels = [];

        $maximumLabelLength = 0;
        foreach ($keys as $key) {
            $frontEndUserLabelKey = 'label_feuser_' . $key;
            $frontEndUserLabel = $this->translate($frontEndUserLabelKey);

            $defaultLabelKey = 'label_' . $key;
            $defaultLabel = $this->translate($defaultLabelKey);

            if ($frontEndUserLabel !== $frontEndUserLabelKey) {
                $label = $frontEndUserLabel;
            } elseif ($defaultLabel !== $defaultLabelKey) {
                $label = $defaultLabel;
            } else {
                $label = \ucfirst($key);
            }
            $label = \rtrim($label, ':');

            $labels[$key] = $label;
            $maximumLabelLength = \max($maximumLabelLength, \mb_strlen($label, 'utf-8'));
        }

        $result = '';
        foreach ($keys as $key) {
            $label = $labels[$key];
            $value = $legacyRegistration->getUserData($key);
            // Checks whether there is a value to display.
            // If not, we will not use the padding and break the line directly after the label.
            if ($value !== '') {
                $padding = \str_pad('', $maximumLabelLength - \mb_strlen($label, 'utf-8'));
                $result .= $label . ': ' . $padding . $value . "\n";
            } else {
                $result .= $label . ":\n";
            }
        }

        return $result;
    }

    /**
     * Gets a plain text list of registration property values (if they exist), formatted as strings.
     *
     * @param string $keysList comma-separated list of key names
     */
    public function renderRegistrationValues(LegacyRegistration $legacyRegistration, string $keysList): string
    {
        $keys = GeneralUtility::trimExplode(',', $keysList, true);
        $labels = [];

        $maximumLabelLength = 0;
        foreach ($keys as $key) {
            if ($key === 'uid') {
                // The UID label is a special case as we also have a UID label for events.
                $currentLabel = $this->translate('label_registration_uid');
            } else {
                $currentLabel = $this->translate('label_' . $key);
            }
            $currentLabel = \rtrim($currentLabel, ':');
            $labels[$key] = $currentLabel;
            $maximumLabelLength = \max($maximumLabelLength, \mb_strlen($currentLabel, 'utf-8'));
        }

        $result = '';
        foreach ($labels as $key => $currentLabel) {
            $value = $legacyRegistration->getRegistrationData($key);
            if ($value === '') {
                $result .= $currentLabel . ":\n";
                continue;
            }

            if (\str_contains($value, "\n")) {
                $result .= $currentLabel . ": \n";
            } else {
                $padding = \str_pad('', $maximumLabelLength - \mb_strlen($currentLabel, 'utf-8'));
                $result .= $currentLabel . ': ' . $padding;
            }
            $result .= $value . "\n";
        }

        return $result;
    }

    /**
     * @param non-empty-string $key
     */
    private function translate(string $key): string
    {
        $label = LocalizationUtility::translate($key, 'seminars');

        return (\is_string($label) && $label !== '') ? $label : $key;
    }
}
