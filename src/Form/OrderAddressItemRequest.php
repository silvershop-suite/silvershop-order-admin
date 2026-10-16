<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Form;

use SilverShop\HasOneField\HasOneButtonField;
use SilverShop\Model\Address;
use SilverShop\Model\Order;
use SilverShop\OrderAdmin\Service\AddressCloneService;
use SilverStripe\Forms\GridField\GridFieldDetailForm_ItemRequest;

/**
 * Item-request used by the order edit form's address {@link HasOneButtonField}s so that editing a placed
 * order's address performs clone-on-write (decision Q6): the submitted values are routed through
 * {@link AddressCloneService}, which snapshots a shared / member-default record into a fresh, order-owned
 * Address instead of mutating it. Carts and already-order-private addresses are still edited in place.
 *
 * Only the persistence step is overridden; validation, permissions and the rest of the detail-form flow
 * (including lekoala/cms-actions' decoration) are inherited unchanged.
 */
class OrderAddressItemRequest extends GridFieldDetailForm_ItemRequest
{
    /**
     * @param array<string, mixed> $data
     * @return Address
     */
    protected function saveFormIntoRecord($data, $form)
    {
        $gridField = $this->gridField;

        if ($gridField instanceof HasOneButtonField) {
            $order = $gridField->getParent();
            $relation = $gridField->getRelation();

            if (
                $order instanceof Order
                && $order->isInDB()
                && in_array($relation, AddressCloneService::RELATIONS, true)
            ) {
                $service = AddressCloneService::create();

                $values = [];
                foreach ($service->addressFields() as $field) {
                    if (array_key_exists($field, $data)) {
                        $values[$field] = $data[$field];
                    }
                }

                $address = $service->applyEdit($order, $relation, $values);
                // Point the rest of doSave() (success message, redirect) at the record we actually saved.
                $this->record = $address;

                return $address;
            }
        }

        /** @var Address $record */
        $record = parent::saveFormIntoRecord($data, $form);

        return $record;
    }
}
