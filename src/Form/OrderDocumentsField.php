<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Form;

use SilverShop\Model\Order;
use SilverStripe\Forms\FormField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\FieldType\DBDatetime;

/**
 * The documents panel (right rail), as a read-only self-rendering {@link FormField} component (same pattern as
 * {@link OrderPaymentsField}): a compact list of the order's generated documents — invoices + credit memos
 * (`silvershop-suite/invoicing`) and shipping labels (`silvershop-suite/shipping-labels`), each module
 * guarded so the panel degrades to an empty state when a module is absent. The "All" head button jumps to the
 * full Documents tab; the documents themselves are created from the Order-actions panel.
 */
class OrderDocumentsField extends FormField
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

    public function getHasDocuments(): bool
    {
        return $this->getDocuments()->exists();
    }

    public function getCountLabel(): string
    {
        $count = (int) $this->getDocuments()->count();
        return $count === 0
            ? _t(self::class . '.NONE_YET', 'none yet')
            : _t(self::class . '.COUNT', '{count} document|{count} documents', ['count' => $count]);
    }

    /**
     * All generated documents for the order, newest first, each with a display label + type + glyph.
     *
     * @return ArrayList<ArrayData>
     */
    public function getDocuments(): ArrayList
    {
        $rows = ArrayList::create();

        // Optional modules: each relation is read via a dynamic method (so there is no hard dependency) and
        // only when the order actually has it. Invoice / credit memo carry a Number; a label uses its title.
        // `tab` is the document edit form's preview tab (the PDF in an iframe) — invoices/credit memos use
        // Root.Preview, shipping labels use Root.LabelPreview.
        $relations = [
            'Invoices'       => ['key' => 'TYPE_INVOICE',     'default' => 'Invoice',        'glyph' => 'file-text',  'tab' => 'Preview'],
            'CreditMemos'    => ['key' => 'TYPE_CREDIT_MEMO',  'default' => 'Credit memo',    'glyph' => 'rotate-ccw', 'tab' => 'Preview'],
            'ShippingLabels' => ['key' => 'TYPE_LABEL',        'default' => 'Shipping label', 'glyph' => 'truck',      'tab' => 'LabelPreview'],
        ];

        foreach ($relations as $relation => $cfg) {
            if (!$this->order->getSchema()->hasManyComponent(get_class($this->order), $relation)) {
                continue;
            }
            foreach ($this->order->getComponents($relation) as $document) {
                $rows->push($this->row(
                    (string) ($document->Number ?: $document->getTitle()),
                    _t(self::class . '.' . $cfg['key'], $cfg['default']),
                    $cfg['glyph'],
                    $document->dbObject('Created'),
                    $this->documentHref($relation, $cfg, $document)
                ));
            }
        }

        return $rows->sort('SortTs', 'DESC');
    }

    /**
     * The view URL for one document row: the document's edit form INSIDE the order's own Documents GridField
     * (so it opens nested under the order), with its preview tab active (`#Root_<tab>`) — the rendered PDF in an
     * iframe. `gridState …{"Readonly":false}` makes the detail form editable so the preview renders. The URL is
     * root-relative on purpose: it resolves against the host regardless of the admin's <base href>, and — unlike
     * a bare "#tab" — is not touched by SSViewer's hash-link rewriting. order-admin.js opens it in a new tab.
     */
    private function documentHref(string $relation, array $cfg, DataObject $document): string
    {
        $orderClass = str_replace('\\', '-', get_class($this->order));

        return sprintf(
            '/admin/orders/%s/EditForm/field/%s/item/%d/ItemEditForm/field/%s/item/%d/edit?gridState-%s-1=%s#Root_%s',
            $orderClass,
            $orderClass,
            (int) $this->order->ID,
            $relation,
            (int) $document->ID,
            $relation,
            rawurlencode('{"Readonly":false}'),
            $cfg['tab']
        );
    }

    /**
     * Whether Order actions offers a document to create (an invoice, a shipping label), for the empty state.
     */
    public function getCanCreate(): bool
    {
        return OrderActionsField::create('OrderAdminActionsProbe', $this->order)->getDocumentLinks()->exists();
    }

    public function getOrder(): Order
    {
        return $this->order;
    }

    private function row(string $label, string $type, string $glyph, mixed $created, string $href): ArrayData
    {
        return ArrayData::create([
            'Label' => $label,
            'Type' => $type,
            'Glyph' => $glyph,
            'DateNice' => $created instanceof DBDatetime ? $created->Nice() : '',
            'SortTs' => $created instanceof DBDatetime ? (int) $created->getTimestamp() : 0,
            'Href' => $href,
        ]);
    }
}
