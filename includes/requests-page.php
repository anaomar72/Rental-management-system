<?php
// The Rental Requests page. landlord/requests.php and admin/requests.php set $landlordId and $listPath, then include this.
// $landlordId null means the requests of every landlord.
const REQUESTS_PER_PAGE = 10;
$tabs = ['all' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'completed' => 'Completed'];
$status = is_string($_GET['status'] ?? null) && isset($tabs[$_GET['status']]) ? $_GET['status'] : 'all';
$search = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 100) : '';
$filter = ['status' => $status, 'q' => $search];

$owner = $landlordId === null ? [] : ['p.landlord_id' => $landlordId];
$counts = countRequests($landlordId, $search);
$total = $counts[$status] ?? 0;
$page = min(max(1, toId($_GET['page'] ?? '')), max(1, (int) ceil($total / REQUESTS_PER_PAGE)));
$requests = findRequests($owner + ($status === 'all' ? [] : ['r.status' => $status]), $search, REQUESTS_PER_PAGE, $page);

// The request shown on the right: the one that was clicked, or the first in the list.
$selected = findRequests($owner + ['r.id' => toId($_GET['id'] ?? '')], '', 1)[0] ?? $requests[0] ?? null;

$listLink = fn (array $change): string => e(url($listPath . '?' . http_build_query($change + $filter)));

$pageTitle = 'Rental Requests';
$activePage = 'requests';
require __DIR__ . '/app-header.php';
?>
<?= pageHeading('Rental requests', 'Review each request, then approve or reject it. The tenant is told straight away.') ?>

<div style="display:flex;flex-wrap:wrap;gap:24px;align-items:flex-start"><section style="<?= CARD_STYLE ?>flex:2.5 1 520px;min-width:0;overflow:hidden"><div style="padding:14px 24px 0;border-bottom:1px solid #E5E3DC"><nav style="display:flex;flex-wrap:wrap;gap:4px" aria-label="Filter by status">
<?php foreach ($tabs as $key => $text): ?>
<a href="<?= $listLink(['status' => $key]) ?>"<?= $status === $key ? ' aria-current="true"' : '' ?> style="min-height:44px;padding:0 14px;border-bottom:2px solid <?= $status === $key ? '#C5A46D' : 'transparent' ?>;color:<?= $status === $key ? '#14243A' : '#586374' ?>;font:600 14px Inter,sans-serif;text-decoration:none;display:flex;gap:8px;align-items:center"><?= $text ?><span style="font-weight:500;color:#586374"><?= $counts[$key] ?? 0 ?></span></a>
<?php endforeach; ?>
</nav></div>
<form method="get" style="padding:18px 24px;display:flex;flex-wrap:wrap;gap:12px"><input type="hidden" name="status" value="<?= $status ?>"><div style="flex:1 1 260px"><span style="position:relative;display:block"><label for="rs" class="sr">Search requests</label><input id="rs" name="q" type="search" class="fld" placeholder="Search by tenant or property" value="<?= e($search) ?>" style="<?= FIELD_STYLE ?>padding-left:42px"><span style="position:absolute;left:14px;top:14px;pointer-events:none;color:#586374"><?= icon('search', 18) ?></span></span></div></form>
<?php if ($requests): ?>
<div class="scr" style="overflow-x:auto"><table class="t" style="width:100%;min-width:600px"><thead><tr>
<?php foreach (['Tenant' => 30, 'Property' => 31, 'Requested' => 17, 'Status' => 15] as $heading => $width): ?>
<th scope="col" style="<?= TABLE_HEADING_STYLE ?>width:<?= $width ?>%"><?= $heading ?></th>
<?php endforeach; ?>
<th scope="col" style="<?= TABLE_HEADING_STYLE ?>width:7%"><span class="sr">Open</span></th></tr></thead><tbody>
<?php foreach ($requests as $request): ?>
<?php
    $tenantName = $request['tenant_first'] . ' ' . $request['tenant_last'];
    $rowStyle = TABLE_CELL_STYLE . 'background:' . ($request['id'] === $selected['id'] ? '#F5F8F7' : 'transparent') . ';';
    $sentThisYear = substr($request['created_at'], 0, 4) === date('Y');
?>
<tr class="rw"><th scope="row" style="<?= $rowStyle ?>"><div style="display:flex;align-items:center;gap:11px;font-weight:600;color:#14243A"><span aria-hidden="true" style="width:36px;height:36px;flex:none;border-radius:50%;background:#E8ECF2;display:flex;align-items:center;justify-content:center;font-size:13px"><?= e(initials($request['tenant_first'], $request['tenant_last'])) ?></span><?= e($tenantName) ?></div></th><td style="<?= $rowStyle ?>"><div style="display:flex;align-items:center;gap:12px"><?php if ($request['cover']): ?><img src="<?= e(url($request['cover'])) ?>" alt="" style="width:42px;height:34px;object-fit:cover;border-radius:4px"><?php endif; ?><?= e($request['title']) ?></div></td><td style="<?= $rowStyle ?>color:#586374"><?= date($sentThisYear ? 'j M' : 'j M Y', strtotime($request['created_at'])) ?></td><td style="<?= $rowStyle ?>"><?= statusBadge($request['status']) ?></td><td style="<?= $rowStyle ?>padding-top:8px;padding-bottom:8px"><a class="ib" href="<?= $listLink(['id' => $request['id'], 'page' => $page]) ?>#request-details" aria-label="Open request from <?= e($tenantName) ?>" style="width:44px;height:44px;border-radius:6px;color:#14243A;display:flex;align-items:center;justify-content:center"><?= icon('right', 18) ?></a></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php else: ?>
<?= emptyState('requests', 'No requests here', $search === '' ? 'When a tenant asks to rent a property, the request appears in this list.' : 'Nothing matches your search. Try another name.') ?>
<?php endif; ?>
<div style="padding:16px 24px;border-top:1px solid #E5E3DC;font-size:13.5px;color:#586374"><?= pagination($page, REQUESTS_PER_PAGE, $total, $listPath, $filter) ?: 'Showing ' . $total . ($total === 1 ? ' request' : ' requests') ?></div></section>

