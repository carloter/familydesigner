<?php

class FamilyDesignerProducts
{
    public static function isEnabledForProduct($idProduct)
    {
        if (!$idProduct) return false;

        $val = Db::getInstance()->getValue(
            'SELECT active
             FROM `'._DB_PREFIX_.'familydesigner_product`
             WHERE id_product = '.(int)$idProduct.'
             LIMIT 1'
        );

        return (int)$val === 1;
    }

    public static function getThemeForProduct($idProduct)
    {
        if (!$idProduct) return 'fantasy01';

        $theme = Db::getInstance()->getValue(
            'SELECT theme
             FROM `'._DB_PREFIX_.'familydesigner_product`
             WHERE id_product = '.(int)$idProduct.'
             LIMIT 1'
        );

        return $theme ? (string)$theme : 'fantasy01';
    }

    public static function enableForProduct($idProduct, $theme = 'fantasy01')
    {
        $theme = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)$theme);
        if ($theme === '') $theme = 'fantasy01';

        Db::getInstance()->execute(
            'REPLACE INTO `'._DB_PREFIX_.'familydesigner_product`
             (id_product, theme, active, date_upd)
             VALUES ('.(int)$idProduct.', "'.pSQL($theme).'", 1, NOW())'
        );
    }

    public static function disableForProduct($idProduct)
    {
        Db::getInstance()->execute(
            'DELETE FROM `'._DB_PREFIX_.'familydesigner_product`
             WHERE id_product = '.(int)$idProduct
        );
    }
}