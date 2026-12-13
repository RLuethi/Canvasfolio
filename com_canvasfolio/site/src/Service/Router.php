<?php

namespace RolandLuthi\Component\Canvasfolio\Site\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Categories\CategoryFactoryInterface;
use Joomla\CMS\Component\Router\RouterBase;
use Joomla\CMS\Factory;
use Joomla\CMS\Menu\AbstractMenu;
use Joomla\Database\DatabaseInterface;

/**
 * SEF-Router für com_canvasfolio.
 *
 * URL-Struktur:
 *
 * Kategorienübersicht:
 * /portfolio-de.html
 *
 * Kategorie:
 * /portfolio-de/kategorie-alias.html
 *
 * Projekt:
 * /portfolio-de/kategorie-alias/projekt-alias.html
 *
 * Der Menüalias (z. B. portfolio-de) wird von Joomla verarbeitet.
 * Dieser Router verarbeitet nur die nachfolgenden Segmente.
 */
class Router extends RouterBase
{
    /**
     * Datenbankverbindung.
     *
     * @var DatabaseInterface
     */
    protected DatabaseInterface $db;

    /**
     * Konstruktor.
     *
     * @param CMSApplication|null          $app
     * @param AbstractMenu|null             $menu
     * @param CategoryFactoryInterface|null $categoryFactory
     * @param DatabaseInterface|null        $db
     */
    public function __construct(
        $app = null,
        $menu = null,
        ?CategoryFactoryInterface $categoryFactory = null,
        ?DatabaseInterface $db = null
    ) {
        parent::__construct($app, $menu);

        $this->db = $db ?? Factory::getContainer()->get(DatabaseInterface::class);
    }

    /**
     * Ergänzt bei Bedarf die passende Kategorien-Menü-ID.
     *
     * @param array $query
     *
     * @return array
     */
    public function preprocess($query)
    {
        if (!is_array($query)) {
            return $query;
        }

        // Eine bereits vorhandene Menü-ID nicht überschreiben.
        if (!empty($query['Itemid'])) {
            return $query;
        }

        // Nur für die drei Frontend-Ansichten dieser Komponente.
        if (
            ($query['option'] ?? '') !== 'com_canvasfolio'
            || !in_array(
                $query['view'] ?? '',
                ['categories', 'category', 'projects'],
                true
            )
        ) {
            return $query;
        }

        if (!$this->menu) {
            return $query;
        }

        $languageTag = $this->getLanguageTag();
        $fallbackItem = null;

        foreach ($this->menu->getMenu() as $item) {
            if (
                ($item->query['option'] ?? '') !== 'com_canvasfolio'
                || ($item->query['view'] ?? '') !== 'categories'
            ) {
                continue;
            }

            if (($item->language ?? '*') === $languageTag) {
                $query['Itemid'] = (int) $item->id;

                return $query;
            }

            if (($item->language ?? '*') === '*') {
                $fallbackItem = $item;
            }
        }

        if ($fallbackItem) {
            $query['Itemid'] = (int) $fallbackItem->id;
        }

        return $query;
    }

    /**
     * Erzeugt die SEF-Segmente.
     *
     * @param array $query
     *
     * @return array
     */
    public function build(&$query)
    {
        $segments = [];
        $view = $query['view'] ?? '';

        // Kategorienübersicht:
        // Der Menüalias reicht aus. Keine zusätzlichen Segmente.
        if ($view === 'categories') {
            unset($query['view'], $query['id'], $query['catid']);

            return $segments;
        }

        // Einzelne Kategorie:
        if ($view === 'category') {
            $categoryId = (int) ($query['id'] ?? 0);

            if ($categoryId > 0) {
                $category = $this->getCategoryRouteData($categoryId);

                if ($category) {
                    $segments[] = $category->alias;

                    unset($query['view'], $query['id'], $query['catid']);
                }
            }

            return $segments;
        }

        // Einzelnes Projekt:
        if ($view === 'projects') {
            $projectId = (int) ($query['id'] ?? 0);

            if ($projectId > 0) {
                $project = $this->getProjectRouteData($projectId);

                if ($project) {
                    // Zuerst Kategoriealias, danach Projektalias.
                    $segments[] = $project->category_alias;
                    $segments[] = $project->project_alias;

                    unset($query['view'], $query['id'], $query['catid']);
                }
            }

            return $segments;
        }

        return $segments;
    }

    /**
     * Verarbeitet die SEF-Segmente.
     *
     * Erkannte Segmente werden aus dem übergebenen Array entfernt.
     * Nicht erkannte Segmente bleiben erhalten.
     *
     * @param array $segments
     *
     * @return array
     */
    public function parse(&$segments)
    {
        $segments = array_values($segments);
        $count = count($segments);

        // Kategorienübersicht besitzt keine weiteren Segmente.
        if ($count === 0) {
            return [];
        }

        // Mehr als zwei Segmente sind für Canvasfolio nicht gültig.
        if ($count > 2) {
            return [];
        }

        // Erstes Segment ist immer der Kategoriealias.
        $categoryAlias = $segments[0];
        $category = $this->getCategoryByAlias($categoryAlias);

        if (!$category) {
            return [];
        }

        // Kategoriealias wurde erkannt und verarbeitet.
        array_shift($segments);

        // Einzelne Kategorie:
        if (count($segments) === 0) {
            return [
                'view' => 'category',
                'id'   => (int) $category->id,
            ];
        }

        // Zweites Segment muss ein Projekt dieser Kategorie sein.
        $projectAlias = $segments[0];

        $project = $this->getProjectByAlias(
            (int) $category->id,
            $projectAlias
        );

        if (!$project) {
            return [];
        }

        // Auch das Projektsegment wurde erfolgreich verarbeitet.
        array_shift($segments);

        return [
            'view' => 'projects',
            'id'   => (int) $project->id,
        ];
    }

