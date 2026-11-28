<?php

declare( strict_types=1 );

/**
 * @copyright  Softleister 2026
 * @package    contao-home-assistant-bundle
 * @license    LGPL-3.0-or-later
 * @see	       https://github.com/do-while/contao-home-assistant-bundle
 *
 */

// Backend-Modul mit den von Home Assistant empfangenen Werten
$GLOBALS['BE_MOD']['system']['home_assistant'] = [
    'tables' => [ 'tl_home_assistant_state' ],
];
