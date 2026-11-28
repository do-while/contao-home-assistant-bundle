<?php

declare( strict_types=1 );

/**
 * @copyright  Softleister 2026
 * @package    contao-home-assistant-bundle
 * @license    LGPL-3.0-or-later
 * @see	       https://github.com/do-while/contao-home-assistant-bundle
 *
 */

namespace Softleister\ContaoHomeAssistantBundle;

use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use Throwable;

class Forms
{
    public function __construct( private readonly Connection $connection )
    {
    }

    /**
     * Freigegebene Formulare mit Anzahl und Zeitpunkt der letzten Einsendung
     */
    public function collect( ): array
    {
        try
        {
            $rows = $this->connection->fetchAllAssociative(
                "SELECT id, title, haSubmissions, haLastSubmission FROM tl_form WHERE haShare = 1 ORDER BY id"
            );
        }
        catch( Throwable )
        {
            // Die übrigen Daten der Schnittstelle sollen trotzdem ankommen
            return [ ];
        }

        $forms = [ ];

        foreach( $rows as $row )
        {
            $form = [
                'name'        => StringUtil::decodeEntities( $row['title'] ),
                'submissions' => (int) $row['haSubmissions'],
            ];

            // Fehlt, solange noch nichts eingegangen ist
            if( $row['haLastSubmission'] )
            {
                $form['last_submission'] = date( DATE_ATOM, (int) $row['haLastSubmission'] );
            }

            $forms[(int) $row['id']] = $form;
        }

        return $forms;
    }
}
