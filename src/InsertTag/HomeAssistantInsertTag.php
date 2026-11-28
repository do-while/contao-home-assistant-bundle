<?php

declare( strict_types=1 );

/**
 * @copyright  Softleister 2026
 * @package    contao-home-assistant-bundle
 * @license    LGPL-3.0-or-later
 * @see	       https://github.com/do-while/contao-home-assistant-bundle
 *
 */

namespace Softleister\ContaoHomeAssistantBundle\InsertTag;

use Contao\CoreBundle\DependencyInjection\Attribute\AsInsertTag;
use Contao\CoreBundle\InsertTag\InsertTagResult;
use Contao\CoreBundle\InsertTag\OutputType;
use Contao\CoreBundle\InsertTag\ResolvedInsertTag;
use Contao\CoreBundle\InsertTag\Resolver\InsertTagResolverNestedResolvedInterface;
use DateTimeImmutable;
use Softleister\ContaoHomeAssistantBundle\Installation;
use Softleister\ContaoHomeAssistantBundle\ValueRenderer;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * {{ha::entity_id}} zeigt einen von Home Assistant empfangenen Wert.
 * Varianten: ::value (ohne Einheit), ::raw (wie empfangen, ohne span), ::unit, ::name
 * Mit ::live bzw. ::value::live aktualisiert sich der Wert auf der geöffneten Seite.
 */
#[AsInsertTag( 'ha', resolveNestedTags: true )]
class HomeAssistantInsertTag implements InsertTagResolverNestedResolvedInterface
{
    // Nach dieser Zeit in Sekunden wird bei fehlenden oder veralteten Werten neu nachgesehen
    private const RECHECK = 300;

    // Bei Änderungen an den Dateien die Nummer erhöhen, damit Browser die neue Fassung laden
    private const ASSETS = '/bundles/contaohomeassistant/';
    private const STYLE  = 'ha.css?v=1';
    private const SCRIPT = 'live.js?v=1';

    public function __construct(
        private readonly ValueRenderer $renderer,
        private readonly Installation $installation,
        private readonly RequestStack $requestStack,
    )
    {
    }

    public function __invoke( ResolvedInsertTag $insertTag ): InsertTagResult
    {
        $parameters = $insertTag->getParameters( );
        $entityId   = (string) $parameters->get( 0 );
        $part       = (string) $parameters->get( 1 );
        $live       = (string) $parameters->get( 2 ) === 'live';

        // Kurzform {{ha::entity_id::live}}
        if( $part === 'live' )
        {
            $part = '';
            $live = true;
        }

        if( !preg_match( ValueRenderer::ENTITY_ID, $entityId ) )
        {
            return new InsertTagResult( '', OutputType::html );
        }

        $row  = $this->renderer->find( $entityId );
        $html = match( $part )
        {
            '', 'value' => $this->createSpan( $entityId, $row, $part === '', $live ),
            'raw'       => $this->renderer->getRawValue( $row ),
            'name'      => $row['name'] ?? '',
            'unit'      => $row['unit'] ?? '',
            default     => '',
        };

        // Der Seitencache gilt nur, solange der Wert gültig ist. Beim Empfang neuer Werte
        // und beim Löschen im Backend wird er über die Tags vorher verworfen.
        $expires = ( ( $row !== null ) && !$this->renderer->isStale( $row ) ) ? (int) $row['expires'] : time( ) + self::RECHECK;
        $tags    = [ 'home_assistant.' . $entityId ];

        if( $row !== null )
        {
            $tags[] = 'contao.db.tl_home_assistant_state.' . $row['id'];
        }

        return new InsertTagResult( $html, OutputType::html, new DateTimeImmutable( '@' . $expires ), $tags );
    }

    private function createSpan( string $entityId, array|null $row, bool $withUnit, bool $live ): string
    {
        $request    = $this->requestStack->getCurrentRequest( );
        $assets     = htmlspecialchars( ( $request?->getBasePath( ) ?? '' ) . self::ASSETS );
        $attributes = 'class="' . $this->renderer->getClasses( $entityId, $row ) . '" data-entity="' . $entityId . '"';

        // Mehrfaches Einbinden ist unschädlich, der Browser lädt jede Datei nur einmal
        $style  = '<link rel="stylesheet" href="' . $assets . self::STYLE . '">';
        $script = '';

        if( $live )
        {
            $part = $withUnit ? 'full' : 'value';

            $attributes .= ' data-ha-part="' . $part . '"'
                         . ' data-ha-live="' . $this->installation->sign( "$entityId,$part" ) . '"'
                         . ' data-ha-lang="' . htmlspecialchars( $request?->getLocale( ) ?? 'en' ) . '"';

            // Das Skript startet auch bei mehrfachem Einbinden nur einmal
            $script = '<script src="' . $assets . self::SCRIPT . '" defer></script>';
        }

        return $style . '<span ' . $attributes . '>' . $this->renderer->getText( $entityId, $row, $withUnit ) . '</span>' . $script;
    }
}
