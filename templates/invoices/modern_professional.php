<?php
require_once __DIR__ . '/_shared_helpers.php';
$cur = $invoice['currency'] ?: 'INR';
$compName = $invoice['comp_legal_name'] ?: $invoice['comp_trade_name'];
$addr = $invoice['client_address'] ?? [];
$payStatus = strtoupper(str_replace('_', ' ', (string)$invoice['payment_status']));
$statusColor = match ($invoice['payment_status']) {
    'paid' => '#16a34a',
    'partially_paid' => '#d97706',
    'cancelled' => '#6b7280',
    default => '#dc2626',
};
$docTitle = match ($invoice['invoice_type']) {
    'credit_note' => 'CREDIT NOTE',
    default => 'PROFORMA',
};
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    body {
        font-family: DejaVu Sans, sans-serif;
        font-size: 9.5pt;
        color: #111827;
        line-height: 1.5;
        margin: 0;
        padding: 0;
    }
    @media screen {
        body {
            padding: 36px 42px;
            background: #ffffff;
            max-width: 820px;
            margin: 0 auto;
        }
    }
    table { width: 100%; border-collapse: collapse; }
    .text-right { text-align: right; }
    .text-center { text-align: center; }
    .muted { color: #4b5563; font-size: 9pt; }

    .doc-title {
        font-size: 20pt;
        font-weight: bold;
        color: #111827;
        letter-spacing: 0.4px;
        line-height: 1.1;
    }
    .doc-num {
        font-size: 10pt;
        color: #4b5563;
        margin-top: 3px;
    }
    .doc-status {
        font-size: 9.5pt;
        font-weight: bold;
        color: <?= $statusColor ?>;
        margin-top: 2px;
    }

    .items-tbl { margin-top: 26px; }
    .items-tbl thead th {
        background: #f1f5f9;
        color: #111827;
        font-weight: normal;
        font-size: 9pt;
        padding: 9px 10px;
        text-align: left;
    }
    .items-tbl thead th.text-right { text-align: right; }
    .items-tbl tbody td {
        padding: 10px;
        border-bottom: 1px solid #e5e7eb;
        vertical-align: top;
        font-size: 9pt;
    }

    .totals-wrap {
        margin-top: 26px;
        page-break-inside: avoid;
    }
    .totals-tbl td {
        padding: 5px 10px;
        font-size: 9.2pt;
    }
    .totals-highlight td {
        background: #f1f5f9;
        font-weight: bold;
        padding: 8px 10px;
        font-size: 9.5pt;
    }

    .words-line {
        margin-top: 24px;
        text-align: center;
        font-weight: bold;
        font-size: 9.5pt;
        color: #111827;
        page-break-inside: avoid;
    }

    .section-block {
        margin-top: 22px;
        font-size: 9pt;
        color: #1f2937;
        page-break-inside: avoid;
    }
    .section-heading {
        font-weight: bold;
        color: #111827;
        margin-bottom: 4px;
    }
    .sig-block {
        margin-top: 38px;
        font-size: 9pt;
        color: #1f2937;
        page-break-inside: avoid;
    }
</style>
</head>
<body>

<table>
    <tr>
        <td width="55%" style="vertical-align:top;">
            <?php
            $logoAbs = !empty($invoice['comp_logo']) ? STORAGE_PATH . '/uploads/' . basename((string)$invoice['comp_logo']) : '';
            if ($logoAbs !== '' && is_file($logoAbs)):
                $logoMime = mime_content_type($logoAbs) ?: 'image/png';
                $logoData = 'data:' . $logoMime . ';base64,' . base64_encode((string)file_get_contents($logoAbs));
            ?>
                <img src="<?= $logoData ?>" style="max-height:90px; max-width:240px; height:auto;">
            <?php else: ?>
                <div style="font-size:18pt; font-weight:bold; color:<?= inv_esc($invoice['comp_brand_color'] ?: '#1e3a8a') ?>;">
                    <?= inv_esc($invoice['comp_trade_name'] ?: $compName) ?>
                </div>
            <?php endif; ?>
        </td>
        <td width="45%" class="text-right" style="vertical-align:top;">
            <div class="doc-title"><?= $docTitle ?></div>
            <div class="doc-num"># <?= inv_esc($invoice['invoice_number']) ?></div>
            <div class="doc-status"><?= inv_esc($payStatus) ?></div>
        </td>
    </tr>
</table>

<table style="margin-top:26px;">
    <tr>
        <td width="55%" style="vertical-align:top;">
            <div style="font-weight:bold; font-size:10pt; color:#111827;"><?= inv_esc($compName) ?></div>
            <div class="muted">
                <?= inv_esc($invoice['comp_addr1']) ?><?= !empty($invoice['comp_addr2']) ? ', ' . inv_esc($invoice['comp_addr2']) : '' ?><br>
                <?= inv_esc($invoice['comp_city']) ?> <?= inv_esc($invoice['comp_state']) ?> <?= inv_esc($invoice['comp_postal']) ?><br>
                <?php if (!empty($invoice['comp_phone'])): ?><?= inv_esc($invoice['comp_phone']) ?><br><?php endif; ?>
                <?php if (!empty($invoice['comp_gstin'])): ?>GSTIN: <?= inv_esc($invoice['comp_gstin']) ?><?php endif; ?>
            </div>
        </td>
        <td width="45%" class="text-right" style="vertical-align:top;">
            <div style="font-weight:bold; font-size:9.5pt; color:#111827;">Bill To:</div>
            <div style="font-weight:bold; font-size:9.5pt;"><?= inv_esc($invoice['client_company'] ?: $invoice['client_name']) ?></div>
            <div class="muted">
                <?php if (!empty($addr['address_line1'])): ?><?= inv_esc($addr['address_line1']) ?><br><?php endif; ?>
                <?php
                    $locParts = array_filter([$addr['city'] ?? '', $invoice['client_state'] ?? '', $addr['postal_code'] ?? '']);
                    if (!empty($locParts)) {
                        echo inv_esc(implode(', ', $locParts)) . '<br>';
                    }
                ?>
                <?php if (!empty($invoice['client_gstin'])): ?>GSTIN: <?= inv_esc($invoice['client_gstin']) ?><br><?php endif; ?>
                <?php if (!empty($invoice['client_email'])): ?><?= inv_esc($invoice['client_email']) ?><?php endif; ?>
            </div>
            <div style="margin-top:14px; font-size:9pt; color:#111827;">
                Invoice Date: <?= date('d-m-Y', strtotime($invoice['invoice_date'])) ?><br>
                Due Date: <?= date('d-m-Y', strtotime($invoice['due_date'])) ?>
            </div>
        </td>
    </tr>
</table>

<table class="items-tbl">
    <thead>
        <tr>
            <th width="6%">#</th>
            <th width="40%">Item</th>
            <th width="10%" class="text-right">Qty</th>
            <th width="14%" class="text-right">Rate</th>
            <th width="15%" class="text-right">Tax</th>
            <th width="15%" class="text-right">Amount</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($invoice['items'] as $idx => $item): ?>
        <tr>
            <td><?= $idx + 1 ?></td>
            <td>
                <strong><?= inv_esc($item['service_name']) ?></strong>
                <?php if (!empty($item['description'])): ?><br><span class="muted"><?= nl2br(inv_esc($item['description'])) ?></span><?php endif; ?>
            </td>
            <td class="text-right"><?= (float)$item['quantity'] == (int)$item['quantity'] ? (int)$item['quantity'] : number_format((float)$item['quantity'], 2) ?></td>
            <td class="text-right"><?= number_format((float)$item['unit_price'], 2) ?></td>
            <td class="text-right">
                <?php if (!$invoice['is_gst_applicable'] || (float)$item['gst_rate'] <= 0): ?>
                    0%
                <?php elseif ((float)$item['igst_amount'] > 0): ?>
                    IGST <?= number_format((float)$item['igst_rate'], 2) ?>%
                <?php else: ?>
                    CGST <?= number_format((float)$item['cgst_rate'], 2) ?>%<br>
                    SGST <?= number_format((float)$item['sgst_rate'], 2) ?>%
                <?php endif; ?>
            </td>
            <td class="text-right"><?= number_format((float)$item['taxable_amount'], 2) ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<table class="totals-wrap">
    <tr>
        <td width="58%"></td>
        <td width="42%">
            <table class="totals-tbl">
                <tr>
                    <td class="text-right"><strong>Sub Total</strong></td>
                    <td class="text-right"><?= inv_money($invoice['taxable_amount'], $cur) ?></td>
                </tr>
                <?php if ((float)$invoice['discount_total'] > 0): ?>
                <tr>
                    <td class="text-right"><strong>Discount</strong></td>
                    <td class="text-right">-<?= inv_money($invoice['discount_total'], $cur) ?></td>
                </tr>
                <?php endif; ?>
                <?php
                $firstGst = (float)($invoice['items'][0]['gst_rate'] ?? 0);
                $halfGst = number_format($firstGst / 2, 2);
                $fullGst = number_format($firstGst, 2);
                ?>
                <?php if ((float)$invoice['cgst_amount'] > 0): ?>
                <tr>
                    <td class="text-right"><strong>CGST<?= $firstGst > 0 ? " ({$halfGst}%)" : '' ?></strong></td>
                    <td class="text-right"><?= inv_money($invoice['cgst_amount'], $cur) ?></td>
                </tr>
                <tr>
                    <td class="text-right"><strong>SGST<?= $firstGst > 0 ? " ({$halfGst}%)" : '' ?></strong></td>
                    <td class="text-right"><?= inv_money($invoice['sgst_amount'], $cur) ?></td>
                </tr>
                <?php endif; ?>
                <?php if ((float)$invoice['igst_amount'] > 0): ?>
                <tr>
                    <td class="text-right"><strong>IGST<?= $firstGst > 0 ? " ({$fullGst}%)" : '' ?></strong></td>
                    <td class="text-right"><?= inv_money($invoice['igst_amount'], $cur) ?></td>
                </tr>
                <?php endif; ?>
                <tr class="totals-highlight">
                    <td class="text-right">Total</td>
                    <td class="text-right"><?= inv_money($invoice['grand_total'], $cur) ?></td>
                </tr>
                <tr class="totals-highlight">
                    <td class="text-right">Amount Due</td>
                    <td class="text-right"><?= inv_money($invoice['balance_due'], $cur) ?></td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<div class="words-line">
    With words: <?= inv_esc($invoice['amount_in_words']) ?>
</div>

<?php if (!empty($invoice['bank_name']) || !empty($invoice['bank_account_number']) || !empty($invoice['notes']) || !empty($upiString)): ?>
<table class="section-block">
    <tr>
        <td width="75%" style="vertical-align:top;">
            <div class="section-heading">Note:</div>
            <?php if (!empty($invoice['notes'])): ?>
                <div style="margin-bottom:6px;"><?= nl2br(inv_esc($invoice['notes'])) ?></div>
            <?php endif; ?>
            <?php if (!empty($invoice['bank_name']) || !empty($invoice['bank_account_number'])): ?>
                <div>
                    Vispan bank details:<br>
                    <?php if (!empty($invoice['bank_account_name'])): ?>Primary holder's name: <?= inv_esc($invoice['bank_account_name']) ?><br><?php endif; ?>
                    <?php if (!empty($invoice['bank_account_number'])): ?>Account Number: <?= inv_esc($invoice['bank_account_number']) ?><br>Account Type: Current Account<br><?php endif; ?>
                    <?php if (!empty($invoice['bank_name'])): ?>Bank: <?= inv_esc($invoice['bank_name']) ?><br><?php endif; ?>
                    <?php if (!empty($invoice['bank_ifsc'])): ?>IFSC: <?= inv_esc($invoice['bank_ifsc']) ?><br><?php endif; ?>
                    <?php if (!empty($invoice['bank_branch'])): ?>Branch: <?= inv_esc($invoice['bank_branch']) ?><br><?php endif; ?>
                    <?php if (!empty($invoice['upi_id'])): ?>UPI ID: <?= inv_esc($invoice['upi_id']) ?><?php endif; ?>
                </div>
            <?php endif; ?>
        </td>
        <td width="25%" class="text-right" style="vertical-align:top;">
            <?php if (!empty($upiString)): ?>
                <barcode code="<?= inv_esc($upiString) ?>" type="QR" size="0.8" error="M" />
                <div class="muted" style="font-size:7.5pt;">Scan to Pay via UPI</div>
            <?php endif; ?>
        </td>
    </tr>
</table>
<?php endif; ?>

<?php if (!empty($invoice['terms_conditions'])): ?>
<div class="section-block">
    <div class="section-heading">Terms &amp; Conditions:</div>
    <div><?= nl2br(inv_esc($invoice['terms_conditions'])) ?></div>
</div>
<?php endif; ?>

<div class="sig-block">
    <?php
    $sigAbs = !empty($invoice['comp_signature']) ? STORAGE_PATH . '/uploads/' . basename((string)$invoice['comp_signature']) : '';
    if ($sigAbs !== '' && is_file($sigAbs)):
        $sigMime = mime_content_type($sigAbs) ?: 'image/png';
        $sigData = 'data:' . $sigMime . ';base64,' . base64_encode((string)file_get_contents($sigAbs));
    ?>
        <img src="<?= $sigData ?>" style="max-height:40px;"><br>
    <?php endif; ?>
    Authorized Signature _________________________
</div>

</body>
</html>
