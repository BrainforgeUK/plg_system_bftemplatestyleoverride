<?php
/**
 * @package   Template style override plugin by Brainforge
 * @author    https://www.brainforge.co.uk
 * @copyright (C) 2020-2026 Jonathan Brain. All rights reserved.
 * @license   GNU/GPLv3 http://www.gnu.org/licenses/gpl-3.0.html
 */

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseInterface;

defined('_JEXEC') or die('Restricted access');

class plgSystemBftemplatestyleoverride extends CMSPlugin
{
	protected $autoloadLanguage = true;

	const TEMPLATESTYLEOVERIDESTATE = "Bftemplatestyleoverride.template.";

	/*
	 */
	public function __construct(&$subject, $config) {
		parent::__construct($subject, $config);
	}

	/*
	 */
	public function onAfterRoute() {
		$app = Factory::getApplication();
		switch($app->getName())
		{
			case 'administrator':
				$client_id = 1;
				break;
			case 'site':
				$client_id = 0;
				break;
			default:
				return;
		}

		if (!isset($_COOKIE['bftemplatestyleoverride_' . $client_id]))
		{
			$app->setUserState(self::TEMPLATESTYLEOVERIDESTATE . $client_id, null);

			setcookie('bftemplatestyleoverride_' . $client_id, "1", 0, '/');
		}

		$tid = null;
		$talias = $app->input->getCmd($this->params->get('paramname', 'bftemplatestyleid'), null);
		if (!empty($talias))
		{
			$stylealiases = $this->params->get('stylealiases');
			if (!empty($stylealiases))
			{
				foreach($stylealiases as $stylealias)
				{
					if ($stylealias->paramvalue == $talias)
					{
						$tid = $stylealias->styleid;
						if (empty($tid))
						{
							$app->setUserState(self::TEMPLATESTYLEOVERIDESTATE . $client_id, $tid);
							return;
						}
						break;
					}
				}
			}

			if (empty($tid))
			{
				$app->enqueueMessage(Text::_('PLG_SYSTEM_BFTEMPLATESTYLEOVERRIDE_STYLENOTAVAILABLE'), 'error');
			}
		}

		if (empty($tid))
		{
			$tid = $app->getUserState(self::TEMPLATESTYLEOVERIDESTATE . $client_id, null);
			if (empty($tid)) return;
		}
		else
		{
			$app->setUserState(self::TEMPLATESTYLEOVERIDESTATE . $client_id, $tid);
		}

		// Load style
		$db = Factory::getContainer()->get(DatabaseInterface::class);
		$query = $db->getQuery(true)
			->select('s.id, s.home, s.template, s.params AS styleParams, e.manifest_cache, e.params')
			->from('#__template_styles as s')
			->where('s.client_id = ' . $client_id)
			->where('e.enabled = 1')
			->where('s.id = ' . $tid)
			->join('LEFT', '#__extensions as e ' .
				'ON e.element=s.template ' .
				'AND e.type=' . $db->quote('template') . ' ' .
				'AND e.client_id=s.client_id');

		$db->setQuery($query);
		$selectedTemplate = $db->loadObject();
		if (empty($selectedTemplate)) return;

		if (!is_object($selectedTemplate->manifest_cache))
		{
			$selectedTemplate->manifest_cache = json_decode($selectedTemplate->manifest_cache);
		}

		$template = new \stdClass();
		$template->template = $selectedTemplate->template;
		$template->inheritable = $selectedTemplate->manifest_cache->inheritable;
		$template->parent = $selectedTemplate->manifest_cache->parent;
		if (empty($selectedTemplate->styleParams))
		{
			$template->params = json_decode($selectedTemplate->params);
		}
		else
		{
			$template->params = json_decode($selectedTemplate->styleParams);
		}

		$app->setTemplate($template);
	}
}
