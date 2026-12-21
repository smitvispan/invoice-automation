<?php
require_once __DIR__ . '/_shared_helpers.php';
$cur = $invoice['currency'] ?: 'INR';
$compName = $invoice['comp_trade_name'] ?: $invoice['comp_legal_name'];
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Serif, Georgia, serif; font-size: 9.5pt; color: #1f2937; }
    table { width: 100%; border-collapse: collapse; }
    .frame { border: 1px solid #4b5563; padding: 14px; }
    .items th { background: #374151; color: #fff; padding: 6px; text-align: left; }
    .items td { border: 1px solid #d1d5db; padding: 6px; }
    .text-right { text-align: right; }
</style>
</head>
<body>
<div class="frame">
    <table>
        <tr>
            <td width="60%">
                <div style="font-size:15pt; font-weight:bold;"><?= inv_esc($compName) ?></div>
                <div><?= inv_esc($invoice['comp_addr1']) ?>, <?= inv_esc($invoice['comp_city']) ?></div>
                <div><?= inv_esc($invoice['comp_email']) ?> | <?= inv_esc($invoice['comp_phone']) ?></div>
            </td>
            <td width="40%" class="text-right">
                <div style="font-size:16pt; font-weight:bold;">INVOICE</div>
                <div>No: <strong><?= inv_esc($invoice['invoice_number']) ?></strong></div>
                <div>Date: <?= date('d M Y', strtotime($invoice['invoice_date'])) ?></div>
                <div>Due: <?= date('d M Y', strtotime($invoice['due_date'])) ?></div>
            </td>
        </tr>
    </table>
    <hr>
    <p><strong>Bill To:</strong> <?= inv_esc($invoice['client_company'] ?: $invoice['client_name']) ?> (<?= inv_esc($invoice['client_email']) ?>)</p>
    <table class="items">
        <thead>
            <tr><th>#</th><th>Item</th><th class="text-right">Qty</th><th class="text-right">Rate</th><th class="text-right">Amount</th></tr>
        </thead>
        <tbody>
            <?php foreach ($invoice['items'] as $idx => $item): ?>
            <tr>
                <td><?= $idx + 1 ?></td>
                <td><?= inv_esc($item['service_name']) ?></td>
                <td class="text-right"><?= number_format((float)$item['quantity'], 2) ?></td>
                <td class="text-right"><?= inv_money($item['unit_price'], $cur) ?></td>
                <td class="text-right"><?= inv_money($item['line_total'], $cur) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <table style="margin-top:14px; page-break-inside:avoid;">
        <tr>
            <td width="60%"><strong>In Words:</strong> <?= inv_esc($invoice['amount_in_words']) ?></td>
            <td width="40%" class="text-right">
                <div>Subtotal: <?= inv_money($invoice['subtotal'], $cur) ?></div>
                <div>Tax: <?= inv_money($invoice['tax_total'], $cur) ?></div>
                <div style="font-size:11pt; font-weight:bold; margin-top:4px;">Grand Total: <?= inv_money($invoice['grand_total'], $cur) ?></div>
            </td>
        </tr>
    </table>
</div>
</body>
</html>
