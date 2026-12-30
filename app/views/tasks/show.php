<?php
/** Task detail. Vars: $task, $assignees, $logs, $sop, $canComplete, $canAssign, $userOptions, $crewOptions. */
$userOptions = $userOptions ?? []; $crewOptions = $crewOptions ?? [];
$status = (string) $task['status'];
$overdue = in_array($status, ['pending', 'in_progress'], true) && ($task['due_date'] ?? '') < date('Y-m-d');
$assignedUserIds = array_map('intval', array_filter(array_column($assignees, 'user_id')));
$assignedCrewIds = array_map('intval', array_filter(array_column($assignees, 'crew_id')));
$canEditAssignees = $canAssign && !in_array($status, ['completed', 'cancelled'], true);
?>
<div class="breadcrumbs"><a href="<?= e(url('/dashboard')) ?>">Dashboard</a><span>/</span><a href="<?= e(url('/tasks')) ?>">Tasks</a><span>/</span><span>#<?= (int) $task['id'] ?></span></div>
<div class="page-head">
    <div>
        <p class="eyebrow">Task · <?= e((string) $task['farm_name']) ?></p>
        <h1><?= e((string) $task['title']) ?></h1>
        <p class="subtitle">
            <span class="badge <?= status_class($status) ?>"><?= e(pretty_label($status)) ?></span>
            <span class="badge <?= in_array($task['priority'], ['urgent', 'high'], true) ? 'bad' : ($task['priority'] === 'medium' ? 'warn' : 'neutral') ?>"><?= e(pretty_label((string) $task['priority'])) ?> priority</span>
            <?php if ($overdue): ?><span class="badge bad">Overdue</span><?php endif; ?>
        </p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/tasks')) ?>"><?= icon('back') ?> Back to tasks</a>
        <?php if ($canComplete && $status === 'pending'): ?>
            <form method="post" action="<?= e(url('/tasks/' . (int) $task['id'] . '/start')) ?>">
                <?= csrf_field() ?>
                <button class="btn btn-ghost btn-sm" type="submit">Start task</button>
            </form>
        <?php endif; ?>
        <?php if ($canComplete && in_array($status, ['pending', 'in_progress'], true)): ?>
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
        <?php if ($canAssign): ?>
            <hr class="divider">
            <form method="post" action="<?= e(url('/tasks/' . (int) $task['id'] . '/status')) ?>" class="inline-form" data-confirm="Change this task's status?">
                <?= csrf_field() ?>
                <label class="form-label" for="status">Change status</label>
                <select class="form-control" id="status" name="status" style="width:auto">
                    <?php foreach (['pending' => 'Pending', 'in_progress' => 'In progress', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $sk => $sl): ?>
                        <option value="<?= e($sk) ?>"<?= $status === $sk ? ' selected' : '' ?>><?= e($sl) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-ghost btn-sm" type="submit">Update status</button>
            </form>
            <p class="muted small" style="margin-top:.5rem"><?= in_array($status, ['completed', 'cancelled'], true) ? 'Tasks that are completed or cancelled can be reopened by switching the status back to Pending or In progress.' : 'Completed tasks get a completion timestamp; reopening clears it again.' ?></p>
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
            <div class="card-head"><div><h3>Assignees</h3><p class="sub"><?= count($assignees) ?> assignment(s) · notified when assigned</p></div></div>
            <?php if (!$assignees): ?><p class="muted small">This task is currently unassigned.</p><?php else: ?>
                <ul class="fact-list">
                    <?php foreach ($assignees as $a): ?>
                        <?php $label = (string) ($a['user_name'] ?? $a['crew_name'] ?? '—'); ?>
                        <li>
                            <span>
                                <?= $a['user_id'] ? 'User' : 'Crew' ?>
                                <strong style="display:block;text-align:left;color:var(--text)"><?= e($label) ?></strong>
                                <?php if (!empty($a['crew_name']) && !$a['user_id']): ?><span class="muted small">All linked crew members</span><?php endif; ?>
                            </span>
                            <?php if ($canAssign): ?>
                                <form method="post" action="<?= e(url('/tasks/' . (int) $task['id'] . '/assignees/' . (int) $a['id'] . '/remove')) ?>" data-confirm="Remove <?= e($label) ?> from this task?" style="align-self:center">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-ghost btn-sm" type="submit" title="Remove assignee">Remove</button>
                                </form>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <?php if ($canAssign): ?>
                <?php if ($canEditAssignees): ?>
                    <hr class="divider">
                    <form method="post" action="<?= e(url('/tasks/' . (int) $task['id'] . '/assignees')) ?>">
                        <?= csrf_field() ?>
                        <div class="field">
                            <label class="form-label" for="add_users">Add people</label>
                            <select class="form-control" id="add_users" name="assign_user_ids[]" multiple size="4">
                                <?php foreach ($userOptions as $u): ?>
                                    <option value="<?= (int) $u['id'] ?>"<?= in_array((int) $u['id'], $assignedUserIds, true) ? ' disabled' : '' ?>><?= e((string) $u['name']) ?><?= !empty($u['email']) ? ' · ' . e((string) $u['email']) : '' ?><?= in_array((int) $u['id'], $assignedUserIds, true) ? ' (assigned)' : '' ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field" style="margin-top:.5rem">
                            <label class="form-label" for="add_crews">Add crews</label>
                            <select class="form-control" id="add_crews" name="assign_crew_ids[]" multiple size="3">
                                <?php foreach ($crewOptions as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>"<?= in_array((int) $c['id'], $assignedCrewIds, true) ? ' disabled' : '' ?>><?= e((string) $c['name']) ?> — <?= e((string) $c['farm_name']) ?><?= in_array((int) $c['id'], $assignedCrewIds, true) ? ' (assigned)' : '' ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button class="btn btn-gold btn-sm" type="submit" style="margin-top:.6rem"><?= icon('plus') ?> Assign &amp; notify</button>
                        <p class="form-hint">Hold Ctrl / Cmd to select several. New assignees are notified immediately.</p>
                    </form>
                <?php else: ?>
                    <p class="muted small" style="margin-top:.6rem">Reopen this task to change its assignees.</p>
                <?php endif; ?>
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
