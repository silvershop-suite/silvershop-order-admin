<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Form;

use SilverShop\Model\Order;
use SilverStripe\Forms\FormField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Omnipay\GatewayInfo;
use SilverStripe\ORM\FieldType\DBDate;

/**
 * The order status stepper panel body, as a self-rendering component: a read-only {@link FormField} that holds
 * the {@link Order} and exposes the step model through methods, rather than baking the state into flat markup.
 * It renders exactly the way every FormField does, from the template named after its own class
 * (`templates/SilverShop/OrderAdmin/Form/OrderStatusStepperField.ss`, resolved via {@see FormField::getTemplates()}),
 * with the field itself as the scope, so the template reads `$Steps`, `$StepCount`, `$StatusTitle` off it.
 * This is the live (Phase 2) replacement for the static `Includes/OrderStatusStepper` template; the frozen
 * `Mockup/OrderStatusStepper` copy stays behind for the dev Mockup A/B.
 *
 * The stepper shows STATUS only (Placed -> Paid -> Processing -> Sent -> Complete), read-only, per the design
 * rule that fulfilment/document ACTIONS never appear here. Dates come from the order's own lifecycle fields
 * where they exist (Placed, Paid, Dispatched); Processing and Complete have no dedicated field and show their
 * state label only. The Paid step also names the captured gateway (via {@link GatewayInfo::niceTitle()}). The
 * per-step "emails customer" indicator is not wired yet (it needs the optional order-notifications module).
 */
class OrderStatusStepperField extends FormField
{
    protected $schemaDataType = FormField::SCHEMA_DATA_TYPE_STRUCTURAL;

    private Order $order;

    /**
     * The five lifecycle milestones, in order. `glyph` is the dot icon shown while a step is still ahead
     * (a reached step always shows a check); `dateField` is the order field whose value dates the step, or
     * null when the milestone has no stored timestamp.
     *
     * @var list<array{key: string, labelKey: string, label: string, glyph: string, dateField: string|null}>
     */
    private const STEPS = [
        ['key' => 'placed', 'labelKey' => 'STEP_PLACED', 'label' => 'Placed', 'glyph' => 'clock', 'dateField' => 'Placed'],
        ['key' => 'paid', 'labelKey' => 'STEP_PAID', 'label' => 'Paid', 'glyph' => 'credit-card', 'dateField' => 'Paid'],
        ['key' => 'processing', 'labelKey' => 'STEP_PROCESSING', 'label' => 'Processing', 'glyph' => 'cog', 'dateField' => null],
        ['key' => 'sent', 'labelKey' => 'STEP_SENT', 'label' => 'Sent', 'glyph' => 'truck', 'dateField' => 'Dispatched'],
        ['key' => 'complete', 'labelKey' => 'STEP_COMPLETE', 'label' => 'Complete', 'glyph' => 'package-check', 'dateField' => null],
    ];

    /**
     * Raw order status => the index of the step the order is currently AT. Cart sits before the path (-1);
     * the two cancelled states are handled separately (frozen at the furthest reached milestone).
     *
     * @var array<string, int>
     */
    private const STATUS_INDEX = [
        'Unpaid' => 0,
        'Paid' => 1,
        'Processing' => 2,
        'Sent' => 3,
        'Complete' => 4,
    ];

    public function __construct(string $name, Order $order)
    {
        $this->order = $order;
        parent::__construct($name);
    }

    /**
     * Render from the class-named template ({@see FormField::getTemplates()}) with this field as the scope,
     * exactly as every FormField renders; no explicit template name or pre-rendered content.
     */
    public function Field($properties = [])
    {
        return $this->renderWith($this->getTemplates());
    }

    /**
     * No field-holder chrome (label row): the stepper is self-contained inside its panel body, which draws
     * its own `.ss-panel__head`.
     */
    public function FieldHolder($properties = [])
    {
        return $this->Field($properties);
    }

    public function isReadonly()
    {
        return true;
    }

    public function getStatusTitle(): string
    {
        return _t(self::class . '.TITLE', 'Order status');
    }

