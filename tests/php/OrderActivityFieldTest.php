<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Tests;

use SilverShop\Model\Order;
use SilverShop\Model\OrderStatusLog;
use SilverShop\OrderAdmin\Form\OrderActivityField;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Security\Member;

class OrderActivityFieldTest extends SapphireTest
{
    protected $usesDatabase = true;

    public function testEmptyState(): void
    {
        $order = $this->makeOrder();
        $field = OrderActivityField::create('Activity', $order);

        $this->assertFalse($field->getHasEvents());
        $this->assertCount(0, $field->getEvents());

        $html = (string) $field->Field();
        $this->assertStringContainsString('No activity yet', $html);
    }

    public function testListsEventsPinnedFirst(): void
    {
        $order = $this->makeOrder();
        $older = $this->log($order, 'First note');
        $newer = $this->log($order, 'Second note');

        // Pin the OLDER one: it must still come first despite being the older entry.
        $older->Pinned = true;
        $older->write();

        $field = OrderActivityField::create('Activity', $order);
        $events = $field->getEvents();

        $this->assertCount(2, $events);
        $this->assertSame((int) $older->ID, (int) $events->first()->ID, 'The pinned entry sorts first.');
        $this->assertTrue((bool) $events->first()->Pinned);
    }

    public function testCustomerVisibleEventIsTonedAndBadged(): void
    {
        $order = $this->makeOrder();
        $log = $this->log($order, 'Visible note');
        $log->VisibleToCustomer = true;
        $log->write();

        $event = OrderActivityField::create('Activity', $order)->getEvents()->first();
        $this->assertSame('info', $event->Tone, 'A customer-visible note uses the info tone.');
        $this->assertSame('eye', $event->Glyph);
        $this->assertTrue((bool) $event->VisibleToCustomer);
    }

    public function testComposerAndPinShownForManager(): void
    {
        $this->logInWithPermission('SHOP_MANAGE_ORDERS');
        $order = $this->makeOrder();
        $this->log($order, 'A note');

        $field = OrderActivityField::create('Activity', $order);
        $this->assertTrue($field->getCanManage());

        $html = (string) $field->Field();
        $this->assertStringContainsString('name="OrderAdminNewNote"', $html, 'The composer textarea is present.');
        $this->assertStringContainsString('action_doCustomAction[doOrderAdminAddNote]', $html, 'The add-note action button is present.');
        $this->assertStringContainsString('action_doCustomAction[doOrderAdminTogglePin]', $html, 'A per-entry pin button is present.');
    }

    public function testComposerHiddenWithoutPermissionButFeedStillShows(): void
    {
        $plain = Member::create();
        $plain->Email = 'viewer@example.test';
        $plain->write();
        $this->logInAs($plain);

        $order = $this->makeOrder();
        $this->log($order, 'A note');

        $field = OrderActivityField::create('Activity', $order);
        $this->assertFalse($field->getCanManage());

        $html = (string) $field->Field();
        $this->assertStringNotContainsString('name="OrderAdminNewNote"', $html, 'No composer without permission.');
        $this->assertStringNotContainsString('doOrderAdminTogglePin', $html, 'No pin buttons without permission.');
        $this->assertStringContainsString('A note', $html, 'The feed itself is still read-only visible.');
    }

    public function testCountLabel(): void
    {
        $order = $this->makeOrder();
        $this->log($order, 'One');
        $this->log($order, 'Two');

        $this->assertStringContainsString('2', (string) OrderActivityField::create('Activity', $order)->getCountLabel());
    }

    private function log(Order $order, string $note): OrderStatusLog
    {
        $log = OrderStatusLog::create();
        $log->OrderID = $order->ID;
        $log->Title = 'Note';
        $log->Note = $note;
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
