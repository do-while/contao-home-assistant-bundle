<?php

declare( strict_types=1 );

/**
 * @copyright  Softleister 2026
 * @package    contao-home-assistant-bundle
 * @license    LGPL-3.0-or-later
 * @see	       https://github.com/do-while/contao-home-assistant-bundle
 *
 */

namespace Softleister\ContaoHomeAssistantBundle\Controller;

use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\System;
use Softleister\ContaoHomeAssistantBundle\Installation;
use Softleister\ContaoHomeAssistantBundle\ValueRenderer;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Öffentlicher Abruf für die Aktualisierung auf der Seite. Herausgegeben werden
 * nur Werte, deren Signatur ein Insert-Tag mit "::live" erzeugt hat.
 */
#[AsController]
#[Route( '/_homeassistant/live/{_locale}', name: 'contao_home_assistant_live', requirements: [ '_locale' => '[a-z]{2,3}([_-][A-Za-z]{2,4})?' ], methods: [ 'GET' ] )]
class LiveController
{
    private const MAX_ITEMS = 40;
    private const MAX_AGE   = 10;

    public function __construct(
        private readonly ContaoFramework $framework,
        private readonly Installation $installation,
        private readonly ValueRenderer $renderer,
    )
    {
    }

    public function __invoke( Request $request ): JsonResponse
    {
        // Zahlenformat und Texte in der Sprache der Seite
        $this->framework->initialize( );
        $this->framework->getAdapter( System::class )->loadLanguageFile( 'default', $request->getLocale( ) );

        $items     = [ ];
        $requested = $request->query->all( )['i'] ?? [ ];

        foreach( array_slice( is_array( $requested ) ? $requested : [ ], 0, self::MAX_ITEMS ) as $item )
        {
            // Aufbau: entity_id,full|value,signatur
            $parts = is_string( $item ) ? explode( ',', $item ) : [ ];

            if( ( count( $parts ) !== 3 ) || !preg_match( ValueRenderer::ENTITY_ID, $parts[0] ) )
            {
                continue;
            }

            [ $entityId, $part, $signature ] = $parts;

            if( !hash_equals( $this->installation->sign( "$entityId,$part" ), $signature ) )
            {
                continue;
            }

            $row = $this->renderer->find( $entityId );

            $items[$item] = [
                'class' => $this->renderer->getClasses( $entityId, $row ),
                'html'  => $this->renderer->getText( $entityId, $row, $part === 'full' ),
            ];
        }

        $response = new JsonResponse( [ 'items' => (object) $items ] );

        // Viele Besucher zugleich erzeugen so nur wenige Datenbankabfragen
        $response->setPublic( );
        $response->setMaxAge( self::MAX_AGE );

        return $response;
    }
}
