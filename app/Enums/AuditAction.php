<?php

namespace App\Enums;

enum AuditAction: string
{
    case Login = 'login';
    case LoginFailed = 'login_failed';
    case Logout = 'logout';
    case Create = 'create';
    case Update = 'update';
    case Delete = 'delete';
    case Approve = 'approve';
    case Reject = 'reject';
    case StockAdjustment = 'stock_adjustment';
    case Harvest = 'harvest';
    case CloseBatch = 'close_batch';
    case DeactivateUser = 'deactivate_user';
    case ReactivateUser = 'reactivate_user';
    case QrScan = 'qr_scan';
    case QrDeactivate = 'qr_deactivate';
}
