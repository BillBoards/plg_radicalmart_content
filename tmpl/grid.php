<?php
/*
 * @package   RadicalMart - Related for Content
 * @copyright Copyright (c) 2024 Fictionlabs. All rights reserved.
 * @license   GNU/GPL license: http://www.gnu.org/copyleft/gpl.html
 */

defined('_JEXEC') or die;

use Joomla\CMS\Layout\LayoutHelper;
require_once JPATH_THEMES.'/uikit/html/functions.php'; ?>

<?php if (!empty($products)): ?>
	<div class="products items uk-grid-small uk-child-width-1-2@s uk-child-width-1-3@m uk-child-width-1-4@l" uk-grid uk-height-match="target:.item > .height" uk-scrollspy="target:>div; cls:uk-animation-fade; delay:200">
		<?php foreach ($products as $product) {
			echo '<div data-product="'.$product->id.'">' . LayoutHelper::render('components.radicalmart.products.item.grid', ['product' => $product, 'mode' => $mode]) . '</div>';
		} ?>
    </div>
<?php endif; ?>