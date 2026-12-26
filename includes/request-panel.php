<?php
// The box under the price on Property Details. What it shows depends on who is looking.
// property.php sets $home, $currentUser, $isOwner, $isStaff, $openRequest, $requestValues and $requestErrors.
$isTenant = $currentUser !== null && $currentUser['role'] === 'tenant';
$headingStyle = 'margin:0 0 8px;' . TITLE_FONT . 'font-size:18px;color:#14243A';
$textStyle = 'margin:0;font-size:14.5px;line-height:1.6;color:#586374';
?>
<?php if ($openRequest): ?>
<?php $isApproved = $openRequest['status'] === 'approved'; ?>
<div style="display:flex;flex-direction:column;gap:12px;align-items:flex-start"><?= statusBadge($openRequest['status']) ?><h2 style="margin:4px 0 0;<?= TITLE_FONT ?>font-size:20px;color:#14243A"><?= $isApproved ? 'Your request is approved' : 'Your request is with ' . e($home['first_name']) ?></h2><p style="<?= $textStyle ?>;margin-bottom:8px"><?= $isApproved ? 'Read the lease, then accept it to make this home yours.' : 'You will see the answer under My requests.' ?></p>
<?php if ($isApproved): ?>
<a class="bt" href="<?= url('tenant/lease.php?id=' . $openRequest['id']) ?>" style="<?= buttonStyle('teal') ?>">Review lease</a>
<?php else: ?>
<a class="bp" href="<?= url('tenant/requests.php') ?>" style="<?= buttonStyle('primary') ?>">Go to my requests</a>
<?php endif; ?>
<button type="button" class="ln" data-open-dialog="withdraw-dialog" data-fill-id="<?= $openRequest['id'] ?>" data-fill-text="<?= e($home['first_name'] . ' ' . $home['last_name'] . ' will be told that you no longer want ' . $home['title']) ?>." style="min-height:44px;padding:0;border:0;background:transparent;color:#285F5C;font:600 14px/1 Inter,sans-serif;cursor:pointer">Withdraw request</button></div>
<?php elseif ($isTenant && $home['is_listed']): ?>
<?php
    $earliest = earliestMoveIn($home);
    $latest = addMonths($earliest, 12);
    $hint = $earliest > date('Y-m-d') ? 'From ' . longDate($earliest) : 'Any day from today';
?>
<form method="post" action="<?= url('property.php?id=' . $home['id']) ?>" data-check="" style="display:flex;flex-direction:column;gap:12px"><?= csrfField() ?><h2 style="margin:0 0 4px;<?= TITLE_FONT ?>font-size:18px;color:#14243A">Request to rent</h2>
<?= textField('move_in_date', 'Move-in date', $requestValues['move_in_date'], $requestErrors['move_in_date'] ?? '', ['type' => 'date', 'flex' => '0 0 auto', 'hint' => $hint, 'rules' => 'required min="' . $earliest . '" max="' . $latest . '"', 'message' => 'Choose a date from ' . longDate($earliest) . ' to ' . longDate($latest) . '.']) ?>
<div style="display:flex;flex-direction:column;gap:7px"><label for="term" style="<?= LABEL_STYLE ?>">Lease term</label><span style="position:relative;display:block"><select id="term" name="term_months" class="fld" style="<?= FIELD_STYLE ?>appearance:none;padding-right:38px">
<?php foreach (LEASE_TERMS as $months): ?>
<option value="<?= $months ?>"<?= $requestValues['term_months'] === (string) $months ? ' selected' : '' ?>><?= $months ?> months</option>
<?php endforeach; ?>
</select><span style="position:absolute;right:12px;top:14px;pointer-events:none;color:#586374"><?= icon('chevron', 18) ?></span></span><?php if (isset($requestErrors['term_months'])): ?><span style="font-size:13px;font-weight:500;color:#9C3B34"><?= e($requestErrors['term_months']) ?></span><?php endif; ?></div>
<div style="display:flex;flex-direction:column;gap:7px;margin-top:6px"><label for="msg" style="<?= LABEL_STYLE ?>">Message to the landlord<?= OPTIONAL_TEXT ?></label><textarea id="msg" name="message" class="fld" rows="4" maxlength="<?= MAX_MESSAGE ?>" placeholder="Who will live here, and why you like this home" style="<?= FIELD_STYLE ?>height:auto;padding:12px 14px;line-height:1.5;resize:vertical"><?= e($requestValues['message']) ?></textarea><?php if (isset($requestErrors['message'])): ?><span style="font-size:13px;font-weight:500;color:#9C3B34"><?= e($requestErrors['message']) ?></span><?php endif; ?></div>
<button type="submit" class="bt" style="<?= buttonStyle('teal') ?>min-height:50px;font-size:15px;margin-top:6px"><span class="spin" aria-hidden="true" hidden></span><span data-button-text data-busy-text="Sending">Send request</span></button><p style="margin:0;font-size:13px;line-height:1.5;color:#586374">You are not committed until you sign a lease.</p></form>
<?php else: ?>
<?php
    [$heading, $text] = match (true) {
        $isOwner              => ['This is your listing', 'Tenants see a request form here.'],
        !$home['is_listed']   => ['Not taking requests', 'This home is closed to new requests at the moment.'],
        $currentUser === null => ['Request to rent', 'Sign in with a tenant account to send a request. You are not committed until you sign a lease.'],
        default               => ['Request to rent', 'Only tenant accounts can send a request.'],
    };
?>
<h2 style="<?= $headingStyle ?>"><?= $heading ?></h2><p style="<?= $textStyle ?>"><?= $text ?></p>
<?php if ($isStaff && $home['status'] !== 'archived'): ?>
<a class="bp" href="<?= url($currentUser['role'] . '/property-form.php?id=' . $home['id']) ?>" style="<?= buttonStyle('primary') ?>margin-top:18px;width:100%">Edit property</a>
<?php elseif ($currentUser === null && $home['is_listed']): ?>
<a class="bt" href="<?= url('login.php?home=' . $home['id']) ?>" style="<?= buttonStyle('teal') ?>min-height:50px;font-size:15px;margin-top:18px;width:100%">Sign in to request</a><p style="margin:14px 0 0;font-size:14px;color:#586374">New to EstateFlow? <a class="ln" href="<?= url('register.php') ?>" style="font-weight:600;text-decoration:none">Create account</a></p>
<?php endif; ?>
<?php endif; ?>
