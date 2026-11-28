<?php

declare( strict_types=1 );

/**
 * @copyright  Softleister 2026
 * @package    contao-home-assistant-bundle
 * @license    LGPL-3.0-or-later
 * @see	       https://github.com/do-while/contao-home-assistant-bundle
 *
 */

namespace Softleister\ContaoHomeAssistantBundle\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Throwable;

#[AsHook( 'processFormData' )]
class FormSubmissionListener
{
    public function __construct(
        private readonly Connection $connection,
        private readonly LoggerInterface $logger,
    )
    {
    }

    /**
     * Zählt die Einsendungen freigegebener Formulare, vom Inhalt wird nichts gespeichert
     */
    public function __invoke( array $submittedData, array $formData ): void
    {
        if( empty( $formData['haShare'] ) )
        {
            return;
        }

        try
        {
            // Hochzählen in der Datenbank, damit gleichzeitige Einsendungen nicht verloren gehen
            $this->connection->executeStatement(
                "UPDATE tl_form SET haSubmissions = haSubmissions + 1, haLastSubmission = :time WHERE id = :id",
                [ 'time' => time( ), 'id' => (int) $formData['id'] ]
            );
        }
        catch( Throwable $e )
        {
            // Das Absenden des Formulars darf daran nicht scheitern
            $this->logger->error( 'Home Assistant: form submission could not be counted: ' . $e->getMessage( ) );
        }
    }
}
