<?php

declare( strict_types=1 );

/**
 * @copyright  Softleister 2026
 * @package    contao-home-assistant-bundle
 * @license    LGPL-3.0-or-later
 * @see	       https://github.com/do-while/contao-home-assistant-bundle
 *
 */

namespace Softleister\ContaoHomeAssistantBundle\EventListener;

use Contao\Config;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Contao\Date;
use Contao\StringUtil;
use Doctrine\DBAL\Connection;

#[AsCallback( table: 'tl_form', target: 'fields.haStatistics.input_field' )]
class FormStatisticsListener
{
    public function __construct( private readonly Connection $connection )
    {
    }

    /**
     * Zeigt die Zähler eines freigegebenen Formulars als reinen Text an
     */
    public function __invoke( DataContainer $dc ): string
    {
        $form = $this->connection->fetchAssociative(
            "SELECT haShare, haSubmissions, haLastSubmission FROM tl_form WHERE id = :id",
            [ 'id' => (int) $dc->id ]
        );

        if( !$form || !$form['haShare'] )
        {
            return '';
        }

        $text = $GLOBALS['TL_LANG']['tl_form']['haStatisticsNone'];

        if( $form['haLastSubmission'] )
        {
            $text = sprintf(
                $GLOBALS['TL_LANG']['tl_form']['haStatisticsText'],
                (int) $form['haSubmissions'],
                Date::parse( Config::get( 'datimFormat' ), (int) $form['haLastSubmission'] )
            );
        }

        return '<div class="widget clr"><p>' . StringUtil::specialchars( $text ) . '</p></div>';
    }
}
