<?php
use App\Core\Auth;

$user = auth_user();
$counts = $counts ?? ['announcements' => 0, 'notifications' => 0];
$farms = $farms ?? [];
$currentFarmId = Auth::currentFarmId();
?>
<header class="topbar" role="banner">
    <button type="button" class="icon-btn topbar-menu" data-sidebar-toggle aria-label="Open navigation" aria-controls="app-sidebar" aria-expanded="false"><?= icon('menu') ?></button>
    <form class="topbar-search" action="<?= e(url('/search')) ?>" method="get" role="search">
        <?= icon('search') ?>
        <input type="search" name="q" placeholder="Search crops, plots, tasks, people…" aria-label="Global search" value="<?= e((string) ($_GET['q'] ?? '')) ?>" autocomplete="off">
        <kbd>/</kbd>
    </form>
    <div class="topbar-actions">
        <?php $canAddFarm = can('farms.manage'); ?>
        <?php if (count($farms) > 1 || ($farms && $canAddFarm)): ?>
            <form class="farm-switcher" method="post" action="<?= e(url('/switch-farm')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="_method" value="POST">
                <label class="sr-only" for="farm-switch">Active farm</label>
                <span class="farm-switcher-icon"><?= icon('home') ?></span>
                <select id="farm-switch" name="farm_id" data-auto-submit aria-label="Switch active farm">
                    <?php foreach ($farms as $farm): ?>
                        <option value="<?= (int) $farm['id'] ?>"<?= (int) $farm['id'] === (int) $currentFarmId ? ' selected' : '' ?>><?= e($farm['name']) ?></option>
                    <?php endforeach; ?>
                    <?php if ($canAddFarm): ?>
                        <option value="add" data-redirect="/admin/ops/farms/create">+ Add farm…</option>
                    <?php endif; ?>
                </select>
            </form>
        <?php elseif ($farms): ?>
            <span class="farm-pill"><?= icon('home') ?> <?= e($farms[0]['name']) ?></span>
        <?php endif; ?>

        <button type="button" class="icon-btn" data-theme-toggle aria-label="Toggle colour theme" title="Toggle colour theme">
            <span class="theme-icon-dark"><?= icon('moon') ?></span>
            <span class="theme-icon-light"><?= icon('sun') ?></span>
        </button>

        <a class="icon-btn topbar-badge-btn" href="<?= e(url('/announcements')) ?>" aria-label="Announcements" title="Announcements">
            <?= icon('megaphone') ?>
            <span class="count-badge<?= (int) $counts['announcements'] > 0 ? '' : ' is-zero' ?>" data-announcement-badge><?= (int) $counts['announcements'] ?></span>
        </a>

        <div class="dropdown" data-dropdown>
            <button type="button" class="icon-btn topbar-badge-btn" data-dropdown-toggle aria-haspopup="true" aria-expanded="false" aria-label="Notifications" title="Notifications">
                <?= icon('bell') ?>
                <span class="count-badge<?= (int) $counts['notifications'] > 0 ? '' : ' is-zero' ?>" data-notification-badge><?= (int) $counts['notifications'] ?></span>
            </button>
            <div class="dropdown-menu dropdown-menu--wide" data-dropdown-menu hidden>
                <div class="dropdown-head">
                    <strong>Notifications</strong>
                    <button type="button" class="link-btn" data-notifications-read-all>Mark all read</button>
                </div>
                <div class="notif-list" id="notif-list" data-notifications-list>
                    <p class="dropdown-empty">Loading notifications…</p>
                </div>
                <a class="dropdown-foot" href="<?= e(url('/notifications')) ?>">View all notifications <?= icon('arrow') ?></a>
            </div>
        </div>

        <div class="dropdown" data-dropdown>
            <button type="button" class="user-chip" data-dropdown-toggle aria-haspopup="true" aria-expanded="false">
                <span class="avatar avatar--sm"><?= e(initials((string) ($user['name'] ?? 'User'))) ?></span>
                <span class="user-chip-text"><strong><?= e($user['name'] ?? '') ?></strong><small><?= e($user['role_name'] ?? '') ?></small></span>
                <?= icon('chevron', 'ico ico-chevron') ?>
            </button>
            <div class="dropdown-menu" data-dropdown-menu hidden>
                <div class="dropdown-user">
                    <strong><?= e($user['name'] ?? '') ?></strong>
                    <small><?= e($user['email'] ?? '') ?> · <?= e($user['role_name'] ?? '') ?></small>
                </div>
                <div class="dropdown-section">
                    <p class="dropdown-label">Background playback</p>
                    <?= render_partial('partials/display-prefs') ?>
                </div>
                <div class="dropdown-links">
                    <a href="<?= e(url('/settings/notifications')) ?>"><?= icon('sliders') ?> Notification preferences</a>
                    <?php if (can('farms.view')): ?><a href="<?= e(url('/admin/farms')) ?>"><?= icon('home') ?> Farms</a><?php endif; ?>
                    <?php if (can('settings.view')): ?><a href="<?= e(url('/admin/content')) ?>"><?= icon('edit') ?> Site content</a><?php endif; ?>
                    <?php if (can('settings.view')): ?><a href="<?= e(url('/admin/settings')) ?>"><?= icon('sliders') ?> Farm settings</a><?php endif; ?>
                    <?php if (can('media.view')): ?><a href="<?= e(url('/admin/media')) ?>"><?= icon('film') ?> Media library</a><?php endif; ?>
                </div>
                <form method="post" action="<?= e(url('/logout')) ?>" class="dropdown-logout">
                    <?= csrf_field() ?>
                    <button type="submit" class="link-btn link-btn--danger"><?= icon('logout') ?> Sign out</button>
                </form>
            </div>
        </div>
    </div>
</header>
