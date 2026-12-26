<?php
// Shows a one-time message at the bottom right, if there is one.
// The <template> is the same box, empty. api.js uses it for its own messages.
$flash = takeFlash();
$toastIcon = icon(($flash['type'] ?? 'success') === 'success' ? 'check' : 'info', 20, '#C5A46D', '2');
?>
<?php if ($flash): ?>
<div role="status" data-toast style="position:fixed;right:28px;bottom:28px;z-index:50"><div style="display:flex;align-items:center;gap:12px;min-height:56px;padding:6px 14px 6px 18px;border-radius:9px;background:#14243A;color:#fff;font-size:14.5px;box-shadow:0 20px 50px -16px rgba(20,36,58,.6)"><?= $toastIcon ?><span><?= e($flash['text']) ?></span></div></div>
<?php endif; ?>
<template id="toast-template"><div role="status" data-toast style="position:fixed;right:28px;bottom:28px;z-index:50"><div style="display:flex;align-items:center;gap:12px;min-height:56px;padding:6px 14px 6px 18px;border-radius:9px;background:#14243A;color:#fff;font-size:14.5px;box-shadow:0 20px 50px -16px rgba(20,36,58,.6)"><span data-toast-icon="success" style="display:flex"><?= icon('check', 20, '#C5A46D', '2') ?></span><span data-toast-icon="error" style="display:flex"><?= icon('info', 20, '#C5A46D', '2') ?></span><span data-toast-text></span></div></div></template>
