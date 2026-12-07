<?php

namespace App\Support;

/**
 * Canonical permission names used by middleware, policies and navigation.
 */
final class Permissions
{
    public const PURCHASE_REQUESTS_VIEW_OWN = 'purchase_requests.view.own';

    public const PURCHASE_REQUESTS_VIEW_ALL = 'purchase_requests.view.all';

    public const PURCHASE_REQUESTS_CREATE = 'purchase_requests.create';

    public const PURCHASE_REQUESTS_EDIT = 'purchase_requests.edit';

    public const PURCHASE_REQUESTS_SUBMIT = 'purchase_requests.submit';

    public const PURCHASE_REQUESTS_APPROVE = 'purchase_requests.approve';

    public const SUPPLIERS_VIEW = 'suppliers.view';

    public const SUPPLIERS_CREATE = 'suppliers.create';

    public const SUPPLIERS_EDIT = 'suppliers.edit';

    public const SUPPLIERS_ACCREDIT = 'suppliers.accredit';

    public const RFQS_VIEW = 'rfqs.view';

    public const RFQS_CREATE = 'rfqs.create';

    public const RFQS_EDIT = 'rfqs.edit';

    public const RFQS_SEND = 'rfqs.send';

    public const QUOTATIONS_VIEW = 'quotations.view';

    public const QUOTATIONS_VIEW_ALL = 'quotations.view.all';

    public const QUOTATIONS_CREATE = 'quotations.create';

    public const QUOTATIONS_EDIT = 'quotations.edit';

    public const QUOTATIONS_SUBMIT = 'quotations.submit';

    public const ABSTRACTS_VIEW = 'abstracts.view';

    public const ABSTRACTS_CREATE = 'abstracts.create';

    public const ABSTRACTS_EDIT = 'abstracts.edit';

    public const ABSTRACTS_SUBMIT = 'abstracts.submit';

    public const ABSTRACTS_DECIDE = 'abstracts.decide';

    public const PURCHASE_ORDERS_VIEW = 'purchase_orders.view';

    public const PURCHASE_ORDERS_CREATE = 'purchase_orders.create';

    public const PURCHASE_ORDERS_PRINT = 'purchase_orders.print';

    public const APPROVALS_VIEW = 'approvals.view';

    public const APPROVALS_DECIDE = 'approvals.decide';

    public const REPORTS_VIEW = 'reports.view';

    public const AUDIT_LOGS_VIEW = 'audit_logs.view';

    public const NOTIFICATIONS_VIEW = 'notifications.view';

    public const USERS_MANAGE = 'users.manage';

    public const DEPARTMENTS_MANAGE = 'departments.manage';

    public const BUDGETS_MANAGE = 'budgets.manage';

    public const SETTINGS_MANAGE = 'settings.manage';

    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        return [
            self::PURCHASE_REQUESTS_VIEW_OWN,
            self::PURCHASE_REQUESTS_VIEW_ALL,
            self::PURCHASE_REQUESTS_CREATE,
            self::PURCHASE_REQUESTS_EDIT,
            self::PURCHASE_REQUESTS_SUBMIT,
            self::PURCHASE_REQUESTS_APPROVE,
            self::SUPPLIERS_VIEW,
            self::SUPPLIERS_CREATE,
            self::SUPPLIERS_EDIT,
            self::SUPPLIERS_ACCREDIT,
            self::RFQS_VIEW,
            self::RFQS_CREATE,
            self::RFQS_EDIT,
            self::RFQS_SEND,
            self::QUOTATIONS_VIEW,
            self::QUOTATIONS_VIEW_ALL,
            self::QUOTATIONS_CREATE,
            self::QUOTATIONS_EDIT,
            self::QUOTATIONS_SUBMIT,
            self::ABSTRACTS_VIEW,
            self::ABSTRACTS_CREATE,
            self::ABSTRACTS_EDIT,
            self::ABSTRACTS_SUBMIT,
            self::ABSTRACTS_DECIDE,
            self::PURCHASE_ORDERS_VIEW,
            self::PURCHASE_ORDERS_CREATE,
            self::PURCHASE_ORDERS_PRINT,
            self::APPROVALS_VIEW,
            self::APPROVALS_DECIDE,
            self::REPORTS_VIEW,
            self::AUDIT_LOGS_VIEW,
            self::NOTIFICATIONS_VIEW,
            self::USERS_MANAGE,
            self::DEPARTMENTS_MANAGE,
            self::BUDGETS_MANAGE,
            self::SETTINGS_MANAGE,
        ];
    }
}
