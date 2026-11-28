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

use Contao\CoreBundle\Cache\CacheTagManager;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Throwable;

/**
 * Prüft und speichert die von Home Assistant gesendeten Werte
 */
class States
{
    // Andere Arten wie Personen, Schlösser oder Kameras werden nicht angenommen
    private const ENTITY_ID = '/^(binary_sensor|sensor)\.[a-z0-9_]+$/D';

    private const MAX_STORED       = 500;
    private const DEFAULT_VALIDITY = 900;
    private const MIN_VALIDITY     = 60;
    private const MAX_VALIDITY     = 604800;

    public function __construct(
        private readonly Connection $connection,
        #[Autowire( service: 'contao.cache.tag_manager' )]
        private readonly CacheTagManager $cacheTagManager,
    )
    {
    }

    /**
     * Ungültige Einträge werden übergangen und in "rejected" genannt
     */
    public function store( array $states, mixed $validFor ): array
    {
        $validFor = is_int( $validFor ) ? max( self::MIN_VALIDITY, min( self::MAX_VALIDITY, $validFor ) ) : self::DEFAULT_VALIDITY;
        $time     = time( );
        $accepted = 0;
        $rejected = [ ];
        $tags     = [ ];

        foreach( array_values( $states ) as $index => $state )
        {
            $record = $this->createRecord( $state );

            if( ( $record !== null ) && $this->save( $record + [ 'tstamp' => $time, 'expires' => $time + $validFor ], $tags ) )
            {
                $accepted++;
                continue;
            }

            $rejected[] = $record['entity_id'] ?? "#$index";
        }

        $this->invalidate( $tags );

        return [ 'accepted' => $accepted, 'rejected' => $rejected ];
    }

    /**
     * Löscht alle Werte, die nicht in der Auswahl von Home Assistant stehen
     */
    public function retain( array $selection ): int
    {
        $tags = [ ];

        foreach( $this->connection->fetchAllAssociative( "SELECT id, entity_id FROM tl_home_assistant_state" ) as $row )
        {
            if( !in_array( $row['entity_id'], $selection, true ) )
            {
                $this->connection->delete( 'tl_home_assistant_state', [ 'id' => $row['id'] ] );
                $tags[] = 'home_assistant.' . $row['entity_id'];
            }
        }

        $this->invalidate( $tags );

        return count( $tags );
    }

    /**
     * Seiten mit geänderten Werten neu aufbauen
     */
    private function invalidate( array $tags ): void
    {
        try
        {
            $this->cacheTagManager->invalidateTags( $tags );
        }
        catch( Throwable )
        {
            // Dann läuft der Seitencache mit der Gültigkeit der Werte ab
        }
    }

    private function createRecord( mixed $state ): array|null
    {
        if( !is_array( $state ) )
        {
            return null;
        }

        $entityId = $state['entity_id'] ?? null;
        $value    = $state['state'] ?? null;

        if( !is_string( $entityId ) || ( strlen( $entityId ) > 190 ) || !preg_match( self::ENTITY_ID, $entityId ) )
        {
            return null;
        }

        if( !( is_string( $value ) || is_int( $value ) || is_float( $value ) ) || ( mb_strlen( (string) $value ) > 255 ) )
        {
            return null;
        }

        $deviceClass = $state['device_class'] ?? null;
        $changed     = is_string( $state['changed'] ?? null ) ? strtotime( $state['changed'] ) : false;

        return [
            'entity_id'    => $entityId,
            'name'         => $this->encode( $state['name'] ?? '', 128 ),
            'state'        => $this->encode( (string) $value, 255 ),
            'unit'         => $this->encode( $state['unit'] ?? '', 32 ),
            'device_class' => ( is_string( $deviceClass ) && preg_match( '/^[a-z0-9_]{1,64}$/D', $deviceClass ) ) ? $deviceClass : '',
            'changed'      => max( 0, (int) $changed ),
        ];
    }

    /**
     * Maskiert den Text, damit weder HTML noch Insert-Tags ausgeführt werden
     */
    private function encode( mixed $text, int $length ): string
    {
        if( !is_string( $text ) )
        {
            return '';
        }

        $text = preg_replace( '/[\x00-\x1F\x7F]+/u', ' ', mb_substr( $text, 0, $length ) );
        $text = htmlspecialchars( (string) $text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5 );

        return str_replace( [ '{', '}' ], [ '&#123;', '&#125;' ], $text );
    }

    /**
     * Ergänzt $tags, wenn sich die Anzeige auf der Website ändert
     */
    private function save( array $record, array &$tags ): bool
    {
        $key = [ 'entity_id' => $record['entity_id'] ];
        $old = $this->connection->fetchAssociative( "SELECT name, state, unit, device_class, expires FROM tl_home_assistant_state WHERE entity_id = :entity_id", $key );

        // Neu, anderer Inhalt oder bisher als veraltet angezeigt
        if( ( $old === false )
            || ( $old['name'] !== $record['name'] ) || ( $old['state'] !== $record['state'] )
            || ( $old['unit'] !== $record['unit'] ) || ( $old['device_class'] !== $record['device_class'] )
            || ( (int) $old['expires'] <= $record['tstamp'] ) )
        {
            $tags[] = 'home_assistant.' . $record['entity_id'];
        }

        if( $old === false )
        {
            if( (int) $this->connection->fetchOne( "SELECT COUNT(*) FROM tl_home_assistant_state" ) >= self::MAX_STORED )
            {
                return false;
            }

            try
            {
                $this->connection->insert( 'tl_home_assistant_state', $record );

                return true;
            }
            catch( UniqueConstraintViolationException )
            {
                // Gleichzeitig angelegt, unten wird aktualisiert
            }
        }

        $this->connection->update( 'tl_home_assistant_state', $record, $key );

        return true;
    }
}
