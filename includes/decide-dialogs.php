<?php
// The questions "Approve this request?" and "Reject this request?". Buttons open them with data-fill-id and data-fill-text.
// Needs $listFilter (where to return to) and $isCancel (true when an approval is being cancelled).
$hidden = '<input type="hidden" name="id" data-fill="id"><input type="hidden" name="list_filter" value="' . e($listFilter) . '">';
?>
<?= dialogStart('approve-dialog', 'check', 'good', 'Approve this request?', '', 'actions/request-decide.php') . $hidden ?>
<div style="<?= DIALOG_BUTTONS_STYLE ?>"><button type="button" class="bs" data-close-dialog style="<?= buttonStyle('secondary') ?>">Cancel</button><button type="submit" name="decision" value="approve" class="bt" style="<?= buttonStyle('teal') ?>">Approve request</button></div></form></dialog>
<?= dialogStart('reject-dialog', 'close', 'bad', $isCancel ? 'Cancel this approval?' : 'Reject this request?', '', 'actions/request-decide.php') . $hidden ?>
<label for="why" style="<?= LABEL_STYLE ?>;display:block;margin:16px 0 7px">Reason (optional)</label><textarea id="why" name="reason" class="fld" rows="3" maxlength="<?= MAX_REASON ?>" placeholder="For example, the dates do not match" style="<?= FIELD_STYLE ?>height:auto;padding:12px 14px;line-height:1.5;resize:vertical"></textarea>
<div style="<?= DIALOG_BUTTONS_STYLE ?>"><button type="button" class="bs" data-close-dialog style="<?= buttonStyle('secondary') ?>"><?= $isCancel ? 'Keep approval' : 'Cancel' ?></button><button type="submit" name="decision" value="reject" class="bd" style="<?= buttonStyle('danger') ?>"><?= $isCancel ? 'Cancel approval' : 'Reject request' ?></button></div></form></dialog>
