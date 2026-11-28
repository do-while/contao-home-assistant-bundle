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
                  ->addLegend( 'home_assistant_legend', 'store_legend', PaletteManipulator::POSITION_AFTER )
                  ->addField( [ 'haShare', 'haStatistics' ], 'home_assistant_legend', PaletteManipulator::POSITION_APPEND )
                  ->applyToPalette( 'default', 'tl_form' );

$GLOBALS['TL_DCA']['tl_form']['fields']['haShare'] = [
    'inputType' => 'checkbox',
    'eval'      => [ 'doNotCopy' => true, 'tl_class' => 'w50' ],
    'sql'       => [ 'type' => 'boolean', 'default' => false ],
];

// Nur Anzeige: Die Ausgabe erzeugt der FormStatisticsListener, gespeichert wird nichts
$GLOBALS['TL_DCA']['tl_form']['fields']['haStatistics'] = [ ];

// Die Zähler stehen in keiner Palette, so überschreibt sie das Backend nicht.
// Sie gehören weder zu den Versionen noch zu einer Kopie des Formulars.
$GLOBALS['TL_DCA']['tl_form']['fields']['haSubmissions'] = [
    'eval' => [ 'versionize' => false, 'doNotCopy' => true ],
    'sql'  => [ 'type' => 'integer', 'unsigned' => true, 'default' => 0 ],
];

$GLOBALS['TL_DCA']['tl_form']['fields']['haLastSubmission'] = [
    'eval' => [ 'versionize' => false, 'doNotCopy' => true ],
    'sql'  => [ 'type' => 'integer', 'unsigned' => true, 'default' => 0 ],
];
