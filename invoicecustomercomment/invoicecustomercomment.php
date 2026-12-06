<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

class InvoiceCustomerComment extends Module
{
    private const KEY = 'INVOICE_CUSTOMER_COMMENT_ENABLED';
    private const HOOK = 'displayPDFInvoice';

    public function __construct()
    {
        $this->name = 'invoicecustomercomment';
        $this->tab = 'billing_invoicing';
        $this->version = '1.0.2';
        $this->author = 'Hervé D';
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '9.0.0', 'max' => _PS_VERSION_];
        parent::__construct();
        $this->displayName = 'Message client sur la facture';
        $this->description = 'Affiche le commentaire de commande sur les factures PDF dès leur émission.';
    }

    public function install()
    {
        if (!parent::install()) {
            return false;
        }
        if ($this->registerHook(self::HOOK) && $this->positionBeforeBanner()) {
            return true;
        }
        parent::uninstall();

        return false;
    }

    public function uninstall()
    {
        return parent::uninstall() && Configuration::deleteByName(self::KEY);
    }

    private function positionBeforeBanner(): bool
    {
        $bannerId = (int) Module::getModuleIdByName('om_invoicebanner');
        if (!$bannerId) {
            return true;
        }

        $hookId = (int) Hook::getIdByName(self::HOOK);
        $context = Shop::getContext();
        $contextId = Shop::getContextShopID() ?: Shop::getContextShopGroupID();
        try {
            foreach (Shop::getContextListShopID() as $shopId) {
                $rows = Db::getInstance()->executeS(
                    'SELECT id_module, position FROM `' . _DB_PREFIX_ . 'hook_module`'
                    . ' WHERE id_hook = ' . $hookId . ' AND id_shop = ' . (int) $shopId
                    . ' AND id_module IN (' . (int) $this->id . ', ' . $bannerId . ')'
                );
                if ($rows === false) {
                    return false;
                }
                $positions = array_column($rows, 'position', 'id_module');
                if (!isset($positions[$bannerId], $positions[$this->id])
                    || (int) $positions[$this->id] < (int) $positions[$bannerId]
                ) {
                    continue;
                }

                Shop::setContext(Shop::CONTEXT_SHOP, (int) $shopId);
                if (!$this->updatePosition($hookId, false, (int) $positions[$bannerId])) {
                    return false;
                }
            }
        } finally {
            Shop::setContext($context, $contextId);
        }

        return true;
    }

    public function getContent()
    {
        $token = hash_hmac('sha256', self::KEY . ':' . (int) $this->context->employee->id, _COOKIE_KEY_);
        $feedback = '';
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['save_invoice_customer_comment'])) {
            $provided = $_POST['invoice_customer_comment_token'] ?? null;
            $value = $_POST['invoice_customer_comment_enabled'] ?? null;
            if (!is_string($provided) || !hash_equals($token, $provided)) {
                $feedback = $this->displayError('La session a expiré. Rechargez la page.');
            } elseif (!in_array($value, ['0', '1'], true)
                || ($value === '1' && !$this->positionBeforeBanner())
                || !Configuration::updateValue(self::KEY, (int) $value)
            ) {
                $feedback = $this->displayError('Impossible d’enregistrer le réglage.');
            } else {
                $feedback = $this->displayConfirmation('Réglage enregistré.');
            }
        }

        $enabled = (bool) Configuration::get(self::KEY);
        $action = $this->context->link->getAdminLink('AdminModules', true, [], ['configure' => $this->name]);

        return $feedback . '<form class="panel" method="post" action="' . Tools::safeOutput($action) . '">
            <h3>Message client sur la facture</h3>
            <input type="hidden" name="invoice_customer_comment_token" value="' . $token . '">
            <div class="form-group">
                <label for="invoice_customer_comment_enabled">Afficher le commentaire client</label>
                <select id="invoice_customer_comment_enabled" name="invoice_customer_comment_enabled" class="form-control fixed-width-lg">
                    <option value="0"' . ($enabled ? '' : ' selected') . '>Non</option>
                    <option value="1"' . ($enabled ? ' selected' : '') . '>Oui</option>
                </select>
            </div>
            <button class="btn btn-primary" type="submit" name="save_invoice_customer_comment" value="1">Enregistrer</button>
        </form>';
    }

    public function hookDisplayPDFInvoice(array $params): string
    {
        $invoice = $params['object'] ?? null;
        if (!$invoice instanceof OrderInvoice) {
            return '';
        }

        $order = new Order((int) $invoice->id_order);
        if (!Validate::isLoadedObject($order)
            || !Configuration::get(self::KEY, null, null, (int) $order->id_shop)
        ) {
            return '';
        }

        foreach (Message::getMessagesByOrderId((int) $order->id) ?: [] as $message) {
            if ((int) $message['id_customer'] !== (int) $order->id_customer
                || (int) $message['id_employee'] !== 0
                || (int) $message['private'] !== 0
                || (int) $message['id_cart'] !== (int) $order->id_cart
            ) {
                continue;
            }

            $text = trim((string) $message['message']);
            if ($text !== '') {
                return '<p>message client: ' . nl2br(htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false) . '</p>';
            }
        }

        return '';
    }
}
