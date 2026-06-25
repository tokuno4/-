<?php
declare(strict_types=1);

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money(int|string $value): string
{
    return '$' . number_format((int) $value);
}

function status_label(string $status): string
{
    return [
        'active' => '上架中',
        'pending_review' => '待審核',
        'sold_out' => '售完',
        'removed' => '已下架',
        'created' => '訂單建立',
        'paid_escrow' => '平台代收',
        'shipped' => '已出貨',
        'inspection' => '買家驗收',
        'completed' => '已完成',
        'disputed' => '爭議中',
        'refunded' => '已退款',
        'open' => '待處理',
        'reviewing' => '審核中',
        'resolved' => '已解決',
        'rejected' => '已駁回',
        'active_user' => '正常',
        'suspended' => '停權',
    ][$status] ?? $status;
}

function redirect_to(string $path): void
{
    header('Location: ' . $path);
    exit;
}
