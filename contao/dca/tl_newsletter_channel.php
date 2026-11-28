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

// Nur wenn die Newsletter-Erweiterung installiert ist
if( isset( $GLOBALS['TL_DCA']['tl_newsletter_channel']['palettes']['default'] ) )
{
    PaletteManipulator::create( )
                      ->addLegend( 'home_assistant_legend', 'sender_legend', PaletteManipulator::POSITION_AFTER )
                      ->addField( 'haShare', 'home_assistant_legend', PaletteManipulator::POSITION_APPEND )
                      ->applyToPalette( 'default', 'tl_newsletter_channel' );

    $GLOBALS['TL_DCA']['tl_newsletter_channel']['fields']['haShare'] = [
        'inputType' => 'checkbox',
        'eval'      => [ 'tl_class' => 'w50' ],
        'sql'       => [ 'type' => 'boolean', 'default' => false ],
    ];
}
