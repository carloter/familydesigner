<?php

class FamilyDesignerStorage
{
    public static function saveCartConfig($idCart, $config)
    {
        if (!$idCart || !$config) {
            return;
        }

        $db = Db::getInstance();

        $db->execute(
            'REPLACE INTO `'._DB_PREFIX_.'familydesigner_cart`
             (id_cart, config_json, date_upd)
             VALUES (
                '.(int)$idCart.',
                "'.pSQL($config, true).'",
                NOW()
             )'
        );
    }

    public static function getCartConfig($idCart)
    {
        if (!$idCart) {
            return null;
        }

        $db = Db::getInstance();

        return $db->getValue(
            'SELECT config_json
             FROM `'._DB_PREFIX_.'familydesigner_cart`
             WHERE id_cart = '.(int)$idCart
        );
    }
}
