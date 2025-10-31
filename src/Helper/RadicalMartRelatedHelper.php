public static function displayRelatedProducts($item)
{
    // ... предыдущий код ...

    // Получаем режим работы RadicalMart
    $mode = 'shop';
    if (ComponentHelper::isEnabled('com_radicalmart'))
    {
        $componentParams = ComponentHelper::getParams('com_radicalmart');
        $mode = $componentParams->get('mode', 'shop');
    }

    // Подключаем соответствующий шаблон из плагина
    $layoutPath = PluginHelper::getLayoutPath('content', 'radicalmartrelated', $layoutType);
    
    if (!file_exists($layoutPath)) {
        return '';
    }

    // Передаем переменные в шаблон
    ob_start();
    include $layoutPath;
    return ob_get_clean();
}