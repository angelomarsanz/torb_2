<?php

namespace Modules\Gateway\Entities;

use Nwidart\Modules\Exceptions\ModuleNotFoundException;
use Nwidart\Modules\Facades\Module;

class GatewayModule extends Module
{
    private $nameOnly = false;
    private $enabledOnly = false;



    /**
     * Sets enabledOnly attribute
     *
     * @return this
     */
    public function setEnabledOnly($enabled = true)
    {
        $this->enabledOnly = $enabled;
        return $this;
    }


    /**
     * Sets nameOnly attribute
     *
     * @return this
     */
    public function setNameOnly($name = true)
    {
        $this->nameOnly = $name;
        return $this;
    }


    /**
     * Returns all the payment gateways based on conditions
     *
     * @return Array
     */
    public function paymentGateways()
    {
        $addons = $this->enabledOnly ? parent::allEnabled() : parent::all();
        $gateways = array();

        foreach ($addons as $addon) {
            if ($addon->get('gateway')) {
                if (!$this->nameOnly) {
                    $gateways[] = $addon;
                    continue;
                }
                // INICIO PLUGIN REDA: un módulo activo sin fila en `gateways` ya no rompe el checkout completo.
                $gatewayName = Gateway::where('alias', $addon->getLowerName())->first('name')?->name;
                if ($gatewayName !== null) {
                    $gateways[] = $gatewayName;
                }
                // FIN PLUGIN REDA
            }
        }
        return $gateways;
    }

    // INICIO PLUGIN REDA
    /**
     * Indica si un gateway es de confirmación manual (pago fuera de línea con aprobación administrativa).
     * La única fuente de verdad es la bandera `"offline": true` del module.json del addon.
     *
     * @param string|null $alias Alias del gateway (nombre del módulo en minúsculas)
     * @return bool
     */
    public function isOffline($alias): bool
    {
        if (!is_string($alias) || trim($alias) === '') {
            return false;
        }

        try {
            return (bool) GatewayModule::findOrFail($alias)->get('offline');
        } catch (\Throwable $e) {
            return false;
        }
    }
    // FIN PLUGIN REDA

    /**
     * Returns all offline the payment gateways based on conditions
     *
     * @return Array
     */
    public function offlinePaymentGateways(): array
    {
        $addons = $this->enabledOnly ? parent::allEnabled() : parent::all();
        $gateways = array();

        foreach ($addons as $addon) {
            if ($addon->get('offline')) {
                $gateways[] = $this->nameOnly ? $addon->getName() : $addon;
            }
        }
        return $gateways;
    }


    /**
     * Returns all the payable payment gateways
     *
     * @return Array
     */
    public function payableGateways()
    {
        $modules = $this->setNameOnly()->setEnabledOnly()->paymentGateways();
        $gateways = Gateway::active()->get();

        $payableGateways = array();

        foreach ($gateways as $gateway) {
            if (in_array($gateway->name, $modules)) {
                $payableGateways[] = $gateway;
            };
        }
        return $payableGateways;
    }

    /**
     * Returns all offline the payable payment gateways
     *
     * @return Array
     */
    public function offlinePayableGateways(): array
    {
        $modules = $this->setNameOnly()->setEnabledOnly()->offlinePaymentGateways();
        $gateways = Gateway::active()->get();

        $payableGateways = array();

        foreach ($gateways as $gateway) {
            if (in_array($gateway->name, $modules)) {
                $payableGateways[] = $gateway;
            };
        }

        return $payableGateways;
    }



    public function findModule($name)
    {
        $module = GatewayModule::findOrFail($name);
        if ($module->get('gateway')) {
            return $module;
        }
        throw new ModuleNotFoundException(__(':name payment gateway module not found.', ['name' => ucfirst($name)]));
    }
}
