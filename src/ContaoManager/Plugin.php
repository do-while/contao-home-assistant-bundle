<?php

declare( strict_types=1 );

/**
 * @copyright  Softleister 2026
 * @package    contao-home-assistant-bundle
 * @license    LGPL-3.0-or-later
 * @see	       https://github.com/do-while/contao-home-assistant-bundle
 *
 */

namespace Softleister\ContaoHomeAssistantBundle\ContaoManager;

use Contao\CoreBundle\ContaoCoreBundle;
use Contao\ManagerPlugin\Bundle\BundlePluginInterface;
use Contao\ManagerPlugin\Bundle\Config\BundleConfig;
use Contao\ManagerPlugin\Bundle\Parser\ParserInterface;
use Contao\ManagerPlugin\Routing\RoutingPluginInterface;
use Contao\NewsletterBundle\ContaoNewsletterBundle;
use Softleister\ContaoHomeAssistantBundle\ContaoHomeAssistantBundle;
use Symfony\Component\Config\Loader\LoaderResolverInterface;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Routing\RouteCollection;

class Plugin implements BundlePluginInterface, RoutingPluginInterface
{
    public function getBundles( ParserInterface $parser ): array
    {
        return [
            BundleConfig::create( ContaoHomeAssistantBundle::class )
                        // Die Newsletter-Erweiterung ist optional
                        ->setLoadAfter( [ ContaoCoreBundle::class, ContaoNewsletterBundle::class ] ),
        ];
    }

    public function getRouteCollection( LoaderResolverInterface $resolver, KernelInterface $kernel ): RouteCollection|null
    {
        return $resolver->resolve( __DIR__ . '/../Controller', 'attribute' )
                        ->load( __DIR__ . '/../Controller' );
    }
}
