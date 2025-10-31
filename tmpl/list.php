<?php
/*
 * @package   RadicalMart - Related for Content
 * @copyright Copyright (c) 2024 Fictionlabs. All rights reserved.
 * @license   GNU/GPL license: http://www.gnu.org/copyleft/gpl.html
 */

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper; ?>

<?php if (!empty($products)): ?>
    <div class="h3"><?php echo Text::_('PLG_CONTENT_RADICALMARTRELATED_RELATED_PRODUCTS'); ?></div>

    <div class="radicalmart-products-list">
		<?php foreach ($products as $product)
		{
			echo '<div class="mb-3">' . LayoutHelper::render('components.radicalmart.products.item.list', ['product' => $product, 'mode' => $mode]) . '</div>';
		} ?>
    </div>
<?php endif; ?>