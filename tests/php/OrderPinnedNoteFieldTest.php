<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Tests;

use SilverShop\Model\Order;
use SilverShop\Model\OrderStatusLog;
use SilverShop\OrderAdmin\Form\OrderPinnedNoteField;
use SilverStripe\Dev\SapphireTest;

class OrderPinnedNoteFieldTest extends SapphireTest
{
    protected $usesDatabase = true;

    public function testRendersTheSingleNote(): void
    {
        $log = $this->log('Hold until the 20th', 'Important note', false);
        $field = OrderPinnedNoteField::create('Pinned', $log);

        $this->assertSame('Important note', $field->getNoteTitle());
        $this->assertSame('Hold until the 20th', $field->getText());
        $this->assertTrue($field->getHasText());

        $html = (string) $field->Field();
        $this->assertStringContainsString('Hold until the 20th', $html);
        $this->assertStringContainsString('Important note', $html);
    }

    public function testGlyphReflectsVisibility(): void
    {
        $private = OrderPinnedNoteField::create('P', $this->log('x', 'n', false));
        $this->assertSame('lock', $private->getGlyph());
        $this->assertFalse($private->getVisibleToCustomer());

        $customer = OrderPinnedNoteField::create('P', $this->log('x', 'n', true));
        $this->assertSame('eye', $customer->getGlyph());
        $this->assertTrue($customer->getVisibleToCustomer());
    }

    private function log(string $note, string $title, bool $visible): OrderStatusLog
    {
        $order = Order::create();
        $order->Status = 'Processing';
        $order->write();

        $log = OrderStatusLog::create();
        $log->OrderID = $order->ID;
        $log->Title = $title;
        $log->Note = $note;
        $log->Pinned = true;
        $log->VisibleToCustomer = $visible;
        $log->write();

        return $log;
    }
}
