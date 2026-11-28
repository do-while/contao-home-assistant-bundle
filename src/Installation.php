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

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

/**
 * Zufallswerte dieser Installation, sie werden beim ersten Bedarf erzeugt
 */
class Installation
{
    public function __construct( private readonly Connection $connection )
    {
    }

    /**
     * Kennung, an der Home Assistant die Website erkennt
     */
    public function getInstanceId( ): string
    {
        return $this->getRandomValue( 'instance_id', 16 );
    }

    /**
     * Signatur, ohne die ein Wert nicht öffentlich abgerufen werden kann
     */
    public function sign( string $data ): string
    {
        return substr( hash_hmac( 'sha256', $data, $this->getRandomValue( 'live_key', 32 ) ), 0, 32 );
    }

    /**
     * Der Spaltenname stammt immer aus dieser Klasse
     */
    private function getRandomValue( string $column, int $bytes ): string
    {
        $query = "SELECT $column FROM tl_home_assistant WHERE id = 1";
        $value = $this->connection->fetchOne( $query );

        if( $value === false )
        {
            try
            {
                $this->connection->insert( 'tl_home_assistant', [ 'id' => 1, 'tstamp' => time( ) ] );
            }
            catch( UniqueConstraintViolationException )
            {
                // Ein gleichzeitiger Aufruf war schneller
            }
        }

        if( !$value )
        {
            // Nur setzen, solange noch leer, damit sich der Wert nie mehr ändert
            $this->connection->executeStatement(
                "UPDATE tl_home_assistant SET $column = :value WHERE id = 1 AND $column = ''",
                [ 'value' => bin2hex( random_bytes( $bytes ) ) ]
            );

            $value = $this->connection->fetchOne( $query );
        }

        return (string) $value;
    }
}
