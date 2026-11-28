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

use Contao\CoreBundle\ContaoCoreBundle;
use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Softleister\ContaoHomeAssistantBundle\Counters;
use Softleister\ContaoHomeAssistantBundle\Forms;
use Softleister\ContaoHomeAssistantBundle\NewsletterChannels;
use Softleister\ContaoHomeAssistantBundle\SystemStatus;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

#[AsController]
#[Route( '/_homeassistant/status', name: 'contao_home_assistant_status', methods: [ 'GET' ] )]
class StatusController
{
    private const API_VERSION = 1;

    public function __construct(
        private readonly Connection $connection,
        private readonly SystemStatus $systemStatus,
        private readonly NewsletterChannels $newsletterChannels,
        private readonly Forms $forms,
        private readonly Counters $counters,
        #[Autowire( env: 'default::HOME_ASSISTANT_TOKEN' )]
        private readonly string|null $token,
        #[Autowire( env: 'default::HOME_ASSISTANT_INSTANCE_ID' )]
        private readonly string|null $instanceId,
    )
    {
    }

    public function __invoke( Request $request ): JsonResponse
    {
        // Ohne konfiguriertes Token ist die Schnittstelle abgeschaltet
        if( ( $this->token === null ) || ( $this->token === '' ) )
        {
            return new JsonResponse( [ 'error' => 'not_configured' ], Response::HTTP_NOT_FOUND );
        }

        $authorization = (string) $request->headers->get( 'Authorization' );

        if( !hash_equals( 'Bearer ' . $this->token, $authorization ) )
        {
            return new JsonResponse( [ 'error' => 'unauthorized' ], Response::HTTP_UNAUTHORIZED, [ 'WWW-Authenticate' => 'Bearer' ] );
        }

        return new JsonResponse( [
            'api_version'    => self::API_VERSION,
            'instance_id'    => $this->instanceId ?: $this->getStoredInstanceId( ),
            'contao_version' => ContaoCoreBundle::getVersion( ),
            'member_groups'  => (object) $this->getMemberGroups( ),
            'newsletters'    => (object) $this->newsletterChannels->collect( ),
            'forms'          => (object) $this->forms->collect( ),
            'counters'       => (object) $this->counters->collect( ),
            'system'         => (object) $this->systemStatus->collect( ),
        ] );
    }

    /**
     * Zufällige Kennung der Installation, wird beim ersten Aufruf erzeugt
     */
    private function getStoredInstanceId( ): string
    {
        $query      = "SELECT instance_id FROM tl_home_assistant WHERE id = 1";
        $instanceId = $this->connection->fetchOne( $query );

        if( $instanceId === false )
        {
            try
            {
                $this->connection->insert( 'tl_home_assistant', [
                    'id'          => 1,
                    'tstamp'      => time( ),
                    'instance_id' => bin2hex( random_bytes( 16 ) ),
                ] );
            }
            catch( UniqueConstraintViolationException )
            {
                // Ein gleichzeitiger Aufruf war schneller
            }

            $instanceId = $this->connection->fetchOne( $query );
        }

        return $instanceId;
    }

    /**
     * Freigegebene, aktive Mitgliedergruppen mit der Anzahl ihrer aktiven Mitglieder
     */
    private function getMemberGroups( ): array
    {
        // Gruppen und Mitglieder haben dieselben Felder für "aktiv"
        $active = "disable = 0 AND ( start = '' OR start <= :time ) AND ( stop = '' OR stop > :time )";
        $params = [ 'time' => time( ) ];

        $groups = [ ];
        $rows   = $this->connection->fetchAllAssociative( "SELECT id, name FROM tl_member_group WHERE haShare = 1 AND $active ORDER BY id", $params );

        foreach( $rows as $row )
        {
            $groups[(int) $row['id']] = [
                'name'   => StringUtil::decodeEntities( $row['name'] ),
                'active' => 0,
            ];
        }

        if( $groups === [ ] )
        {
            return $groups;
        }

        // `groups` ist in MySQL ein reserviertes Wort
        $memberships = $this->connection->iterateColumn( "SELECT `groups` FROM tl_member WHERE $active", $params );

        foreach( $memberships as $membership )
        {
            foreach( StringUtil::deserialize( $membership, true ) as $groupId )
            {
                if( isset( $groups[(int) $groupId] ) )
                {
                    $groups[(int) $groupId]['active']++;
                }
            }
        }

        return $groups;
    }
}
