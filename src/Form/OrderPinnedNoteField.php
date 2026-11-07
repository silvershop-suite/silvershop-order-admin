<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Form;

use SilverShop\Model\Order;
use SilverShop\Model\OrderStatusLog;
use SilverStripe\Forms\FormField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\Security\Member;

/**
 * The pinned-note panel (right rail), as a read-only self-rendering {@link FormField} component (same pattern
 * as {@link OrderActivityField}): a compact callout listing the order's {@link OrderStatusLog} entries flagged
 * `Pinned` (newest first) — the same flag the Activity feed's pin toggle sets. The panel is only built when at
 * least one pinned note exists (see {@link \SilverShop\OrderAdmin\Extension\OrderAdminExtension::buildMainGrid()}),
 * so there is no empty state.
 */
class OrderPinnedNoteField extends FormField
{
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

    public function getHasPinned(): bool
    {
        return $this->pinned()->exists();
    }

    /**
     * The order's pinned status-log entries, newest first, decorated for the template.
     *
     * @return ArrayList<ArrayData>
     */
    public function getPinnedNotes(): ArrayList
    {
        $rows = ArrayList::create();

        foreach ($this->pinned()->sort('"Created" DESC, "ID" DESC') as $log) {
            /** @var OrderStatusLog $log */
            $visible = (bool) $log->VisibleToCustomer;
            $rows->push(ArrayData::create([
                'NoteTitle' => (string) ($log->Title ?: _t(self::class . '.DEFAULT_TITLE', 'Pinned internal note')),
                'Text' => trim((string) $log->Note),
                'AuthorName' => $this->authorName($log),
                'DateNice' => $this->niceDate($log->dbObject('Created')),
                'Glyph' => $visible ? 'eye' : 'lock',
                'VisibleToCustomer' => $visible,
            ]));
        }

        return $rows;
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    /**
     * The order's pinned status-log entries. Empty for an unsaved order (OrderID 0 matches nothing).
     *
     * @return \SilverStripe\ORM\DataList
     */
    private function pinned()
    {
        return OrderStatusLog::get()->filter([
            'OrderID' => (int) $this->order->ID,
            'Pinned' => true,
        ]);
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
