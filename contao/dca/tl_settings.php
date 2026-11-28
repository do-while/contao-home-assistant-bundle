<?php

declare( strict_types=1 );

/**
 * @copyright  Softleister 2026
 * @package    contao-home-assistant-bundle
 * @license    LGPL-3.0-or-later
 * @see	       https://github.com/do-while/contao-home-assistant-bundle
 *
 */

use Contao\CoreBundle\DataContainer\PaletteManipulator;

PaletteManipulator::create( )
                  ->addLegend( 'home_assistant_legend', 'chmod_legend', PaletteManipulator::POSITION_AFTER )
                  ->addField( 'haSystemBlocks', 'home_assistant_legend', PaletteManipulator::POSITION_APPEND )
                  ->applyToPalette( 'default', 'tl_settings' );

$GLOBALS['TL_DCA']['tl_settings']['fields']['haSystemBlocks'] = [
    'inputType' => 'checkbox',
    'options'   => [ 'versions', 'contao', 'database', 'server' ],
    'reference' => &$GLOBALS['TL_LANG']['tl_settings']['haSystemBlocksOptions'],
    'eval'      => [ 'multiple' => true, 'tl_class' => 'clr' ],
];
