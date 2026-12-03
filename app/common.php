<?php
declare(strict_types=1);

function app_escape(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rupiah(mixed $value): string
{
    return 'Rp' . number_format((float) ($value ?? 0), 0, ',', '.');
}

function display_date(?string $value): string
{
    return $value ? date('d M Y, H:i', strtotime($value)) : '—';
}

function payment_label(string $method): string
{
    return ['cash' => 'Tunai', 'qris' => 'QRIS', 'debit' => 'Kartu debit', 'transfer' => 'Transfer'][$method] ?? ucfirst($method);
}

function icon(string $name): string
{
    $allowed = ['dashboard', 'pos', 'box', 'stock', 'sales', 'users', 'report', 'settings', 'logout', 'menu', 'search', 'plus', 'download', 'print', 'arrow', 'customer', 'supplier', 'category', 'close', 'check', 'alert', 'moon'];
    if (!in_array($name, $allowed, true)) {
        $name = 'box';
    }
    
    return '<svg class="icon" aria-hidden="true" focusable="false"><use href="#i-' . $name . '"></use></svg>';
}