    /**
     * The five steps as view models: Title, StateClass (the oa-step modifiers), Glyph (dot icon), MetaDate
     * (formatted lifecycle date, or null) and MetaNote ("current status" / "next step", or null).
     *
     * @return ArrayList<ArrayData>
     */
    public function getSteps(): ArrayList
    {
        $current = $this->currentIndex();
        $cancelled = $this->isCancelled();

        $list = ArrayList::create();
        foreach (self::STEPS as $index => $step) {
            $done = $index < $current || ($index === $current && !$cancelled) || ($cancelled && $index <= $current);
            $isCurrent = !$cancelled && $index === $current;
            $isNext = !$cancelled && $index === $current + 1;
            $off = $cancelled && $index > $current;

            $metaDate = $this->stepDate($step['dateField']);
            // The Paid step also names the gateway it was paid through, e.g. "20 Oct, 14:33 · iDEAL".
            if ($step['key'] === 'paid') {
                $metaDate = $this->join([$metaDate, $this->paidGateway()]);
            }

            $list->push(ArrayData::create([
                'Title' => _t(self::class . '.' . $step['labelKey'], $step['label']),
                'StateClass' => $this->stateClass($done, $isCurrent, $isNext, $off),
                'Glyph' => $done ? 'check' : $step['glyph'],
                'MetaDate' => $metaDate,
                'MetaNote' => $this->stepNote($isCurrent, $isNext),
            ]));
        }

        return $list;
    }

    /**
     * The muted count line in the panel head, e.g. "2 of 5 &middot; next: Processing", "5 of 5", or
     * "cancelled after Paid".
     */
    public function getStepCount(): string
    {
        $total = count(self::STEPS);
        $current = $this->currentIndex();

        if ($this->isCancelled()) {
            $reached = self::STEPS[max(0, $current)]['label'] ?? '';
            return _t(
                self::class . '.COUNT_CANCELLED',
                'cancelled after {step}',
                ['step' => _t(self::class . '.STEP_' . strtoupper($reached), $reached)]
            );
        }

        $count = _t(
            self::class . '.COUNT',
            '{done} of {total}',
            ['done' => max(1, $current + 1), 'total' => $total]
        );

        $next = self::STEPS[$current + 1] ?? null;
        if ($next !== null) {
            $count .= ' · ' . _t(
                self::class . '.COUNT_NEXT',
                'next: {step}',
                ['step' => _t(self::class . '.' . $next['labelKey'], $next['label'])]
            );
        }

        return $count;
    }

    private function currentIndex(): int
    {
        if ($this->isCancelled()) {
            // No pre-cancel status is stored, so freeze at the furthest milestone the dates prove was reached.
            if ($this->order->Dispatched) {
                return 3;
            }
            if ($this->order->Paid) {
                return 1;
            }
            return $this->order->Placed ? 0 : -1;
        }

        return self::STATUS_INDEX[(string) $this->order->Status] ?? -1;
    }

    private function isCancelled(): bool
    {
        return in_array((string) $this->order->Status, ['AdminCancelled', 'MemberCancelled'], true);
    }

    private function stateClass(bool $done, bool $isCurrent, bool $isNext, bool $off): string
    {
        $classes = [];
        if ($done) {
            $classes[] = 'oa-step--done';
        }
        if ($isCurrent) {
            $classes[] = 'oa-step--current';
        }
        if ($isNext) {
            $classes[] = 'oa-step--next';
        }
        if ($off) {
            $classes[] = 'oa-step--off';
        }
        if ($classes === []) {
            $classes[] = 'oa-step--todo';
        }

        return implode(' ', $classes);
    }

    private function stepDate(?string $field): ?string
    {
        if ($field === null || !$this->order->$field) {
            return null;
        }

        $date = $this->order->dbObject($field);

        return $date instanceof DBDate ? $date->Format('d MMM, HH:mm') : null;
    }

    /**
     * The friendly name of the gateway the order was captured through (e.g. "iDEAL"), or null when there is
     * no captured payment.
     */
    private function paidGateway(): ?string
    {
        $payment = $this->order->Payments()
            ->filter('Status', 'Captured')
            ->sort('Created', 'DESC')
            ->first();

        if ($payment === null) {
            return null;
        }

        $gateway = (string) $payment->getField('Gateway');

        return $gateway === '' ? null : GatewayInfo::niceTitle($gateway);
    }

    /**
     * Join the non-empty parts with a middot separator, or null when there are none.
     *
     * @param list<string|null> $parts
     */
    private function join(array $parts): ?string
    {
        $parts = array_values(array_filter($parts, static fn(?string $v): bool => $v !== null && $v !== ''));

        return $parts === [] ? null : implode(' · ', $parts);
    }

    private function stepNote(bool $isCurrent, bool $isNext): ?string
    {
        if ($isCurrent) {
            return _t(self::class . '.NOTE_CURRENT', 'current status');
        }
        if ($isNext) {
            return _t(self::class . '.NOTE_NEXT', 'next step');
        }

        return null;
    }
}
