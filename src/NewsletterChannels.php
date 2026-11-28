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

class NewsletterChannels
{
    public function __construct( private readonly Connection $connection )
    {
    }

    /**
     * Freigegebene Verteiler mit der Anzahl ihrer aktiven Abonnenten
     */
    public function collect( ): array
    {
        try
        {
            $rows = $this->connection->fetchAllAssociative(
                "SELECT c.id, c.title, COUNT(r.id) AS subscribers
                   FROM tl_newsletter_channel c
                   LEFT JOIN tl_newsletter_recipients r ON r.pid = c.id AND r.active = 1
                  WHERE c.haShare = 1
                  GROUP BY c.id, c.title
                  ORDER BY c.id"
            );
        }
        catch( Throwable )
        {
            // Ohne die Newsletter-Erweiterung gibt es die Tabellen nicht
            return [ ];
        }

        $channels = [ ];

        foreach( $rows as $row )
        {
            $channels[(int) $row['id']] = [
                'name'        => StringUtil::decodeEntities( $row['title'] ),
                'subscribers' => (int) $row['subscribers'],
            ];
        }

        return $channels;
    }
}
