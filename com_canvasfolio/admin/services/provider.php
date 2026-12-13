<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  com_canvasfolio
 */

\defined('_JEXEC') or die;

use RolandLuthi\Component\Canvasfolio\Administrator\Extension\CanvasfolioComponent;
use RolandLuthi\Component\Canvasfolio\Administrator\Helper\AssociationsHelper;
use Joomla\CMS\Association\AssociationExtensionInterface;
use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\Extension\Service\Provider\RouterFactory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class () implements ServiceProviderInterface
{
    public function register(Container $container): void
    {
        $namespace = '\\RolandLuthi\\Component\\Canvasfolio';

        $container->registerServiceProvider(
            new ComponentDispatcherFactory($namespace)
        );

        $container->registerServiceProvider(
            new MVCFactory($namespace)
        );

        $container->registerServiceProvider(
            new RouterFactory($namespace)
        );

        // The helper is registered as Joomla's association extension service.
        $container->set(
            AssociationExtensionInterface::class,
            new AssociationsHelper()
        );

        $container->set(
            ComponentInterface::class,
            function (Container $container) {
                $component = new CanvasfolioComponent(
                    $container->get(ComponentDispatcherFactoryInterface::class)
                );

                $component->setMVCFactory(
                    $container->get(MVCFactoryInterface::class)
                );

                $component->setRouterFactory(
                    $container->get(\Joomla\CMS\Component\Router\RouterFactoryInterface::class)
                );

                $component->setAssociationExtension(
                    $container->get(AssociationExtensionInterface::class)
                );

                return $component;
            }
        );
    }
};
