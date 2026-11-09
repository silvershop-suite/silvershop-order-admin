<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Form;

use SilverShop\Model\OrderStatusLog;
use SilverStripe\Forms\FormField;
use SilverStripe\ORM\FieldType\DBDatetime;
use SilverStripe\Security\Member;

/**
 * A single pinned-note callout (right rail), as a read-only self-rendering {@link FormField} component (same
 * pattern as {@link OrderActivityField}): it renders ONE {@link OrderStatusLog} entry flagged `Pinned` — the
 * same flag the Activity feed's pin toggle sets. One of these panels is built per pinned note (see
 * {@link \SilverShop\OrderAdmin\Extension\OrderAdminExtension::pinnedNotePanelFor()}), so each pinned note
 * stands on its own; the panel is only built for a note that is pinned, so there is no empty state.
 */
class OrderPinnedNoteField extends FormField
{
    protected $schemaDataType = FormField::SCHEMA_DATA_TYPE_STRUCTURAL;

    private OrderStatusLog $log;

    public function __construct(string $name, OrderStatusLog $log)
    {
        $this->log = $log;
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

    public function getNoteTitle(): string
    {
        return (string) ($this->log->Title ?: _t(self::class . '.DEFAULT_TITLE', 'Pinned internal note'));
    }

    public function getText(): string
    {
        return trim((string) $this->log->Note);
    }

    public function getHasText(): bool
    {
        return $this->getText() !== '';
    }

    public function getAuthorName(): string
    {
        $author = $this->log->Author();
        if ($author instanceof Member && $author->exists()) {
            $name = trim((string) $author->getName());
            if ($name !== '') {
                return $name;
            }
        }

        return _t(self::class . '.SYSTEM', 'system');
    }

    public function getDateNice(): string
    {
        $created = $this->log->dbObject('Created');
        return $created instanceof DBDatetime ? (string) $created->Nice() : '';
    }

    public function getGlyph(): string
    {
        return $this->log->VisibleToCustomer ? 'eye' : 'lock';
    }

    public function getVisibleToCustomer(): bool
    {
        return (bool) $this->log->VisibleToCustomer;
    }

    public function getLog(): OrderStatusLog
    {
        return $this->log;
    }
}
