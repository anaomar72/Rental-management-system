<?php // One of the tenant's own requests. Needs $request, $index and $showWithdraw. ?>
<?php
    $moveIn = longDate($request['move_in_date']);
    $text = match ($request['status']) {
        'approved'  => 'Approved by ' . $request['landlord_name'] . ' on ' . longDate($request['decided_at']) . '. Accept the lease to move in ' . $moveIn . '.',
        'completed' => 'Lease accepted, from ' . $moveIn,
        'rejected'  => $request['rejection_reason'] ?? 'The landlord did not accept this request.',
        'withdrawn' => 'You withdrew this request' . ($request['decided_at'] ? ' on ' . longDate($request['decided_at']) : ''),
        default     => 'Sent ' . longDate($request['created_at']) . ', from ' . $moveIn . ' for ' . $request['term_months'] . ' months',
    };
?>
<div style="display:flex;gap:16px;align-items:center;flex-wrap:wrap;padding:16px 0;border-top:<?= $index === 0 ? '0' : '1px solid #E5E3DC' ?>"><?php if ($request['cover']): ?><img src="<?= e(url($request['cover'])) ?>" alt="" style="width:84px;height:62px;border-radius:6px;object-fit:cover"><?php endif; ?><div style="flex:1 1 160px;min-width:0;overflow-wrap:anywhere"><div style="<?= TITLE_FONT ?>font-size:15.5px;color:#14243A"><a class="ln" href="<?= url('property.php?id=' . $request['property_id']) ?>" style="color:#14243A;text-decoration:none"><?= e($request['title']) ?></a></div><div style="margin-top:4px;font-size:13.5px;line-height:1.45;color:#586374"><?= e($text) ?></div></div><?= statusBadge($request['status']) ?>
<?php if ($request['status'] === 'approved'): ?>
<a class="bt" href="<?= url('tenant/lease.php?id=' . $request['id']) ?>" style="<?= buttonStyle('teal') ?>">Review lease</a>
<?php elseif ($request['status'] === 'pending' && $showWithdraw): ?>
<button type="button" class="bs" data-open-dialog="withdraw-dialog" data-fill-id="<?= $request['id'] ?>" data-fill-text="<?= e($request['landlord_name'] . ' will be told that you no longer want ' . $request['title']) ?>." style="<?= buttonStyle('secondary') ?>">Withdraw</button>
<?php endif; ?>
</div>