<?php if ($selected): ?>
<?php
    $tenantName = $selected['tenant_first'] . ' ' . $selected['tenant_last'];
    $rows = ($landlordId === null ? ['Landlord' => $selected['landlord_name']] : []) + [
        'Monthly rent' => money($selected['rent']),
        'Move-in date' => shortDate($selected['move_in_date']),
        'Lease term'   => $selected['term_months'] . ' months',
        'Requested on' => shortDate($selected['created_at']),
    ];
    // Contact details are shared once the request is approved.
    if (in_array($selected['status'], ['approved', 'completed'], true)) {
        $rows += ['Tenant email' => $selected['tenant_email'], 'Tenant phone' => $selected['tenant_phone']];
    }
?>
<aside id="request-details" aria-label="Request details" style="<?= CARD_STYLE ?>flex:1 1 320px;min-width:0;overflow:hidden"><?php if ($selected['cover']): ?><img src="<?= e(url($selected['cover'])) ?>" alt="<?= e($selected['title']) ?>, exterior" style="display:block;width:100%;aspect-ratio:16 / 9;object-fit:cover"><?php endif; ?><div style="padding:22px 24px 24px;display:flex;flex-direction:column;gap:18px"><div style="display:flex;justify-content:space-between;gap:12px;align-items:flex-start"><div style="min-width:0;overflow-wrap:anywhere"><h2 style="margin:0;<?= TITLE_FONT ?>font-size:20px;color:#14243A"><?= e($selected['title']) ?></h2><p style="margin:4px 0 0;font-size:14px;color:#586374">Requested by <?= e($tenantName) ?></p></div><?= statusBadge($selected['status']) ?></div>
<dl style="margin:0">
<?php foreach ($rows as $label => $value): ?>
<div style="display:flex;justify-content:space-between;gap:16px;padding:12px 0;border-top:1px solid #E5E3DC;font-size:14px"><dt style="color:#586374"><?= $label ?></dt><dd style="margin:0;min-width:0;overflow-wrap:anywhere;font-weight:600;color:#14243A;text-align:right"><?= e($value) ?></dd></div>
<?php endforeach; ?>
</dl>
<?php foreach (['Message from tenant' => $selected['message'], 'Reason given' => $selected['rejection_reason']] as $label => $text): ?>
<?php if ($text !== null): ?>
<div style="padding:16px 18px;border-radius:8px;background:#FAF9F6"><div style="font-size:12.5px;font-weight:600;color:#586374"><?= $label ?></div><p style="margin:7px 0 0;font-size:14.5px;line-height:1.6;white-space:pre-line;overflow-wrap:anywhere"><?= e($text) ?></p></div>
<?php endif; ?>
<?php endforeach; ?>
<?php if ($selected['status'] === 'pending'): ?>
<div style="display:flex;flex-wrap:wrap;gap:10px"><button type="button" class="bs" data-open-dialog="reject-dialog" data-fill-id="<?= $selected['id'] ?>" data-fill-text="<?= e($tenantName) ?> will be told that this request was not accepted." style="<?= buttonStyle('secondary') ?>flex:1;color:#9C3B34">Reject</button><button type="button" class="bt" data-open-dialog="approve-dialog" data-fill-id="<?= $selected['id'] ?>" data-fill-text="<?= e($tenantName . ' will be told that ' . $selected['title'] . ' is theirs from ' . shortDate($selected['move_in_date'])) ?>. Other open requests for this property stay pending until the lease is accepted." style="<?= buttonStyle('teal') ?>flex:2"><?= icon('check', 18) ?>Approve request</button></div>
<?php elseif ($selected['status'] === 'approved'): ?>
<p style="margin:0;font-size:14px;line-height:1.5;color:#586374">Waiting for <?= e($selected['tenant_first']) ?> to accept the lease.</p><button type="button" class="bs" data-open-dialog="reject-dialog" data-fill-id="<?= $selected['id'] ?>" data-fill-text="<?= e($tenantName) ?> will be told that the approval was cancelled. The home can then go to someone else." style="<?= buttonStyle('secondary') ?>color:#9C3B34">Cancel approval</button>
<?php endif; ?>
</div></aside>
<?php endif; ?>
</div>

<?php if ($selected): ?>
<?php
    $listFilter = http_build_query($filter + ['page' => $page]);
    $isCancel = $selected['status'] === 'approved';
    require __DIR__ . '/decide-dialogs.php';
?>
<?php endif; ?>
<?php
require __DIR__ . '/app-footer.php';
