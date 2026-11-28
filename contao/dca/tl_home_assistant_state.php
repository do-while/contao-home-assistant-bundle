<?php

declare( strict_types=1 );

/**
 * @copyright  Softleister 2026
 * @package    contao-home-assistant-bundle
 * @license    LGPL-3.0-or-later
 * @see	       https://github.com/do-while/contao-home-assistant-bundle
 *
 */

use Contao\DataContainer;
use Contao\DC_Table;

// Die Einträge entstehen nur durch Home Assistant, im Backend kann man sie ansehen und löschen.
// Texte sind bereits für die Ausgabe in HTML maskiert.
$GLOBALS['TL_DCA']['tl_home_assistant_state'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'closed'        => true,
        'notEditable'   => true,
        'notCopyable'   => true,
        'sql'           => [
            'keys' => [ 'id' => 'primary', 'entity_id' => 'unique' ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode'            => DataContainer::MODE_SORTABLE,
            'fields'          => [ 'entity_id' ],
            'panelLayout'     => 'search,sort,limit',
            'disableGrouping' => true,
        ],
        'label' => [
            'fields'      => [ 'name', 'entity_id', 'state', 'unit', 'tstamp' ],
            'showColumns' => true,
        ],
        'operations' => [ 'delete', 'show' ],
    ],
    'fields' => [
        'id' => [
            'sql' => [ 'type' => 'integer', 'unsigned' => true, 'autoincrement' => true ],
        ],
        'tstamp' => [
            'sorting' => true,
            'eval'    => [ 'rgxp' => 'datim' ],
            'sql'     => [ 'type' => 'integer', 'unsigned' => true, 'default' => 0 ],
        ],
        'entity_id' => [
            'search'  => true,
            'sorting' => true,
            'sql'     => [ 'type' => 'string', 'length' => 190, 'default' => '' ],
        ],
        'name' => [
            'search'  => true,
            'sorting' => true,
            'sql'     => [ 'type' => 'string', 'length' => 768, 'default' => '' ],
        ],
        'state' => [
            'sql' => [ 'type' => 'string', 'length' => 1530, 'default' => '' ],
        ],
        'unit' => [
            'sql' => [ 'type' => 'string', 'length' => 192, 'default' => '' ],
        ],
        'device_class' => [
            'sql' => [ 'type' => 'string', 'length' => 64, 'default' => '' ],
        ],
        // Letzte Änderung in Home Assistant
        'changed' => [
            'eval' => [ 'rgxp' => 'datim' ],
            'sql'  => [ 'type' => 'integer', 'unsigned' => true, 'default' => 0 ],
        ],
        // Danach gilt der Wert als veraltet
        'expires' => [
            'eval' => [ 'rgxp' => 'datim' ],
            'sql'  => [ 'type' => 'integer', 'unsigned' => true, 'default' => 0 ],
        ],
    ],
];
