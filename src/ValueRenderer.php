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

/**
 * Liest empfangene Werte und bereitet sie für die Ausgabe auf.
 * Die Texte wurden beim Speichern für HTML maskiert.
 */
class ValueRenderer
{
    public const ENTITY_ID = '/^(binary_sensor|sensor)\.[a-z0-9_]+$/D';

    public function __construct( private readonly Connection $connection )
    {
    }

    public function find( string $entityId ): array|null
    {
        return $this->connection->fetchAssociative(
            "SELECT id, name, state, unit, device_class, expires FROM tl_home_assistant_state WHERE entity_id = :entity_id",
            [ 'entity_id' => $entityId ]
        ) ?: null;
    }

    public function isStale( array|null $row ): bool
    {
        return ( $row !== null ) && ( (int) $row['expires'] <= time( ) );
    }

    /**
     * Über diese CSS-Klassen legt die Website das Aussehen selbst fest
     */
    public function getClasses( string $entityId, array|null $row ): string
    {
        $domain  = explode( '.', $entityId )[0];
        $classes = [ 'ha-value', 'ha-' . str_replace( '_', '-', $domain ) ];

        if( $row === null )
        {
            $classes[] = 'ha-missing';

            return implode( ' ', $classes );
        }

        if( $row['device_class'] !== '' )
        {
            $classes[] = 'ha-device-class-' . str_replace( '_', '-', $row['device_class'] );
        }

        if( $this->isStale( $row ) )
        {
            $classes[] = 'ha-stale';
        }

        if( $this->hasNoValue( $row ) )
        {
            $classes[] = 'ha-unavailable';
        }
        elseif( $this->isSwitch( $entityId, $row ) )
        {
            $classes[] = 'ha-state-' . $row['state'];
        }

        return implode( ' ', $classes );
    }

    /**
     * Sichtbarer Inhalt, leer wenn es keinen Wert gibt
     */
    public function getText( string $entityId, array|null $row, bool $withUnit ): string
    {
        if( ( $row === null ) || $this->hasNoValue( $row ) )
        {
            return '';
        }

        if( $this->isSwitch( $entityId, $row ) )
        {
            return $GLOBALS['TL_LANG']['MSC'][( $row['state'] === 'on' ) ? 'haStateOn' : 'haStateOff'] ?? $row['state'];
        }

        $text = $this->format( $row['state'], $row['unit'] );

        if( $withUnit && ( $row['unit'] !== '' ) )
        {
            $text .= '&nbsp;' . $row['unit'];
        }

        return $text;
    }

    /**
     * Der Wert ohne Markup und Formatierung, leer wenn es keinen gibt
     */
    public function getRawValue( array|null $row ): string
    {
        return ( ( $row === null ) || $this->hasNoValue( $row ) ) ? '' : $row['state'];
    }

    private function hasNoValue( array $row ): bool
    {
        return ( $row['state'] === 'unavailable' ) || ( $row['state'] === 'unknown' );
    }

    private function isSwitch( string $entityId, array $row ): bool
    {
        return str_starts_with( $entityId, 'binary_sensor.' ) && ( ( $row['state'] === 'on' ) || ( $row['state'] === 'off' ) );
    }

    /**
     * Messwerte mit Einheit erhalten das Dezimalzeichen der Seitensprache.
     * Tausendertrenner werden nie eingefügt, die Nachkommastellen bleiben unverändert.
     */
    private function format( string $state, string $unit ): string
    {
        if( ( $unit === '' ) || !preg_match( '/^-?\d+\.\d+$/D', $state ) )
        {
            return $state;
        }

        return str_replace( '.', $GLOBALS['TL_LANG']['MSC']['decimalSeparator'] ?? '.', $state );
    }
}
