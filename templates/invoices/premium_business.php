<?php
require_once __DIR__ . '/_shared_helpers.php';
$primary = '#1e3a8a';
$gold = '#b45309';
$cur = $invoice['currency'] ?: 'INR';
$compName = $invoice['comp_trade_name'] ?: $invoice['comp_legal_name'];
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 9pt; color: #1f2937; }
    table { width: 100%; border-collapse: collapse; }
    .banner { background: <?= $primary ?>; color: #fff; padding: 16px; }
    .gold-bar { height: 4px; background: <?= $gold ?>; margin-bottom: 14px; }
    .items thead th { background: #f1f5f9; color: <?= $primary ?>; border-bottom: 2px solid <?= $primary ?>; padding: 7px 6px; text-align: left; font-size: 8.5pt; }
    .items tbody td { padding: 7px 6px; border-bottom: 1px solid #e2e8f0; }
    .text-right { text-align: right; }
    .muted { color: #64748b; font-size: 8.2pt; }
</style>
</head>
<body>
<div class="banner">
    <table>
        <tr>
            <td width="60%">
                <div style="font-size:15pt; font-weight:bold;"><?= inv_esc($compName) ?></div>
                <div style="font-size:8.2pt; color:#cbd5e1;"><?= inv_esc($invoice['comp_addr1']) ?>, <?= inv_esc($invoice['comp_city']) ?> | <?= inv_esc($invoice['comp_email']) ?></div>
            </td>
            <td width="40%" class="text-right">
                <div style="font-size:18pt; font-weight:bold; color:#fcd34d;">INVOICE</div>
                <div><?= inv_esc($invoice['invoice_number']) ?></div>
            </td>
        </tr>
    </table>
</div>
<div class="gold-bar"></div>
<table style="margin-bottom:14px;">
    <tr>
        <td width="55%">
            <div class="muted">BILL TO</div>
            <strong><?= inv_esc($invoice['client_company'] ?: $invoice['client_name']) ?></strong><br>
            <span class="muted"><?= inv_esc($invoice['client_email']) ?></span>
        </td>
        <td width="45%" class="text-right">
            <div><strong>Invoice Date:</strong> <?= date('d M Y', strtotime($invoice['invoice_date'])) ?></div>
            <div><strong>Due Date:</strong> <?= date('d M Y', strtotime($invoice['due_date'])) ?></div>
            <div><strong>Balance Due:</strong> <span style="color:<?= $primary ?>; font-weight:bold;"><?= inv_money($invoice['balance_due'], $cur) ?></span></div>
        </td>
    </tr>
</table>
<table class="items">
    <thead>
        <tr>
            <th width="6%">#</th>
            <th width="42%">Service</th>
            <th width="10%">HSN/SAC</th>
            <th width="10%" class="text-right">Qty</th>
            <th width="14%" class="text-right">Rate</th>
            <th width="18%" class="text-right">Total</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($invoice['items'] as $idx => $item): ?>
        <tr>
            <td><?= $idx + 1 ?></td>
            <td><strong><?= inv_esc($item['service_name']) ?></strong></td>
            <td><?= inv_esc($item['hsn_sac_code'] ?: '-') ?></td>
            <td class="text-right"><?= number_format((float)$item['quantity'], 2) ?></td>
            <td class="text-right"><?= inv_money($item['unit_price'], $cur) ?></td>
            <td class="text-right"><strong><?= inv_money($item['line_total'], $cur) ?></strong></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<table style="margin-top:14px; page-break-inside:avoid;">
    <tr>
        <td width="55%" class="muted">
            <strong>Amount in Words:</strong><br><?= inv_esc($invoice['amount_in_words']) ?>
            <?php if (!empty($upiString)): ?><br><br><barcode code="<?= inv_esc($upiString) ?>" type="QR" size="0.8" error="M" /><?php endif; ?>
        </td>
        <td width="45%">
            <table>
                <tr><td style="padding:4px;">Subtotal</td><td class="text-right"><?= inv_money($invoice['subtotal'], $cur) ?></td></tr>
                <tr><td style="padding:4px;">Tax</td><td class="text-right"><?= inv_money($invoice['tax_total'], $cur) ?></td></tr>
                <tr style="background:<?= $primary ?>; color:#fff; font-weight:bold;"><td style="padding:7px;">Grand Total</td><td class="text-right" style="padding:7px;"><?= inv_money($invoice['grand_total'], $cur) ?></td></tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
