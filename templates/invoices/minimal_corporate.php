<?php
require_once __DIR__ . '/_shared_helpers.php';
$cur = $invoice['currency'] ?: 'INR';
$compName = $invoice['comp_trade_name'] ?: $invoice['comp_legal_name'];
$addr = $invoice['client_address'] ?? [];
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 9pt; color: #111827; line-height: 1.5; }
    table { width: 100%; border-collapse: collapse; }
    .title { font-size: 20pt; font-weight: bold; letter-spacing: 2px; text-transform: uppercase; color: #111827; }
    .line { border-top: 2px solid #111827; margin: 12px 0; }
    .items thead th { border-top: 1px solid #111827; border-bottom: 1px solid #111827; padding: 7px 5px; text-align: left; font-size: 8.5pt; text-transform: uppercase; }
    .items tbody td { padding: 7px 5px; border-bottom: 1px solid #e5e7eb; font-size: 8.8pt; }
    .text-right { text-align: right; }
    .muted { color: #6b7280; font-size: 8.2pt; }
    .totals td { padding: 4px 6px; }
    .grand td { border-top: 2px solid #111827; border-bottom: 2px solid #111827; font-weight: bold; font-size: 10pt; padding: 6px; }
</style>
</head>
<body>
<table>
    <tr>
        <td width="60%">
            <div style="font-size:14pt; font-weight:bold;"><?= inv_esc($compName) ?></div>
            <div class="muted"><?= inv_esc($invoice['comp_addr1']) ?>, <?= inv_esc($invoice['comp_city']) ?>, <?= inv_esc($invoice['comp_state']) ?> - <?= inv_esc($invoice['comp_postal']) ?></div>
            <div class="muted"><?= inv_esc($invoice['comp_email']) ?><?= !empty($invoice['comp_gstin']) ? ' | GSTIN: ' . inv_esc($invoice['comp_gstin']) : '' ?></div>
        </td>
        <td width="40%" class="text-right">
            <div class="title">INVOICE</div>
            <div><strong>#<?= inv_esc($invoice['invoice_number']) ?></strong></div>
            <div class="muted">Issued: <?= date('d M Y', strtotime($invoice['invoice_date'])) ?> | Due: <?= date('d M Y', strtotime($invoice['due_date'])) ?></div>
        </td>
    </tr>
</table>
<div class="line"></div>
<table style="margin-bottom:14px;">
    <tr>
        <td width="55%">
            <div class="muted">BILLED TO</div>
            <strong><?= inv_esc($invoice['client_company'] ?: $invoice['client_name']) ?></strong><br>
            <span class="muted"><?= inv_esc($invoice['client_email']) ?><?= !empty($invoice['client_gstin']) ? ' | GSTIN: ' . inv_esc($invoice['client_gstin']) : '' ?></span>
        </td>
        <td width="45%" class="text-right">
            <div class="muted">AMOUNT DUE</div>
            <div style="font-size:14pt; font-weight:bold;"><?= inv_money($invoice['balance_due'], $cur) ?></div>
        </td>
    </tr>
</table>
<table class="items">
    <thead>
        <tr>
            <th width="6%">#</th>
            <th width="42%">Description</th>
            <th width="10%">HSN/SAC</th>
            <th width="8%" class="text-right">Qty</th>
            <th width="14%" class="text-right">Unit Price</th>
            <th width="20%" class="text-right">Total</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($invoice['items'] as $idx => $item): ?>
        <tr>
            <td><?= $idx + 1 ?></td>
            <td><strong><?= inv_esc($item['service_name']) ?></strong><?= !empty($item['description']) ? '<br><span class="muted">' . inv_esc($item['description']) . '</span>' : '' ?></td>
            <td><?= inv_esc($item['hsn_sac_code'] ?: '-') ?></td>
            <td class="text-right"><?= number_format((float)$item['quantity'], 2) ?></td>
            <td class="text-right"><?= inv_money($item['unit_price'], $cur) ?></td>
            <td class="text-right"><?= inv_money($item['line_total'], $cur) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<table style="margin-top:14px; page-break-inside:avoid;">
    <tr>
        <td width="55%" style="vertical-align:top;">
            <div class="muted"><strong>In Words:</strong> <?= inv_esc($invoice['amount_in_words']) ?></div>
            <?php if (!empty($upiString)): ?>
                <div style="margin-top:8px;"><barcode code="<?= inv_esc($upiString) ?>" type="QR" size="0.8" error="M" /></div>
            <?php endif; ?>
        </td>
        <td width="45%">
            <table class="totals">
                <tr><td>Subtotal</td><td class="text-right"><?= inv_money($invoice['subtotal'], $cur) ?></td></tr>
                <?php if ((float)$invoice['tax_total'] > 0): ?>
                <tr><td>Total Tax (GST)</td><td class="text-right"><?= inv_money($invoice['tax_total'], $cur) ?></td></tr>
                <?php endif; ?>
                <tr class="grand"><td>Total</td><td class="text-right"><?= inv_money($invoice['grand_total'], $cur) ?></td></tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
