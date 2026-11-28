<?php

declare( strict_types=1 );

/**
 * @copyright  Softleister 2026
 * @package    contao-home-assistant-bundle
 * @license    LGPL-3.0-or-later
 * @see	       https://github.com/do-while/contao-home-assistant-bundle
 *
 */

use Contao\DC_Table;

// Interne Tabelle ohne Backend-Modul, enthält nur die Zeile mit der ID 1
$GLOBALS['TL_DCA']['tl_home_assistant'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'sql'           => [
            'keys' => [ 'id' => 'primary' ],
        ],
    ],
    'fields' => [
        'id'          => [ 'sql' => [ 'type' => 'integer', 'unsigned' => true, 'default' => 0 ] ],
        'tstamp'      => [ 'sql' => [ 'type' => 'integer', 'unsigned' => true, 'default' => 0 ] ],
        'instance_id' => [ 'sql' => [ 'type' => 'string', 'length' => 32, 'default' => '' ] ],
        'live_key'    => [ 'sql' => [ 'type' => 'string', 'length' => 64, 'default' => '' ] ],
    ],
];
