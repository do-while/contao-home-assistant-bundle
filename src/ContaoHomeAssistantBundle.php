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

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

class ContaoHomeAssistantBundle extends AbstractBundle
{
    /**
     * Aufbau des Abschnitts "contao_home_assistant" in der config.yaml
     */
    public function configure( DefinitionConfigurator $definition ): void
    {
        $definition->rootNode( )
                   ->children( )
                       ->arrayNode( 'counters' )
                           ->useAttributeAsKey( 'key' )
                           ->normalizeKeys( false )
                           ->arrayPrototype( )
                               ->children( )
                                   ->scalarNode( 'label' )->isRequired( )->cannotBeEmpty( )->end( )
                                   ->scalarNode( 'table' )->isRequired( )->cannotBeEmpty( )->end( )
                                   ->scalarNode( 'column' )->isRequired( )->cannotBeEmpty( )->end( )
                                   ->scalarNode( 'value' )->defaultNull( )->end( )
                                   ->scalarNode( 'separator' )->defaultNull( )->end( )
                                   ->booleanNode( 'active_only' )->defaultTrue( )->end( )
                               ->end( )
                           ->end( )
                       ->end( )
                   ->end( );
    }

    public function loadExtension( array $config, ContainerConfigurator $container, ContainerBuilder $builder ): void
    {
        $container->import( '../config/services.yaml' );

        // Zeichen wie "%" in den Bezeichnungen sind keine Platzhalter
        $builder->setParameter( 'contao_home_assistant.counters', $builder->getParameterBag( )->escapeValue( $config['counters'] ) );
    }
}
