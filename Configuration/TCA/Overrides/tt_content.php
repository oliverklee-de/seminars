<?php

use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

(static function (): void {
    // This is the `AbstractPlugin`-based legacy plugin.
    ExtensionManagementUtility::addPlugin(
        [
            'LLL:EXT:seminars/Resources/Private/Language/locallang_db.xlf:tt_content.list_type_pi1',
            'seminars_pi1',
            'EXT:seminars/Resources/Public/Icons/Extension.svg',
        ],
        ExtensionUtility::PLUGIN_TYPE_CONTENT_ELEMENT,
        'seminars',
    );
    ExtensionManagementUtility::addToAllTCAtypes('tt_content', '--div--;Configuration,pi_flexform,', 'seminars_pi1', 'after:subheader');

    if ((new Typo3Version())->getMajorVersion() >= 12) {
        ExtensionManagementUtility::addPiFlexFormValue(
            '*',
            'FILE:EXT:seminars/Configuration/FlexForms/flexforms_pi1.xml',
            'seminars_pi1',
        );
    } else {
        ExtensionManagementUtility::addPiFlexFormValue(
            '*',
            'FILE:EXT:seminars/Configuration/FlexForms/flexforms_pi1-legacy.xml',
            'seminars_pi1',
        );
    }

    //
    // Event archive
    //

    ExtensionUtility::registerPlugin(
        'Seminars',
        'EventArchive', // arbitrary, but unique plugin name (not visible in the BE)
        // plugin title, as visible in the drop-down in the BE
        'LLL:EXT:seminars/Resources/Private/Language/locallang.xlf:plugin.eventArchive',
        'EXT:seminars/Resources/Public/Icons/Extension.svg', // the icon visible in the drop-down in the BE
    );

    // These two commands add the flexform configuration for the plugin.
    // @phpstan-ignore-next-line We know that this array key exists and is an array.
    ExtensionManagementUtility::addToAllTCAtypes('tt_content', '--div--;Configuration,pi_flexform,', 'seminars_eventarchive', 'after:subheader');
    if ((new Typo3Version())->getMajorVersion() >= 12) {
        ExtensionManagementUtility::addPiFlexFormValue(
            '*',
            'FILE:EXT:seminars/Configuration/FlexForms/EventArchive.xml',
            'seminars_eventarchive',
        );
    } else {
        ExtensionManagementUtility::addPiFlexFormValue(
            '*',
            'FILE:EXT:seminars/Configuration/FlexForms/EventArchive-legacy.xml',
            'seminars_eventarchive',
        );
    }

    //
    // Event outlook
    //

    ExtensionUtility::registerPlugin(
        'Seminars',
        'EventOutlook', // arbitrary, but unique plugin name (not visible in the BE)
        // plugin title, as visible in the drop-down in the BE
        'LLL:EXT:seminars/Resources/Private/Language/locallang.xlf:plugin.eventOutlook',
        'EXT:seminars/Resources/Public/Icons/Extension.svg', // the icon visible in the drop-down in the BE
    );

    // These two commands add the flexform configuration for the plugin.
    // @phpstan-ignore-next-line We know that this array key exists and is an array.
    ExtensionManagementUtility::addToAllTCAtypes('tt_content', '--div--;Configuration,pi_flexform,', 'seminars_eventoutlook', 'after:subheader');
    if ((new Typo3Version())->getMajorVersion() >= 12) {
        ExtensionManagementUtility::addPiFlexFormValue(
            '*',
            'FILE:EXT:seminars/Configuration/FlexForms/EventOutlook.xml',
            'seminars_eventoutlook',
        );
    } else {
        ExtensionManagementUtility::addPiFlexFormValue(
            '*',
            'FILE:EXT:seminars/Configuration/FlexForms/EventOutlook-legacy.xml',
            'seminars_eventoutlook',
        );
    }

    //
    // Event single view
    //

    ExtensionUtility::registerPlugin(
        'Seminars',
        'EventSingleView', // arbitrary, but unique plugin name (not visible in the BE)
        // plugin title, as visible in the drop-down in the BE
        'LLL:EXT:seminars/Resources/Private/Language/locallang.xlf:plugin.eventSingleView',
        'EXT:seminars/Resources/Public/Icons/Extension.svg', // the icon visible in the drop-down in the BE
    );

    // These two commands add the flexform configuration for the plugin.
    // @phpstan-ignore-next-line We know that this array key exists and is an array.
    ExtensionManagementUtility::addToAllTCAtypes('tt_content', '--div--;Configuration,pi_flexform,', 'seminars_eventsingleview', 'after:subheader');
    if ((new Typo3Version())->getMajorVersion() >= 12) {
        ExtensionManagementUtility::addPiFlexFormValue(
            '*',
            'FILE:EXT:seminars/Configuration/FlexForms/EventSingleView.xml',
            'seminars_eventsingleview',
        );
    } else {
        ExtensionManagementUtility::addPiFlexFormValue(
            '*',
            'FILE:EXT:seminars/Configuration/FlexForms/EventSingleView-legacy.xml',
            'seminars_eventsingleview',
        );
    }

    //
    // Registration form
    //

    ExtensionUtility::registerPlugin(
        'Seminars',
        'EventRegistration', // arbitrary, but unique plugin name (not visible in the BE)
        // plugin title, as visible in the drop-down in the BE
        'LLL:EXT:seminars/Resources/Private/Language/locallang.xlf:plugin.eventRegistration',
        'EXT:seminars/Resources/Public/Icons/Extension.svg', // the icon visible in the drop-down in the BE
    );

    // These two commands add the flexform configuration for the plugin.
    // @phpstan-ignore-next-line We know that this array key exists and is an array.
    ExtensionManagementUtility::addToAllTCAtypes('tt_content', '--div--;Configuration,pi_flexform,', 'seminars_eventregistration', 'after:subheader');
    if ((new Typo3Version())->getMajorVersion() >= 12) {
        ExtensionManagementUtility::addPiFlexFormValue(
            '*',
            'FILE:EXT:seminars/Configuration/FlexForms/EventRegistration.xml',
            'seminars_eventregistration',
        );
    } else {
        ExtensionManagementUtility::addPiFlexFormValue(
            '*',
            'FILE:EXT:seminars/Configuration/FlexForms/EventRegistration-legacy.xml',
            'seminars_eventregistration',
        );
    }

    //
    // FE editor
    //

    ExtensionUtility::registerPlugin(
        'Seminars',
        'FrontEndEditor', // arbitrary, but unique plugin name (not visible in the BE)
        // plugin title, as visible in the drop-down in the BE
        'LLL:EXT:seminars/Resources/Private/Language/locallang.xlf:plugin.frontEndEditor',
        'EXT:seminars/Resources/Public/Icons/Extension.svg', // the icon visible in the drop-down in the BE
    );

    // These two commands add the flexform configuration for the plugin.
    // @phpstan-ignore-next-line We know that this array key exists and is an array.
    ExtensionManagementUtility::addToAllTCAtypes('tt_content', '--div--;Configuration,pi_flexform,', 'seminars_frontendeditor', 'after:subheader');
    if ((new Typo3Version())->getMajorVersion() >= 12) {
        ExtensionManagementUtility::addPiFlexFormValue(
            '*',
            'FILE:EXT:seminars/Configuration/FlexForms/FrontEndEditor.xml',
            'seminars_frontendeditor',
        );
    } else {
        ExtensionManagementUtility::addPiFlexFormValue(
            '*',
            'FILE:EXT:seminars/Configuration/FlexForms/FrontEndEditor-legacy.xml',
            'seminars_frontendeditor',
        );
    }

    //
    // "My registrations" list
    //

    ExtensionUtility::registerPlugin(
        'Seminars',
        'MyRegistrations', // arbitrary, but unique plugin name (not visible in the BE)
        // plugin title, as visible in the drop-down in the BE
        'LLL:EXT:seminars/Resources/Private/Language/locallang.xlf:plugin.myRegistrations',
        'EXT:seminars/Resources/Public/Icons/Extension.svg', // the icon visible in the drop-down in the BE
    );

    // These two commands add the flexform configuration for the plugin.
    // @phpstan-ignore-next-line We know that this array key exists and is an array.
    ExtensionManagementUtility::addToAllTCAtypes('tt_content', '--div--;Configuration,pi_flexform,', 'seminars_myregistrations', 'after:subheader');
    if ((new Typo3Version())->getMajorVersion() >= 12) {
        ExtensionManagementUtility::addPiFlexFormValue(
            '*',
            'FILE:EXT:seminars/Configuration/FlexForms/MyRegistrations.xml',
            'seminars_myregistrations',
        );
    } else {
        ExtensionManagementUtility::addPiFlexFormValue(
            '*',
            'FILE:EXT:seminars/Configuration/FlexForms/MyRegistrations-legacy.xml',
            'seminars_myregistrations',
        );
    }
})();
