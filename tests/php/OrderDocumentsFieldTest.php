<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Tests;

use SilverShop\Model\Order;
use SilverShop\OrderAdmin\Form\OrderDocumentsField;
use SilverStripe\Dev\SapphireTest;

class OrderDocumentsFieldTest extends SapphireTest
{
    protected $usesDatabase = true;

    public function testEmptyStateWithoutDocumentModules(): void
    {
        // invoicing / shipping-labels are optional and absent here, so the order has no documents and the
        // panel degrades gracefully to its empty state.
        $order = $this->makeOrder();
        $field = OrderDocumentsField::create('Documents', $order);

        $this->assertFalse($field->getHasDocuments());
        $this->assertCount(0, $field->getDocuments());

        $html = (string) $field->Field();
        $this->assertStringContainsString('Documents', $html);
        $this->assertStringContainsString('No documents yet', $html);
    }

    private function makeOrder(): Order
    {
        $order = Order::create();
        $order->Status = 'Processing';
        $order->write();

        return $order;
    }
}
