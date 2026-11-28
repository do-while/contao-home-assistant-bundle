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
$GLOBALS['TL_LANG']['tl_settings']['haSystemBlocks']        = [ 'Share system status', 'The selected areas are provided to Home Assistant.' ];
$GLOBALS['TL_LANG']['tl_settings']['haSystemBlocksOptions'] = [
    'versions' => 'Versions (PHP, database, Contao)',
    'contao'   => 'Contao (last cron run, maintenance mode, unpublished comments)',
    'database' => 'Database (size, connections, running queries)',
    'server'   => 'Server (load)',
];
