<?php
namespace RolandLuthi\Component\Canvasfolio\Administrator\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Association\AssociationServiceInterface;
use Joomla\CMS\Association\AssociationServiceTrait;
use Joomla\CMS\Component\Router\RouterServiceInterface;
use Joomla\CMS\Component\Router\RouterServiceTrait;
use Joomla\CMS\Extension\MVCComponent;

/**
 * Canvasfolio component extension.
 */
class CanvasfolioComponent extends MVCComponent implements AssociationServiceInterface, RouterServiceInterface
{
    use RouterServiceTrait;
    use AssociationServiceTrait;
}
