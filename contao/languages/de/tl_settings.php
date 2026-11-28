<?php

declare( strict_types=1 );

/**
 * @copyright  Softleister 2026
 * @package    contao-home-assistant-bundle
 * @license    LGPL-3.0-or-later
 * @see	       https://github.com/do-while/contao-home-assistant-bundle
 *
 */

$GLOBALS['TL_LANG']['tl_settings']['home_assistant_legend'] = 'Home Assistant';
$GLOBALS['TL_LANG']['tl_settings']['haSystemBlocks']        = [ 'Systemstatus bereitstellen', 'Die ausgewählten Bereiche werden für Home Assistant bereitgestellt.' ];
$GLOBALS['TL_LANG']['tl_settings']['haSystemBlocksOptions'] = [
    'versions' => 'Versionen (PHP, Datenbank, Contao)',
    'contao'   => 'Contao (letzter Cron-Lauf, Wartungsmodus, nicht freigegebene Kommentare)',
    'database' => 'Datenbank (Größe, Verbindungen, laufende Abfragen)',
    'server'   => 'Server (Auslastung)',
];
