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

use Contao\Config;
use Contao\CoreBundle\ContaoCoreBundle;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\StringUtil;
use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Throwable;

class SystemStatus
{
    public function __construct(
        private readonly ContaoFramework $framework,
        private readonly Connection $connection,
    )
    {
    }

    /**
     * Die in den Einstellungen freigegebenen Blöcke
     */
    public function collect( ): array
    {
        try
        {
            // Erst das Framework lädt die Einstellungen
            $this->framework->initialize( );
            $config = $this->framework->getAdapter( Config::class );
            $blocks = [ ];

            foreach( StringUtil::deserialize( $config->get( 'haSystemBlocks' ), true ) as $block )
            {
                $blocks[$block] = match( $block )
                {
                    'versions' => $this->getVersions( ),
                    'contao'   => $this->getContaoStatus( ),
                    'database' => $this->getDatabaseStatus( ),
                    'server'   => $this->getServerStatus( ),
                    default    => [ ],
                };
            }
        }
        catch( Throwable )
        {
            // Die übrigen Daten der Schnittstelle sollen trotzdem ankommen
            return [ ];
        }

        // Blöcke ohne einen verfügbaren Wert entfallen
        return array_filter( $blocks );
    }

    private function getVersions( ): array
    {
        return $this->readValues( [
            'php'      => static fn( ) => PHP_VERSION,
            'database' => fn( ) => $this->connection->fetchOne( "SELECT VERSION()" ) ?: null,
            'contao'   => static fn( ) => ContaoCoreBundle::getVersion( ) ?: null,
        ] );
    }

    private function getContaoStatus( ): array
    {
        return $this->readValues( [
            // Wartungsmodus bei mindestens einem Startpunkt der Website
            'maintenance'          => fn( ) => $this->readNumber( "SELECT COUNT(*) FROM tl_page WHERE type = 'root' AND maintenanceMode = 1" ) > 0,
            'last_cron'            => fn( ) => $this->getLastCronRun( ),
            'unpublished_comments' => fn( ) => $this->getUnpublishedComments( ),
        ] );
    }

    private function getDatabaseStatus( ): array
    {
        return $this->readValues( [
            'size_bytes'      => fn( ) => $this->readNumber( "SELECT SUM(data_length + index_length) FROM information_schema.tables WHERE table_schema = DATABASE()" ),
            'connections'     => fn( ) => $this->readServerNumber( "SHOW GLOBAL STATUS LIKE 'Threads_connected'" ),
            'max_connections' => fn( ) => $this->readServerNumber( "SHOW GLOBAL VARIABLES LIKE 'max_connections'" ),
            'running_queries' => fn( ) => $this->readServerNumber( "SHOW GLOBAL STATUS LIKE 'Threads_running'" ),
        ] );
    }

    /**
     * Durchschnittliche Auslastung der letzten 1, 5 und 15 Minuten
     */
    private function getServerStatus( ): array
    {
        return $this->readValues( [
            'load_1'  => fn( ) => $this->getLoad( 0 ),
            'load_5'  => fn( ) => $this->getLoad( 1 ),
            'load_15' => fn( ) => $this->getLoad( 2 ),
        ] );
    }

    /**
     * Jeder Wert wird einzeln gelesen. Was nicht verfügbar ist, fehlt im Ergebnis.
     * Fehler werden nicht protokolliert, sonst entsteht bei jeder Abfrage ein Eintrag.
     */
    private function readValues( array $readers ): array
    {
        $values = [ ];

        foreach( $readers as $key => $read )
        {
            try
            {
                $value = $read( );
            }
            catch( Throwable )
            {
                continue;
            }

            if( $value !== null )
            {
                $values[$key] = $value;
            }
        }

        return $values;
    }

    /**
     * Wirft eine Ausnahme, wenn die Abfrage keine Zahl liefert
     */
    private function readNumber( string $query ): int
    {
        $value = $this->connection->fetchOne( $query );

        if( !is_numeric( $value ) )
        {
            throw new \UnexpectedValueException( 'The query did not return a number' );
        }

        return (int) $value;
    }

    /**
     * SHOW liefert eine Zeile aus Name und Wert
     */
    private function readServerNumber( string $query ): int|null
    {
        $values = array_values( $this->connection->fetchAllKeyValue( $query ) );

        return is_numeric( $values[0] ?? null ) ? (int) $values[0] : null;
    }

    /**
     * Die Funktion fehlt unter Windows und ist bei manchen Hostern gesperrt
     */
    private function getLoad( int $index ): float|null
    {
        $load = function_exists( 'sys_getloadavg' ) ? sys_getloadavg( ) : false;

        return is_array( $load ) ? round( $load[$index], 2 ) : null;
    }

    private function getLastCronRun( ): string|null
    {
        $lastRun = $this->connection->fetchOne( "SELECT MAX(lastRun) FROM tl_cron_job" );

        if( !$lastRun )
        {
            return null;
        }

        // Gespeichert in der Zeitzone, die das Framework aus den Einstellungen gesetzt hat
        return ( new DateTimeImmutable( $lastRun ) )->format( DATE_ATOM );
    }

    private function getUnpublishedComments( ): int|null
    {
        // Die Tabelle gibt es nur mit der Kommentar-Erweiterung
        if( !$this->connection->createSchemaManager( )->tablesExist( [ 'tl_comments' ] ) )
        {
            return null;
        }

        return $this->readNumber( "SELECT COUNT(*) FROM tl_comments WHERE published = 0" );
    }
}
