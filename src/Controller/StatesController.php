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

use Softleister\ContaoHomeAssistantBundle\States;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
#[Route( '/_homeassistant/states', name: 'contao_home_assistant_states', defaults: [ '_token_check' => false ], methods: [ 'POST' ] )]
class StatesController
{
    private const MAX_BYTES  = 262144;
    private const MAX_STATES = 200;

    public function __construct(
        private readonly States $states,
        #[Autowire( env: 'default::HOME_ASSISTANT_WRITE_TOKEN' )]
        private readonly string|null $writeToken,
        #[Autowire( env: 'default::HOME_ASSISTANT_TOKEN' )]
        private readonly string|null $readToken,
    )
    {
    }

    public function __invoke( Request $request ): JsonResponse
    {
        // Ohne eigenes, ausreichend langes Schreib-Token ist der Empfang abgeschaltet, das Lese-Token darf nie schreiben
        if( ( strlen( (string) $this->writeToken ) < StatusController::MIN_TOKEN_LENGTH ) || ( $this->writeToken === $this->readToken ) )
        {
            return new JsonResponse( [ 'error' => 'not_configured' ], Response::HTTP_NOT_FOUND );
        }

        $authorization = (string) $request->headers->get( 'Authorization' );

        if( !hash_equals( 'Bearer ' . $this->writeToken, $authorization ) )
        {
            return new JsonResponse( [ 'error' => 'unauthorized' ], Response::HTTP_UNAUTHORIZED, [ 'WWW-Authenticate' => 'Bearer' ] );
        }

        $content = $request->getContent( );

        if( strlen( $content ) > self::MAX_BYTES )
        {
            return new JsonResponse( [ 'error' => 'too_large' ], Response::HTTP_REQUEST_ENTITY_TOO_LARGE );
        }

        $data = json_decode( $content, true );

        if( !is_array( $data ) || !is_array( $data['states'] ?? null ) || ( count( $data['states'] ) > self::MAX_STATES )
            || ( array_key_exists( 'selection', $data ) && !is_array( $data['selection'] ) ) )
        {
            return new JsonResponse( [ 'error' => 'invalid_request' ], Response::HTTP_BAD_REQUEST );
        }

        $result = $this->states->store( $data['states'], $data['valid_for'] ?? null );

        // Nur wenn die Auswahl mitgesendet wird, auch eine leere, wird gelöscht
        if( array_key_exists( 'selection', $data ) )
        {
            $result['removed'] = $this->states->retain( $data['selection'] );
        }

        return new JsonResponse( $result );
    }
}
