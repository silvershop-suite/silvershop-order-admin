<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Form;

use SilverShop\Model\Order;
use SilverShop\Model\OrderStatusLog;
use SilverStripe\Forms\FormField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\DataList;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\Security\Member;

/**
 * The Activity panel (left rail), as a self-rendering {@link FormField} component (same pattern as
 * {@link OrderPaymentsField}): the order's real {@link OrderStatusLog} feed — the guided status-change
 * notes and the admin notes added from this very panel — pinned entries first, each with an in-panel pin
 * toggle, plus a note composer (private / customer-visible).
 *
 * The composer + pin buttons post back through cms-actions' generic `doCustomAction` router
 * (`action_doCustomAction[doOrderAdminAddNote]` / `[doOrderAdminTogglePin]`) to the matching record methods
 * on {@link \SilverShop\OrderAdmin\Extension\OrderAdminExtension}; both are permission-gated, so for a member
 * without manage rights the panel degrades to a read-only feed.
 */
class OrderActivityField extends FormField
{
    /**
     * Hard cap on how many entries the panel renders (newest / pinned first); the head count stays truthful.
     */
    private const DISPLAY_LIMIT = 40;

    protected $schemaDataType = FormField::SCHEMA_DATA_TYPE_STRUCTURAL;

    private Order $order;

    public function __construct(string $name, Order $order)
    {
        $this->order = $order;
        parent::__construct($name);
    }

    public function Field($properties = [])
    {
        return $this->renderWith($this->getTemplates());
    }

    public function FieldHolder($properties = [])
    {
        return $this->Field($properties);
    }

    public function isReadonly()
    {
        return true;
    }

    /**
     * Whether the current member may add notes / pin (drives whether the composer + pin buttons render).
     */
    public function getCanManage(): bool
    {
        return (bool) $this->order->canManageOrders();
    }

    public function getHasEvents(): bool
    {
        return $this->logs()->exists();
    }

    public function getCountLabel(): string
    {
        $count = (int) $this->logs()->count();
        return _t(self::class . '.COUNT', '{count} event|{count} events', ['count' => $count]);
    }

    /**
     * Whether the feed is capped (more entries exist than are shown), for the truthful footer line.
     */
    public function getIsTruncated(): bool
    {
        return (int) $this->logs()->count() > self::DISPLAY_LIMIT;
    }

    public function getShownCount(): int
    {
        return min((int) $this->logs()->count(), self::DISPLAY_LIMIT);
    }

    public function getTotalCount(): int
    {
        return (int) $this->logs()->count();
    }

    /**
     * The timeline rows: pinned first, then newest first, each decorated for the template.
     *
     * @return ArrayList<ArrayData>
     */
    public function getEvents(): ArrayList
    {
        $rows = ArrayList::create();

        $logs = $this->logs()
            ->sort('"Pinned" DESC, "Created" DESC, "ID" DESC')
            ->limit(self::DISPLAY_LIMIT);

        foreach ($logs as $log) {
            /** @var OrderStatusLog $log */
            $visible = (bool) $log->VisibleToCustomer;
            $rows->push(ArrayData::create([
                'ID' => (int) $log->ID,
                'EventTitle' => (string) ($log->Title ?: _t(self::class . '.UNTITLED', 'Note')),
                'Body' => trim((string) $log->Note),
                'HasBody' => trim((string) $log->Note) !== '',
                'MetaDate' => $this->niceDate($log->dbObject('Created')),
                'AuthorName' => $this->authorName($log),
                'Pinned' => (bool) $log->Pinned,
                'VisibleToCustomer' => $visible,
                'Glyph' => $visible ? 'eye' : 'lock',
                'Tone' => $visible ? 'info' : 'neutral',
                'BadgeLabel' => $visible
                    ? _t(self::class . '.BADGE_CUSTOMER', 'customer')
                    : _t(self::class . '.BADGE_INTERNAL', 'internal'),
            ]));
        }

        return $rows;
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    /**
     * The order's status-log entries (the feed source), newest-safe for an unsaved order (OrderID 0 matches
     * nothing). Non-generic DataList return: SilverStripe's DataList<T> is invariant, so a generic annotation
     * here trips phpstan; callers that need the row type narrow it locally (`@var OrderStatusLog`).
     *
     * @return DataList
     */
    private function logs(): DataList
    {
        return OrderStatusLog::get()->filter('OrderID', (int) $this->order->ID);
    }

    private function authorName(OrderStatusLog $log): string
    {
        $author = $log->Author();
        if ($author instanceof Member && $author->exists()) {
            $name = trim((string) $author->getName());
            if ($name !== '') {
                return $name;
            }
        }

        return _t(self::class . '.SYSTEM', 'system');
    }

    private function niceDate(mixed $field): string
    {
        return $field instanceof DBDatetime ? (string) $field->Nice() : '';
    }
}
