<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

class FamilyDesigner extends Module
{
    public function __construct()
    {
        $this->name = 'familydesigner';
        $this->tab = 'front_office_features';
        $this->version = '1.3.3';
        $this->author = 'Custom';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Family Designer');
        $this->description = $this->l('Personalizador de productos con familia (padre e hijos)');
    }

    public function install()
    {
        return parent::install()
            && $this->installDb()

            // FRONT
            && $this->registerHook('displayHeader')
            && $this->registerHook('displayProductActions') // <--- AQUÍ (derecha, antes del add-to-cart)
            && $this->registerHook('displayShoppingCartFooter')
            && $this->registerHook('actionCartSave')
            && $this->registerHook('actionValidateOrder')
            && $this->registerHook('displayAdminOrder')

            // Ruta AJAX
            && $this->registerHook('moduleRoutes')

            // ADMIN PRODUCTO
            && $this->registerHook('displayAdminProductsExtra')
            && $this->registerHook('actionProductUpdate')
            && $this->registerHook('actionProductAdd');
    }

    public function uninstall()
    {
        return $this->uninstallDb() && parent::uninstall();
    }

    /* ------------------------- DB ------------------------- */
    private function installDb()
    {
        $sqlFile = dirname(__FILE__) . '/sql/install.sql';
        if (!file_exists($sqlFile)) return true;

        $sql = file_get_contents($sqlFile);
        $sql = str_replace('`ps_', '`' . _DB_PREFIX_, $sql);
        $sql = str_replace(' ps_', ' ' . _DB_PREFIX_, $sql);

        foreach (explode(';', $sql) as $query) {
            $query = trim($query);
            if ($query) {
                if (!Db::getInstance()->execute($query)) return false;
            }
        }
        return true;
    }

    private function uninstallDb()
    {
        $sqlFile = dirname(__FILE__) . '/sql/uninstall.sql';
        if (!file_exists($sqlFile)) return true;

        $sql = file_get_contents($sqlFile);
        $sql = str_replace('`ps_', '`' . _DB_PREFIX_, $sql);
        $sql = str_replace(' ps_', ' ' . _DB_PREFIX_, $sql);

        foreach (explode(';', $sql) as $query) {
            $query = trim($query);
            if ($query) Db::getInstance()->execute($query);
        }
        return true;
    }

    private function getCurrentProductId()
    {
        return (int)Tools::getValue('id_product');
    }

    private function isEnabledForProduct($idProduct)
    {
        if ($idProduct <= 0) return false;
        require_once dirname(__FILE__) . '/classes/FamilyDesignerProducts.php';
        return FamilyDesignerProducts::isEnabledForProduct($idProduct);
    }

    private function getThemeForProduct($idProduct)
    {
        require_once dirname(__FILE__) . '/classes/FamilyDesignerProducts.php';
        return FamilyDesignerProducts::getThemeForProduct($idProduct);
    }

    private function saveProductConfig($idProduct, $enabled, $theme)
    {
        if ($idProduct <= 0) return;

        $enabled = (int)$enabled ? 1 : 0;
        $theme = (string)$theme;
        $theme = preg_replace('/[^a-zA-Z0-9_\-]/', '', $theme);
        if ($theme === '') $theme = 'fantasy01';

        require_once dirname(__FILE__) . '/classes/FamilyDesignerProducts.php';

        if ($enabled) {
            FamilyDesignerProducts::enableForProduct($idProduct, $theme);
        } else {
            FamilyDesignerProducts::disableForProduct($idProduct);
        }
    }

    /* ------------------------- ADMIN PRODUCTO (tu pantalla de módulo) ------------------------- */

    public function hookDisplayAdminProductsExtra($params)
    {
        $idProduct = 0;
        if (isset($params['id_product'])) $idProduct = (int)$params['id_product'];
        if ($idProduct <= 0) $idProduct = (int)Tools::getValue('id_product');

        $enabled = 0;
        $theme = 'fantasy01';
        if ($idProduct > 0) {
            $enabled = $this->isEnabledForProduct($idProduct) ? 1 : 0;
            $t = $this->getThemeForProduct($idProduct);
            if ($t) $theme = $t;
        }

        $html = '';
        $html .= '<div class="panel">';
        $html .= '<h3><i class="icon-magic"></i> '.$this->l('Family Designer').'</h3>';
        $html .= '<p>'.$this->l('Activa el personalizador solo en este producto.').'</p>';

        $html .= '<div class="form-group">';
        $html .= '  <label class="control-label col-lg-3">'.$this->l('Activar personalizador').'</label>';
        $html .= '  <div class="col-lg-9">';
        $html .= '    <span class="switch prestashop-switch fixed-width-lg">';
        $html .= '      <input type="radio" name="fd_enabled" id="fd_enabled_on" value="1" '.($enabled ? 'checked="checked"' : '').'>';
        $html .= '      <label for="fd_enabled_on">'.$this->l('Sí').'</label>';
        $html .= '      <input type="radio" name="fd_enabled" id="fd_enabled_off" value="0" '.(!$enabled ? 'checked="checked"' : '').'>';
        $html .= '      <label for="fd_enabled_off">'.$this->l('No').'</label>';
        $html .= '      <a class="slide-button btn"></a>';
        $html .= '    </span>';
        $html .= '    <p class="help-block">'.$this->l('Si está en NO, el personalizador no aparecerá en la ficha del producto en la tienda.').'</p>';
        $html .= '  </div>';
        $html .= '</div>';

        $html .= '<div class="form-group">';
        $html .= '  <label class="control-label col-lg-3">'.$this->l('Tema').'</label>';
        $html .= '  <div class="col-lg-9">';
        $html .= '    <input type="text" class="form-control fixed-width-xl" name="fd_theme" value="'.htmlspecialchars($theme, ENT_QUOTES, 'UTF-8').'">';
        $html .= '    <p class="help-block">'.$this->l('Nombre de la carpeta dentro de modules/familydesigner/assets/themes (ej: fantasy01).').'</p>';
        $html .= '  </div>';
        $html .= '</div>';

        $html .= '</div>';
        return $html;
    }