    /**
     * Liefert die Sprachkennung der aktiven Website-Sprache.
     *
     * @return string
     */
    private function getLanguageTag(): string
    {
        if ($this->app && method_exists($this->app, 'getLanguage')) {
            return $this->app->getLanguage()->getTag();
        }

        return Factory::getApplication()->getLanguage()->getTag();
    }

    /**
     * Holt die Kategorieinformationen anhand der ID.
     *
     * @param int $categoryId
     *
     * @return object|null
     */
    private function getCategoryRouteData(int $categoryId): ?object
    {
        // Wichtig: bind() benötigt eine Variable als zweiten Parameter.
        $extension = 'com_canvasfolio';

        $query = $this->db->getQuery(true)
            ->select([
                $this->db->quoteName('id'),
                $this->db->quoteName('alias'),
                $this->db->quoteName('language'),
            ])
            ->from($this->db->quoteName('#__categories'))
            ->where($this->db->quoteName('id') . ' = :categoryId')
            ->where($this->db->quoteName('extension') . ' = :extension')
            ->where($this->db->quoteName('published') . ' = 1')
            ->bind(':categoryId', $categoryId)
            ->bind(':extension', $extension);

        $this->db->setQuery($query);

        $result = $this->db->loadObject();

        return $result ?: null;
    }

    /**
     * Sucht eine veröffentlichte Canvasfolio-Kategorie anhand ihres Alias.
     *
     * Es gibt absichtlich keinen ausschliessenden Sprachfilter.
     * Die aktive Sprache wird bei gleichen Aliaswerten bevorzugt.
     *
     * @param string $alias
     *
     * @return object|null
     */
    private function getCategoryByAlias(string $alias): ?object
    {
        $languageTag = $this->getLanguageTag();

        // Auch dieser Wert muss als Variable gebunden werden.
        $extension = 'com_canvasfolio';

        $query = $this->db->getQuery(true)
            ->select([
                $this->db->quoteName('id'),
                $this->db->quoteName('alias'),
                $this->db->quoteName('language'),
            ])
            ->from($this->db->quoteName('#__categories'))
            ->where($this->db->quoteName('alias') . ' = :alias')
            ->where($this->db->quoteName('extension') . ' = :extension')
            ->where($this->db->quoteName('published') . ' = 1')
            ->order(
                'CASE'
                . ' WHEN ' . $this->db->quoteName('language')
                . ' = ' . $this->db->quote($languageTag) . ' THEN 0'
                . ' WHEN ' . $this->db->quoteName('language')
                . ' = ' . $this->db->quote('*') . ' THEN 1'
                . ' ELSE 2 END'
            )
            ->order($this->db->quoteName('id') . ' ASC')
            ->bind(':alias', $alias)
            ->bind(':extension', $extension);

        $this->db->setQuery($query, 0, 1);

        $result = $this->db->loadObject();

        return $result ?: null;
    }

    /**
     * Holt die Projektinformationen anhand der Projekt-ID.
     *
     * Die Kategorie muss zu com_canvasfolio gehören und veröffentlicht sein.
     *
     * @param int $projectId
     *
     * @return object|null
     */
    private function getProjectRouteData(int $projectId): ?object
    {
        // Wichtig: bind() benötigt eine Variable als zweiten Parameter.
        $extension = 'com_canvasfolio';

        $query = $this->db->getQuery(true)
            ->select([
                $this->db->quoteName('p.id', 'id'),
                $this->db->quoteName('p.alias', 'project_alias'),
                $this->db->quoteName('p.catid', 'catid'),
                $this->db->quoteName('c.alias', 'category_alias'),
            ])
            ->from($this->db->quoteName('#__canvasfolio_entries', 'p'))
            ->innerJoin(
                $this->db->quoteName('#__categories', 'c')
                . ' ON '
                . $this->db->quoteName('c.id')
                . ' = '
                . $this->db->quoteName('p.catid')
            )
            ->where($this->db->quoteName('p.id') . ' = :projectId')
            ->where($this->db->quoteName('p.state') . ' = 1')
            ->where($this->db->quoteName('c.extension') . ' = :extension')
            ->where($this->db->quoteName('c.published') . ' = 1')
            ->bind(':projectId', $projectId)
            ->bind(':extension', $extension);

        $this->db->setQuery($query);

        $result = $this->db->loadObject();

        return $result ?: null;
    }

    /**
     * Sucht ein veröffentlichtes Projekt anhand von Kategorie-ID und Alias.
     *
     * Es gibt absichtlich keinen ausschliessenden Sprachfilter.
     *
     * @param int    $categoryId
     * @param string $alias
     *
     * @return object|null
     */
    private function getProjectByAlias(
        int $categoryId,
        string $alias
    ): ?object {
        $query = $this->db->getQuery(true)
            ->select([
                $this->db->quoteName('id'),
                $this->db->quoteName('catid'),
                $this->db->quoteName('alias'),
            ])
            ->from($this->db->quoteName('#__canvasfolio_entries'))
            ->where($this->db->quoteName('catid') . ' = :categoryId')
            ->where($this->db->quoteName('alias') . ' = :alias')
            ->where($this->db->quoteName('state') . ' = 1')
            ->bind(':categoryId', $categoryId)
            ->bind(':alias', $alias);

        $this->db->setQuery($query, 0, 1);

        $result = $this->db->loadObject();

        return $result ?: null;
    }
}
