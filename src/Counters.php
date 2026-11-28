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
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Throwable;

/**
 * Eigene Zähler aus der config.yaml der Installation
 */
class Counters
{
    public function __construct(
        private readonly Connection $connection,
        #[Autowire( '%contao_home_assistant.counters%' )]
        private readonly array $counters,
    )
    {
    }

    /**
     * Zähler, deren Tabelle oder Spalte nicht verfügbar ist, fehlen im Ergebnis
     */
    public function collect( ): array
    {
        $result = [ ];

        foreach( $this->counters as $key => $counter )
        {
            try
            {
                $count = $this->count( $counter );
            }
            catch( Throwable )
            {
                continue;
            }

            if( $count !== null )
            {
                $result[$key] = [ 'name' => (string) $counter['label'], 'count' => $count ];
            }
        }

        return $result;
    }

    private function count( array $counter ): int|null
    {
        // Nur Namen verwenden, die es in der Datenbank wirklich gibt
        $columns = $this->getColumns( (string) $counter['table'] );
        $column  = $columns[strtolower( (string) $counter['column'] )] ?? null;

        if( $column === null )
        {
            return null;
        }

        $where  = [ ];
        $params = [ ];

        if( $counter['active_only'] )
        {
            // Berücksichtigt werden die Felder, die die Tabelle besitzt
            if( isset( $columns['disable'] ) )
            {
                $where[] = "disable = 0";
            }

            if( isset( $columns['published'] ) )
            {
                $where[] = "published = 1";
            }

            if( isset( $columns['start'] ) )
            {
                $where[]        = "( start = '' OR start <= :time )";
                $params['time'] = time( );
            }

            if( isset( $columns['stop'] ) )
            {
                $where[]        = "( stop = '' OR stop > :time )";
                $params['time'] = time( );
            }
        }

        $query = "SELECT " . $this->quote( $column ) . " FROM " . $this->quote( (string) $counter['table'] );

        if( $where !== [ ] )
        {
            $query .= " WHERE " . implode( " AND ", $where );
        }

        $value = $counter['value'];

        // In der YAML-Datei sind auch Zahlen und true/false möglich
        if( $value !== null )
        {
            $value = is_bool( $value ) ? (string) (int) $value : (string) $value;
        }

        $count = 0;

        foreach( $this->connection->iterateColumn( $query, $params ) as $content )
        {
            if( $this->matches( $this->getEntries( $content, $counter['separator'] ), $value ) )
            {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Spalten der Tabelle, indiziert mit dem Namen in Kleinbuchstaben
     */
    private function getColumns( string $table ): array
    {
        $names = $this->connection->fetchFirstColumn(
            "SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = :table",
            [ 'table' => $table ]
        );

        return array_combine( array_map( 'strtolower', $names ), $names );
    }

    private function quote( string $name ): string
    {
        return '`' . str_replace( '`', '``', $name ) . '`';
    }

    /**
     * Zerlegt den Inhalt eines Feldes in seine Einträge, auch bei Mehrfachauswahl
     */
    private function getEntries( mixed $content, string|null $separator ): array
    {
        if( $content === null )
        {
            return [ ];
        }

        $content = is_bool( $content ) ? (string) (int) $content : (string) $content;

        // Von Contao serialisierte Liste oder JSON-Liste
        $list = StringUtil::deserialize( $content );

        if( !is_array( $list ) && str_starts_with( $content, '[' ) )
        {
            $list = json_decode( $content, true );
        }

        if( !is_array( $list ) )
        {
            $list = ( ( $separator === null ) || ( $separator === '' ) ) ? [ $content ] : array_map( 'trim', explode( $separator, $content ) );
        }

        return array_map( 'strval', array_filter( $list, 'is_scalar' ) );
    }

    /**
     * Ohne Vorgabe zählt jedes gesetzte Feld, sonst muss der Wert enthalten sein
     */
    private function matches( array $entries, string|null $value ): bool
    {
        if( $value !== null )
        {
            return in_array( $value, $entries, true );
        }

        foreach( $entries as $entry )
        {
            if( ( $entry !== '' ) && ( $entry !== '0' ) )
            {
                return true;
            }
        }

        return false;
    }
}
