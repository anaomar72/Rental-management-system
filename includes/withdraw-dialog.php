<?php // "Withdraw this request?" A button opens it with data-fill-id and data-fill-text. ?>
<?= dialogStart('withdraw-dialog', 'close', 'bad', 'Withdraw this request?', '', 'actions/request-withdraw.php') ?>
<input type="hidden" name="id" data-fill="id"><div style="<?= DIALOG_BUTTONS_STYLE ?>"><button type="button" class="bs" data-close-dialog style="<?= buttonStyle('secondary') ?>">Keep request</button><button type="submit" class="bd" style="<?= buttonStyle('danger') ?>">Withdraw request</button></div></form></dialog>
