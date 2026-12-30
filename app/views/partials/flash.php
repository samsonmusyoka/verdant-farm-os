<?php
$flashSuccess = flash('success');
$flashError = flash('error');
$flashWarning = flash('warning');
$flashInfo = flash('info');
?>
<div class="server-flash" hidden>
    <?php if ($flashSuccess): ?><span data-flash-type="success" data-flash-message="<?= e((string) $flashSuccess) ?>"></span><?php endif; ?>
    <?php if ($flashError): ?><span data-flash-type="error" data-flash-message="<?= e((string) $flashError) ?>"></span><?php endif; ?>
    <?php if ($flashWarning): ?><span data-flash-type="warning" data-flash-message="<?= e((string) $flashWarning) ?>"></span><?php endif; ?>
    <?php if ($flashInfo): ?><span data-flash-type="info" data-flash-message="<?= e((string) $flashInfo) ?>"></span><?php endif; ?>
</div>
