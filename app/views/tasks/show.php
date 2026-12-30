<?php
/** Task detail. Vars: $task, $assignees, $logs, $sop, $canComplete, $canAssign. */
$overdue = in_array($task['status'], ['pending', 'in_progress'], true) && ($task['due_date'] ?? '') < date('Y-m-d');
$canManage = $canAssign; // only assigners can change status/cancel/delete via TaskController@updateStatus/destroy routes (permission tasks.create checked at route)
?>
<div class="breadcrumbs"><a href="<?= e(url('/dashboard')) ?>">Dashboard</a><span>/</span><a href="<?= e(url('/tasks')) ?>">Tasks</a><span>/</span><span>#<?= (int) $task['id'] ?></span></div>
<div class="page-head">
    <div>
        <p class="eyebrow">Task · <?= e((string) $task['farm_name']) ?></p>
        <h1><?= e((string) $task['title']) ?></h1>
        <p class="subtitle">
            <span class="badge <?= status_class((string) $task['status']) ?>"><?= e(pretty_label((string) $task['status'])) ?></span>
            <span class="badge <?= in_array($task['priority'], ['urgent', 'high'], true) ? 'bad' : ($task['priority'] === 'medium' ? 'warn' : 'neutral') ?>"><?= e(pretty_label((string) $task['priority'])) ?> priority</span>
            <?php if ($overdue): ?><span class="badge bad">Overdue</span><?php endif; ?>
        </p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/tasks')) ?>"><?= icon('back') ?> Back to tasks</a>
        <?php if ($canComplete && in_array($task['status'], ['pending', 'in_progress'], true)): ?>
            <form method="post" action="<?= e(url('/tasks/' . (int) $task['id'] . '/complete')) ?>" data-confirm="Mark this task as completed?">
                <?= csrf_field() ?>
                <button class="btn btn-primary btn-sm" type="submit"><?= icon('check') ?> Mark complete</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="section-grid grid-2-1">
    <section class="glass-card">
        <div class="card-head"><div><h3>Instructions</h3><p class="sub">Created <?= e(fmt_date($task['created_at'] ?? null, 'M j, Y H:i')) ?></p></div></div>
        <p style="white-space:pre-wrap"><?= $task['description'] ? e((string) $task['description']) : '<span class="muted">No description was provided for this task.</span>' ?></p>
        <hr class="divider">
        <ul class="fact-list">
            <li><span>Category</span><strong><?= e((string) ($task['category'] ?: 'General')) ?></strong></li>
            <li><span>Due date</span><strong><?= e(fmt_date($task['due_date'] ?? null, 'M j, Y')) ?><?= $overdue ? ' · overdue' : '' ?></strong></li>
            <li><span>Completed at</span><strong><?= e(fmt_date($task['completed_at'] ?? null, 'M j, Y H:i')) ?></strong></li>
            <li><span>Farm</span><strong><?= e((string) $task['farm_name']) ?></strong></li>
        </ul>
        <?php if ($canAssign && !in_array($task['status'], ['completed', 'cancelled'], true)): ?>
            <hr class="divider">
            <form method="post" action="<?= e(url('/tasks/' . (int) $task['id'] . '/status')) ?>" class="inline-form" data-confirm="Change this task's status?">
                <?= csrf_field() ?>
                <label class="form-label" for="status">Change status</label>
                <select class="form-control" id="status" name="status" style="width:auto">
                    <option value="in_progress"<?= $task['status'] === 'in_progress' ? ' selected' : '' ?>>In progress</option>
                    <option value="pending"<?= $task['status'] === 'pending' ? ' selected' : '' ?>>Pending</option>
                    <option value="cancelled">Cancelled</option>
                </select>
                <button class="btn btn-ghost btn-sm" type="submit">Update</button>
            </form>
        <?php endif; ?>
        <?php if ($canAssign): ?>
            <form method="post" action="<?= e(url('/tasks/' . (int) $task['id'] . '/delete')) ?>" style="margin-top:.8rem" data-confirm="Delete this task permanently?">
                <?= csrf_field() ?>
                <button class="btn btn-danger btn-sm" type="submit"><?= icon('trash') ?> Delete task</button>
            </form>
        <?php endif; ?>
    </section>
    <aside class="stack">
        <section class="glass-card">
            <div class="card-head"><div><h3>Assignees</h3><p class="sub">Notified when the task was created</p></div></div>
            <?php if (!$assignees): ?><p class="muted small">This task is currently unassigned.</p><?php else: ?>
                <ul class="fact-list"><?php foreach ($assignees as $a): ?><li><span><?= $a['user_id'] ? 'User' : 'Crew' ?></span><strong><?= e((string) ($a['user_name'] ?? $a['crew_name'] ?? '—')) ?></strong></li><?php endforeach; ?></ul>
            <?php endif; ?>
        </section>
        <section class="glass-card">
            <div class="card-head"><div><h3>SOP</h3><p class="sub">Standard operating procedure</p></div></div>
            <?php if ($sop): ?>
                <strong><?= e((string) $sop['title']) ?></strong>
                <p class="muted small" style="white-space:pre-wrap;margin-top:.4rem"><?= e((string) ($sop['content'] ?? $sop['description'] ?? '')) ?></p>
            <?php else: ?><p class="muted small">No SOP document linked to this task.</p><?php endif; ?>
        </section>
        <section class="glass-card">
            <div class="card-head"><div><h3>Time logs</h3><p class="sub">Hours recorded against this task</p></div></div>
            <?php if (!$logs): ?><p class="muted small">No time has been logged yet. Add hours when completing a task or from Time logs.</p><?php else: ?>
                <div class="table-wrap"><table class="data" style="min-width:0"><thead><tr><th>Date</th><th>Employee</th><th class="num">Hours</th></tr></thead><tbody><?php foreach ($logs as $l): ?><tr><td><?= e(fmt_date($l['work_date'] ?? null)) ?></td><td><?= e((string) $l['employee_name']) ?></td><td class="num"><?= e(fmt_num((float) $l['hours'], 2)) ?></td></tr><?php endforeach; ?></tbody></table></div>
            <?php endif; ?>
        </section>
    </aside>
</div>
