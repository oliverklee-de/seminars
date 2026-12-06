<?php

declare(strict_types=1);

namespace OliverKlee\Seminars\Csv;

use OliverKlee\Seminars\OldModel\LegacyEvent;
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
     * @param non-empty-string $key
     *
     * @return string
     */
    private function translate(string $key): string
    {
        $label = LocalizationUtility::translate($key, 'seminars');

        return (\is_string($label) && $label !== '') ? $label : $key;
    }
}