    public function hookActionProductUpdate($params) { $this->saveFromLegacyProductPost($params); }
    public function hookActionProductAdd($params) { $this->saveFromLegacyProductPost($params); }

    private function saveFromLegacyProductPost($params)
    {
        $idProduct = 0;
        if (isset($params['id_product'])) $idProduct = (int)$params['id_product'];
        if ($idProduct <= 0) $idProduct = (int)Tools::getValue('id_product');
        if ($idProduct <= 0) return;

        if (!Tools::isSubmit('fd_enabled') && !Tools::isSubmit('fd_theme')) return;

        $enabled = (int)Tools::getValue('fd_enabled', 0);
        $theme = (string)Tools::getValue('fd_theme', 'fantasy01');
        $this->saveProductConfig($idProduct, $enabled, $theme);
    }

    /* ------------------------- FRONT ------------------------- */

    public function hookDisplayHeader()
    {
        if ($this->context->controller->php_self !== 'product') return;

        $idProduct = $this->getCurrentProductId();
        if (!$this->isEnabledForProduct($idProduct)) return;

        $this->context->controller->registerStylesheet(
            'familydesigner-css',
            'modules/' . $this->name . '/views/css/familydesigner.css',
            ['media' => 'all', 'priority' => 150]
        );

        $this->context->controller->registerJavascript(
            'familydesigner-js',
            'modules/' . $this->name . '/views/js/familydesigner.js',
            ['position' => 'bottom', 'priority' => 150]
        );
    }

    // ESTE ES EL NUEVO PUNTO DE INYECCIÓN (derecha, antes del add-to-cart)
    public function hookDisplayProductActions($params)
    {
        $idProduct = $this->getCurrentProductId();
        if (!$this->isEnabledForProduct($idProduct)) return '';

        $theme = $this->getThemeForProduct($idProduct);

        // Recuperar config guardada del carrito actual (si existe)
        $savedConfig = '';
        $idCart = (int)$this->context->cart->id;
        if ($idCart > 0) {
            require_once dirname(__FILE__) . '/classes/FamilyDesignerStorage.php';
            $savedConfig = FamilyDesignerStorage::getCartConfig($idCart);
            if (!$savedConfig) $savedConfig = '';
        }

        $this->context->smarty->assign([
            'fd_theme' => $theme,
            'fd_save_url' => $this->context->link->getModuleLink($this->name, 'save', [], true),
            'fd_saved_config' => $savedConfig,
        ]);

        return $this->display(__FILE__, 'views/templates/hook/product.tpl');
    }

    /**
     * hookActionCartSave - vaciado intencionalmente.
     * En PS 1.7 el add-to-cart es AJAX y no envía campos ocultos custom.
     * La config se guarda via el controller AJAX (controllers/front/save.php).
     */
    public function hookActionCartSave()
    {
        // No-op: la config se guarda via AJAX antes de añadir al carrito
    }

    public function hookActionValidateOrder($params)
    {
        $order = $params['order'];
        $cart  = $params['cart'];

        require_once dirname(__FILE__) . '/classes/FamilyDesignerStorage.php';
        $config = FamilyDesignerStorage::getCartConfig($cart->id);
        if (!$config) return;

        require_once dirname(__FILE__) . '/classes/FamilyDesignerRendererGD.php';
        FamilyDesignerRendererGD::renderFinal($order->id, $config);
    }

    public function hookDisplayAdminOrder($params)
    {
        $idOrder = (int)Tools::getValue('id_order');
        $path = _PS_IMG_DIR_ . 'familydesigner/orders/' . $idOrder . '/final.png';
        if (!file_exists($path)) return '';

        $this->context->smarty->assign([
            'fd_image' => __PS_BASE_URI__ . 'img/familydesigner/orders/' . $idOrder . '/final.png'
        ]);

        return $this->display(__FILE__, 'views/templates/admin/order.tpl');
    }

    public function hookDisplayShoppingCartFooter($params)
    {
        $idCart = (int)$this->context->cart->id;
        if ($idCart <= 0) return '';

        $pathFs = _PS_IMG_DIR_ . 'familydesigner/cart/' . $idCart . '/preview.png';
        if (!file_exists($pathFs)) return '';

        $this->context->smarty->assign([
            'fd_preview_image' => __PS_BASE_URI__ . 'img/familydesigner/cart/' . $idCart . '/preview.png'
        ]);

        return $this->display(__FILE__, 'views/templates/hook/cart_preview.tpl');
    }

    public function hookModuleRoutes($params)
    {
        return [
            'module-familydesigner-save' => [
                'controller' => 'save',
                'rule' => 'familydesigner/save',
                'keywords' => [],
                'params' => [
                    'fc' => 'module',
                    'module' => $this->name,
                ],
            ],
        ];
    }
}
