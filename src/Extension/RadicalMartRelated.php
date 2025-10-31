<?php
/*
 * @package   RadicalMart - Related for Content
 * @copyright Copyright (c) 2024 Fictionlabs. All rights reserved.
 * @license   GNU/GPL license: http://www.gnu.org/copyleft/gpl.html
 */

namespace Joomla\Plugin\Content\RadicalMartRelated\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Event\Event;
use Joomla\Event\SubscriberInterface;
use Joomla\Registry\Registry;

class RadicalMartRelated extends CMSPlugin implements SubscriberInterface
{
	/**
	 * Load the language file on instantiation.
	 */
	protected $autoloadLanguage = true;

	/**
	 * Loads the application object.
	 */
	protected $app = null;

	/**
	 * Loads the database object.
	 */
	protected $db = null;

	/**
	 * Returns an array of events this subscriber will listen to.
	 */
	public static function getSubscribedEvents(): array
	{
		return [
			'onContentPrepareForm' => 'onContentPrepareForm',
			'onContentAfterTitle'  => 'onContentAfterTitle',
			'onContentBeforeDisplay' => 'onContentBeforeDisplay',
			'onContentAfterDisplay'  => 'onContentAfterDisplay',
		];
	}

	/**
	 * Add form override.
	 */
	public function onContentPrepareForm(Event $event)
	{
		/** @var Form $form */
		$form = $event->getArgument(0);
		$data = $event->getArgument(1);

		$formName = $form->getName();

		if (!Factory::getApplication()->isClient('administrator'))
		{
			return;
		}

		// Теперь работаем с com_content
		if ($formName === 'com_content.article')
		{
			// Получаем ID категории статьи
			$catid = 0;
			if (is_array($data)) {
				$catid = isset($data['catid']) ? (int) $data['catid'] : 0;
			} elseif (is_object($data)) {
				$catid = isset($data->catid) ? (int) $data->catid : 0;
			}

			// Получаем разрешенные категории из настроек плагина
			$allowedCategories = (array) $this->params->get('allowed_categories', []);

			// Если указаны разрешенные категории и текущая категория не в списке - не загружаем поле
			if (!empty($allowedCategories) && !in_array($catid, $allowedCategories)) {
				return;
			}

			Form::addFormPath(JPATH_PLUGINS . '/content/radicalmartrelated/forms');
			$form->loadFile('related_content', false);
			
			// Подгружаем языковые константы
			$lang = Factory::getApplication()->getLanguage();
			$lang->load('plg_content_radicalmartrelated', JPATH_ADMINISTRATOR);
		}
	}

	/**
	 * The display event.
	 */
	public function onContentAfterTitle(Event $event)
	{
		$context = $event->getArgument(0);
		$item    = $event->getArgument(1);
		$params  = $event->getArgument(2);
		$result  = $event->getArgument('result', []);

		$result[] = $this->display($context, $item, $params, 1);

		$event->setArgument('result', $result);
	}

	/**
	 * The display event.
	 */
	public function onContentBeforeDisplay(Event $event)
	{
		$context = $event->getArgument(0);
		$item    = $event->getArgument(1);
		$params  = $event->getArgument(2);
		$result  = $event->getArgument('result', []);

		$result[] = $this->display($context, $item, $params, 2);

		$event->setArgument('result', $result);
	}

	/**
	 * The display event.
	 */
	public function onContentAfterDisplay(Event $event)
	{
		$context = $event->getArgument(0);
		$item    = $event->getArgument(1);
		$params  = $event->getArgument(2);
		$result  = $event->getArgument('result', []);

		$result[] = $this->display($context, $item, $params, 3);

		$event->setArgument('result', $result);
	}

	/**
	 * Performs the display event.
	 */
	private function display($context, $item, $params, $displayType)
	{
		// Работаем только с com_content на фронтенде
		if (!Factory::getApplication()->isClient('site') || $context !== 'com_content.article')
		{
			return '';
		}

		// Получаем параметры из статьи
		$articleParams = new Registry($item->attribs);
		
		if (!$articleParams->get('radicalmart_related_enable'))
		{
			return '';
		}

		$relatedProducts = $articleParams->get('radicalmart_related_products', []);
		
		if (empty($relatedProducts))
		{
			return '';
		}

		// Получаем ID товаров
		$productIds = [];
		foreach ($relatedProducts as $product) {
			if (isset($product->id)) {
				$productIds[] = (int) $product->id;
			}
		}
		
		// Получаем товары через модель RadicalMart
		$products = $this->getRadicalMartProducts($productIds);
		
		if (empty($products))
		{
			return '';
		}

		// Получаем выбранный шаблон из настроек плагина
		$layout = $this->params->get('layout', 'grid');
		
		// Рендерим шаблон
		$path = PluginHelper::getLayoutPath('content', 'radicalmartrelated', $layout);
		
		// Получаем режим работы RadicalMart
		$mode = 'shop';
		if (ComponentHelper::isEnabled('com_radicalmart'))
		{
			$componentParams = ComponentHelper::getParams('com_radicalmart');
			$mode = $componentParams->get('mode', 'shop');
		}
		
		ob_start();
		include $path;
		return ob_get_clean();
	}

	/**
	 * Get RadicalMart products by IDs
	 */
	private function getRadicalMartProducts($productIds)
	{
		if (empty($productIds))
		{
			return [];
		}

		// Проверяем, установлен ли RadicalMart
		if (!ComponentHelper::isEnabled('com_radicalmart'))
		{
			return [];
		}

		// Используем модель RadicalMart для получения товаров
		$model = Factory::getApplication()->bootComponent('com_radicalmart')
			->getMVCFactory()
			->createModel('Products', 'Site', ['ignore_request' => true]);
		
		if (!$model)
		{
			return [];
		}

		$model->setState('filter.item_id', $productIds);
		$model->setState('filter.published', 1);
		$model->setState('list.limit', count($productIds));

		return $model->getItems();
	}
}