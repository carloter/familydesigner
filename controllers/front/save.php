<?php

class FamilyDesignerSaveModuleFrontController extends ModuleFrontController
{
    public function initContent()
    {
        // No llamar a parent::initContent() — solo necesitamos responder JSON
        header('Content-Type: application/json; charset=utf-8');

        // PS 1.7 no crea carrito hasta que se añade algo; crearlo lazy
        if (!$this->context->cart || (int)$this->context->cart->id <= 0) {
            $this->context->cart = new Cart();
            $this->context->cart->id_lang = (int)$this->context->language->id;
            $this->context->cart->id_currency = (int)$this->context->currency->id;
            if ($this->context->customer && $this->context->customer->id) {
                $this->context->cart->id_customer = (int)$this->context->customer->id;
                $this->context->cart->id_address_delivery = (int)Address::getFirstCustomerAddressId($this->context->customer->id);
                $this->context->cart->id_address_invoice = $this->context->cart->id_address_delivery;
            }
            $this->context->cart->add();
            $this->context->cookie->id_cart = (int)$this->context->cart->id;
            $this->context->cookie->write();
        }

        $config = Tools::getValue('config');
        if (!$config) {
            die(json_encode(['ok' => false, 'error' => 'no_config']));
        }

        require_once dirname(__FILE__) . '/../../classes/FamilyDesignerStorage.php';
        FamilyDesignerStorage::saveCartConfig((int)$this->context->cart->id, $config);

        require_once dirname(__FILE__) . '/../../classes/FamilyDesignerRendererGD.php';
        FamilyDesignerRendererGD::renderPreview((int)$this->context->cart->id, $config);

        die(json_encode(['ok' => true]));
    }
}
