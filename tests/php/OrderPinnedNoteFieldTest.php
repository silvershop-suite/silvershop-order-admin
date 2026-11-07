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

    public function testEmptyWhenNothingPinned(): void
    {
        $order = $this->makeOrder();
        // An unpinned log must not surface here.
        $this->log($order, 'Not pinned', false);

        $field = OrderPinnedNoteField::create('Pinned', $order);
        $this->assertFalse($field->getHasPinned());
        $this->assertCount(0, $field->getPinnedNotes());
    }

    public function testListsPinnedNotesNewestFirst(): void
    {
        $order = $this->makeOrder();
        $this->log($order, 'Older pinned', true);
        $this->log($order, 'Newer pinned', true);
        $this->log($order, 'Unpinned', false);

        $field = OrderPinnedNoteField::create('Pinned', $order);
        $notes = $field->getPinnedNotes();

        $this->assertTrue($field->getHasPinned());
        $this->assertCount(2, $notes, 'Only the pinned entries are listed.');
        $this->assertSame('Newer pinned', (string) $notes->first()->Text, 'Newest pinned first.');

        $html = (string) $field->Field();
        $this->assertStringContainsString('Newer pinned', $html);
        $this->assertStringContainsString('Older pinned', $html);
        $this->assertStringNotContainsString('Unpinned', $html);
    }

    public function testGlyphReflectsVisibility(): void
    {
        $order = $this->makeOrder();
        $customer = $this->log($order, 'Visible pin', true);
        $customer->VisibleToCustomer = true;
        $customer->write();

        $note = OrderPinnedNoteField::create('Pinned', $order)->getPinnedNotes()->first();
        $this->assertSame('eye', $note->Glyph, 'A customer-visible pinned note uses the eye glyph.');
        $this->assertTrue((bool) $note->VisibleToCustomer);
    }

    private function log(Order $order, string $note, bool $pinned): OrderStatusLog
    {
        $log = OrderStatusLog::create();
        $log->OrderID = $order->ID;
        $log->Title = 'Pinned internal note';
        $log->Note = $note;
        $log->Pinned = $pinned;
        $log->write();

        return $log;
    }

    private function makeOrder(): Order
    {
        $order = Order::create();
        $order->Status = 'Processing';
        $order->write();

        return $order;
    }
}
