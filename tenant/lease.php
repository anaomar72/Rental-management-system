<?php
// The tenant reads the lease of an approved request, then accepts or declines it.
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/requests.php';
require __DIR__ . '/../includes/form-fields.php';
$currentUser = requireRole('tenant');

$request = findRequests(['r.id' => toId($_GET['id'] ?? ''), 'r.tenant_id' => $currentUser['id'], 'r.status' => 'approved'])[0] ?? null;
if ($request === null) {
    setFlash('error', 'There is no lease to review for that request.');
    redirect('tenant/requests.php');
}

[$start, $end] = leaseDates($request);
$rows = [
    'Home'         => $request['title'],
    'Address'      => fullPlace($request),
    'Landlord'     => $request['landlord_name'],
    'Tenant'       => $currentUser['first_name'] . ' ' . $currentUser['last_name'],
    'Monthly rent' => money($request['rent']),
    'First day'    => date('j F Y', strtotime($start)),
    'Last day'     => date('j F Y', strtotime($end)),
    'Lease term'   => $request['term_months'] . ' months',
];

$pageTitle = 'Review lease';
$pageSection = 'My Requests';
$activePage = 'requests';
require __DIR__ . '/../includes/app-header.php';
?>
<?= pageHeading('Review your lease', 'Read the details, then accept or decline. Nothing is final until you accept.') ?>
<section style="<?= CARD_STYLE ?>max-width:720px;overflow:hidden"><?php if ($request['cover']): ?><img src="<?= e(url($request['cover'])) ?>" alt="<?= e($request['title']) ?>, exterior" style="display:block;width:100%;height:220px;object-fit:cover"><?php endif; ?><div style="padding:22px 28px 28px;display:flex;flex-direction:column;gap:20px"><dl style="margin:0">
<?php foreach ($rows as $label => $value): ?>
<div style="display:flex;justify-content:space-between;gap:16px;padding:13px 0;border-bottom:1px solid #E5E3DC;font-size:14.5px"><dt style="color:#586374"><?= $label ?></dt><dd style="margin:0;min-width:0;overflow-wrap:anywhere;font-weight:600;color:#14243A;text-align:right"><?= e($value) ?></dd></div>
<?php endforeach; ?>
</dl>
<form method="post" action="<?= url('actions/lease-accept.php') ?>" style="display:flex;flex-direction:column;gap:18px"><?= csrfField() ?><input type="hidden" name="id" value="<?= $request['id'] ?>"><input type="hidden" name="rent" value="<?= e($request['rent']) ?>">
<?php if ($request['landlord_status'] === 'active'): ?>
<label style="display:flex;gap:12px;align-items:flex-start;min-height:44px;padding-top:4px;font-size:14.5px;line-height:1.5;cursor:pointer"><input type="checkbox" name="agree" value="1" required style="width:20px;height:20px;flex:none;margin:1px 0 0;accent-color:#347C78">I have read these details and I agree to rent this home for the whole lease term.</label>
<?php else: ?>
<?= formAlert(LANDLORD_NOT_ACTIVE) ?>
<?php endif; ?>
<div style="display:flex;flex-wrap:wrap;gap:10px"><?php if ($request['landlord_status'] === 'active'): ?><button type="submit" class="bt" style="<?= buttonStyle('teal') ?>min-height:50px;font-size:15px;flex:2 1 200px"><?= icon('check', 18) ?>Accept lease</button><?php endif; ?><button type="button" class="bs" data-open-dialog="withdraw-dialog" data-fill-id="<?= $request['id'] ?>" data-fill-text="<?= e($request['title']) ?> will be offered to other tenants again, and your approval ends." style="<?= buttonStyle('secondary') ?>min-height:50px;font-size:15px;flex:1 1 140px;color:#9C3B34">Decline</button></div></form></div></section>
<?php
require __DIR__ . '/../includes/withdraw-dialog.php';
require __DIR__ . '/../includes/app-footer.php';
