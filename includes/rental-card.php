<?php // A lease on a navy card. Needs $rental and $isSmall (true on the dashboard). ?>
<?php
    $state = rentalState($rental);
    $daysBetween = fn (string $from, string $to): int => (int) date_diff(date_create($from), date_create($to))->format('%r%a');
    $allDays = $daysBetween($rental['start_date'], $rental['end_date']) + 1;
    $usedDays = $state === 'upcoming' ? 0 : $daysBetween($rental['start_date'], date('Y-m-d')) + 1;
    $daysText = $state === 'upcoming'
        ? 'Starts in ' . $daysBetween(date('Y-m-d'), $rental['start_date']) . ' days'
        : ($allDays - $usedDays) . ' days left';
    $payment = nextPaymentDate($rental);
    $facts = [
        'Monthly rent'   => money($rental['monthly_rent']),
        'Next payment'   => $payment === null ? 'None left' : date('j F', strtotime($payment)),
        'Landlord'       => $rental['landlord_name'],
    ];
    if (!$isSmall) {
        $facts += ['Landlord email' => $rental['landlord_email'], 'Landlord phone' => $rental['landlord_phone']];
    }
    $labelStyle = 'font-size:13px;color:#BAC4D1';
    $valueStyle = 'margin:6px 0 0;font-size:16px;font-weight:600;color:#fff;overflow-wrap:anywhere';
?>
<section style="flex:1 1 420px;<?= $isSmall ? '' : 'max-width:760px;' ?>min-width:0;border-radius:10px;overflow:hidden;background:#14243A;display:flex;flex-direction:column"><?php if ($rental['cover']): ?><img src="<?= e(url($rental['cover'])) ?>" alt="<?= e($rental['title']) ?>, exterior" style="display:block;width:100%;height:<?= $isSmall ? '130px;flex:1 0 130px' : '220px' ?>;object-fit:cover;object-position:50% 38%"><?php endif; ?><div style="padding:26px 28px;display:flex;flex-direction:column;gap:20px<?= $isSmall ? '' : ';flex:1' ?>"><div style="display:flex;justify-content:space-between;gap:12px;align-items:flex-start"><div style="min-width:0;overflow-wrap:anywhere"><h2 style="margin:0;font-size:14px;font-weight:500;color:#BAC4D1"><?= $state === 'upcoming' ? 'Next rental' : 'Current rental' ?></h2><div style="margin-top:8px;<?= TITLE_FONT ?>font-size:24px;letter-spacing:-.02em;color:#fff"><?= e($rental['title']) ?></div><div style="margin-top:6px;font-size:14px;color:#BAC4D1"><?= e($isSmall ? shortPlace($rental) : fullPlace($rental)) ?></div></div><?= statusBadge($state) ?></div>
<dl style="margin:0;display:flex;flex-wrap:wrap;gap:18px">
<?php foreach ($facts as $label => $value): ?>
<div style="flex:1 1 <?= $isSmall ? 130 : 200 ?>px;min-width:0"><dt style="<?= $labelStyle ?>"><?= $label ?></dt><dd style="<?= $valueStyle ?>"><?= e($value) ?></dd></div>
<?php endforeach; ?>
</dl>
<div style="margin-top:auto"><div role="img" aria-label="<?= $usedDays ?> of <?= $allDays ?> days of the lease used" style="height:8px;border-radius:4px;background:rgba(255,255,255,.16);overflow:hidden"><div style="width:<?= round($usedDays / $allDays * 100) ?>%;height:100%;background:#C5A46D;border-radius:4px"></div></div><div style="display:flex;justify-content:space-between;gap:8px;margin-top:10px;font-size:13px;color:#BAC4D1"><span><?= shortDate($rental['start_date']) ?></span><span style="color:#fff;font-weight:600"><?= $daysText ?></span><span><?= shortDate($rental['end_date']) ?></span></div></div></div></section>
