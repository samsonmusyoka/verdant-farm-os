<?php
/**
 * Tasks list with assignment-aware scoping, status tracking chips and inline create form.
 * Vars: $tasks, $total, $page, $pages, $filters, $statusCounts, $canAssign, $canCreate, $canComplete,
 *       $farmOptions, $userOptions, $crewOptions, $sopOptions.
 */
$farmOptions = $farmOptions ?? []; $userOptions = $userOptions ?? []; $crewOptions = $crewOptions ?? []; $sopOptions = $sopOptions ?? [];
$filters = $filters ?? ['q' => '', 'status' => '', 'priority' => '', 'overdue' => ''];
$filters += ['q' => '', 'status' => '', 'priority' => '', 'overdue' => ''];
$statusCounts = $statusCounts ?? ['all' => 0, 'pending' => 0, 'in_progress' => 0, 'completed' => 0, 'cancelled' => 0, 'overdue' => 0];
$chipUrl = static function (array $override) use ($filters): string {
    $query = array_merge($filters, $override);
    $query = array_filter($query, static fn($v) => $v !== '' && $v !== null);
    return url('/tasks') . ($query ? '?' . http_build_query($query) : '');
};
$selectedUsers = array_map('intval', (array) old('assign_user_ids', []));
$selectedCrews = array_map('intval', (array) old('assign_crew_ids', []));
$chips = [
    ['label' => 'All tasks', 'count' => $statusCounts['all'], 'tone' => 'neutral', 'active' => $filters['status'] === '' && $filters['overdue'] === '', 'override' => ['status' => '', 'overdue' => '', 'page' => '']],
    ['label' => 'Pending', 'count' => $statusCounts['pending'], 'tone' => 'warn', 'active' => $filters['status'] === 'pending', 'override' => ['status' => 'pending', 'overdue' => '', 'page' => '']],
    ['label' => 'In progress', 'count' => $statusCounts['in_progress'], 'tone' => 'warn', 'active' => $filters['status'] === 'in_progress', 'override' => ['status' => 'in_progress', 'overdue' => '', 'page' => '']],
    ['label' => 'Overdue', 'count' => $statusCounts['overdue'], 'tone' => 'bad', 'active' => $filters['overdue'] === '1', 'override' => ['status' => '', 'overdue' => '1', 'page' => '']],
    ['label' => 'Completed', 'count' => $statusCounts['completed'], 'tone' => 'ok', 'active' => $filters['status'] === 'completed', 'override' => ['status' => 'completed', 'overdue' => '', 'page' => '']],
    ['label' => 'Cancelled', 'count' => $statusCounts['cancelled'], 'tone' => 'bad', 'active' => $filters['status'] === 'cancelled', 'override' => ['status' => 'cancelled', 'overdue' => '', 'page' => '']],
];
?>
<div class="page-head">
    <div>
        <p class="eyebrow">People · Field work</p>
        <h1>Tasks</h1>
        <p class="subtitle"><?= $canAssign ? 'All farm tasks with due dates, priorities, SOPs and assignees. Start, complete, reopen or cancel tasks and overdue work is flagged automatically.' : 'Tasks assigned to you directly or through your crew. Start a task when you begin and mark it complete when finished.' ?></p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/employees/time-logs')) ?>"><?= icon('clock') ?> Time logs</a>
        <?php if ($canAssign): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/ops/tasks')) ?>"><?= icon('database') ?> Full task table</a><?php endif; ?>
    </div>
</div>

<div class="glass-card" style="margin-bottom:1rem">
    <div class="flex gap-2 items-center wrap" aria-label="Task status summary">
        <?php foreach ($chips as $chip): ?>
            <a class="badge <?= e($chip['tone']) ?>" href="<?= e($chipUrl($chip['override'])) ?>" style="text-decoration:none;<?= $chip['active'] ? 'outline:2px solid rgba(246,198,103,.65);outline-offset:1px;' : '' ?>"<?= $chip['active'] ? ' aria-current="true"' : '' ?>>
                <?= e($chip['label']) ?> · <?= fmt_num($chip['count']) ?>
            </a>
        <?php endforeach; ?>
        <span class="muted small" style="margin-left:auto">Statuses update the moment a task is started, completed, reopened or cancelled.</span>
    </div>
</div>

<?php if ($canCreate): ?>
    <details class="glass-card" style="margin-bottom:1rem"<?= ((($_GET['new'] ?? '') === '1') || ($errors ?? null)) ? ' open' : '' ?>>
        <summary style="cursor:pointer;font-weight:700;display:flex;align-items:center;gap:.45rem"><?= icon('plus') ?> Create a new task</summary>
        <form method="post" action="<?= e(url('/tasks')) ?>" class="mt-2" data-dirty-check>
            <?= csrf_field() ?>
            <div class="form-grid form-grid--3">
                <div class="field"><label class="form-label" for="task_farm">Farm <span class="req">*</span></label><select class="form-control" id="task_farm" name="farm_id" required><?php foreach ($farmOptions as $f): ?><option value="<?= (int) $f['id'] ?>"<?= (int) $f['id'] === (int) old('farm_id', \App\Core\Auth::currentFarmId() ?? 0) ? ' selected' : '' ?>><?= e((string) $f['name']) ?></option><?php endforeach; ?></select></div>
                <div class="field"><label class="form-label" for="task_title">Task title <span class="req">*</span></label><input class="form-control" type="text" id="task_title" name="title" required maxlength="180" value="<?= e((string) old('title', '')) ?>" placeholder="e.g. Scout Plot B2 for pests"></div>
                <div class="field"><label class="form-label" for="task_category">Category</label><input class="form-control" type="text" id="task_category" name="category" maxlength="80" value="<?= e((string) old('category', '')) ?>" placeholder="Field work, Finance, Compliance…"></div>
                <div class="field"><label class="form-label" for="task_priority">Priority <span class="req">*</span></label><select class="form-control" id="task_priority" name="priority"><?php foreach (['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'urgent' => 'Urgent'] as $pk => $pl): ?><option value="<?= e($pk) ?>"<?= (string) old('priority', 'medium') === $pk ? ' selected' : '' ?>><?= e($pl) ?></option><?php endforeach; ?></select></div>
                <div class="field"><label class="form-label" for="task_due">Due date <span class="req">*</span></label><input class="form-control" type="date" id="task_due" name="due_date" value="<?= e((string) old('due_date', date('Y-m-d', strtotime('+3 days')))) ?>" required></div>
                <div class="field"><label class="form-label" for="task_status">Initial status</label><select class="form-control" id="task_status" name="status"><option value="pending"<?= (string) old('status', 'pending') === 'pending' ? ' selected' : '' ?>>Pending</option><option value="in_progress"<?= (string) old('status', 'pending') === 'in_progress' ? ' selected' : '' ?>>In progress</option></select></div>
                <?php if ($canAssign): ?>
                    <div class="field">
                        <label class="form-label" for="assign_users">Assign to people <span class="muted small">(pick one or more)</span></label>
                        <select class="form-control" id="assign_users" name="assign_user_ids[]" multiple size="5">
                            <?php foreach ($userOptions as $u): ?><option value="<?= (int) $u['id'] ?>"<?= in_array((int) $u['id'], $selectedUsers, true) ? ' selected' : '' ?>><?= e((string) $u['name']) ?><?= !empty($u['job_title']) ? ' — ' . e((string) $u['job_title']) : '' ?></option><?php endforeach; ?>
                        </select>
                        <span class="form-hint">Hold Ctrl / Cmd to choose several people. Every selected person gets notified.</span>
                    </div>
                    <div class="field">
                        <label class="form-label" for="assign_crews">Assign to crews <span class="muted small">(optional)</span></label>
                        <select class="form-control" id="assign_crews" name="assign_crew_ids[]" multiple size="5">
                            <?php foreach ($crewOptions as $c): ?><option value="<?= (int) $c['id'] ?>"<?= in_array((int) $c['id'], $selectedCrews, true) ? ' selected' : '' ?>><?= e((string) $c['name']) ?> — <?= e((string) $c['farm_name']) ?></option><?php endforeach; ?>
                        </select>
                        <span class="form-hint">Crew members linked to user accounts are notified too.</span>
                    </div>
                <?php endif; ?>
                <div class="field"><label class="form-label" for="task_sop">SOP document</label><select class="form-control" id="task_sop" name="sop_document_id"><option value="">— None —</option><?php foreach ($sopOptions as $s): ?><option value="<?= (int) $s['id'] ?>"<?= (int) old('sop_document_id', 0) === (int) $s['id'] ? ' selected' : '' ?>><?= e((string) $s['title']) ?></option><?php endforeach; ?></select></div>
                <div class="field field--full"><label class="form-label" for="task_desc">Description / instructions</label><textarea class="form-control" id="task_desc" name="description" rows="2" placeholder="What needs to be done, where and to what standard?"><?= e((string) old('description', '')) ?></textarea></div>
            </div>
            <div class="form-actions" style="margin-top:.8rem;padding-top:.8rem"><button class="btn btn-gold" type="submit"><?= icon('plus') ?> Create task<?= $canAssign ? ' &amp; notify assignee(s)' : '' ?></button></div>
        </form>
    </details>
<?php endif; ?>

<div class="glass-card">
    <form class="table-toolbar" method="get" action="<?= e(url('/tasks')) ?>">
        <div class="filters">
            <div class="search-box"><?= icon('search') ?><input class="form-control" type="search" name="q" value="<?= e((string) $filters['q']) ?>" placeholder="Search tasks…" aria-label="Search tasks"></div>
            <select name="status" data-auto-submit aria-label="Filter by status" style="width:auto"><option value="">All statuses</option><?php foreach (['pending' => 'Pending', 'in_progress' => 'In progress', 'completed' => 'Completed', 'cancelled' => 'Cancelled'] as $k => $v): ?><option value="<?= e($k) ?>"<?= $filters['status'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
            <select name="priority" data-auto-submit aria-label="Filter by priority" style="width:auto"><option value="">All priorities</option><?php foreach (['urgent' => 'Urgent', 'high' => 'High', 'medium' => 'Medium', 'low' => 'Low'] as $k => $v): ?><option value="<?= e($k) ?>"<?= $filters['priority'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
            <?php if ($filters['overdue'] === '1'): ?><input type="hidden" name="overdue" value="1"><?php endif; ?>
            <button class="btn btn-primary btn-sm" type="submit"><?= icon('search') ?> Filter</button>
            <?php if ($filters['q'] !== '' || $filters['status'] !== '' || $filters['priority'] !== '' || $filters['overdue'] !== ''): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/tasks')) ?>">Reset</a><?php endif; ?>
        </div>
        <span class="badge neutral"><?= fmt_num($total) ?> task(s)</span>
    </form>

    <?php if (!$tasks): ?>
        <div class="empty-state"><?= icon('check') ?><strong>No tasks match these filters</strong><p><?= $canAssign ? 'Create a task or clear the filters to see everything.' : 'You have no assigned tasks right now. New assignments will appear here and trigger a notification.' ?></p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Task</th><th>Farm</th><th>Assignees</th><th>Due</th><th>Priority</th><th>Status</th><th style="text-align:right">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($tasks as $t): ?>
                        <?php
                        $id = (int) $t['id'];
                        $status = (string) $t['status'];
                        $overdue = in_array($status, ['pending', 'in_progress'], true) && ($t['due_date'] ?? '') < date('Y-m-d');
                        $unassigned = (int) ($t['assignee_count'] ?? 0) === 0;
                        ?>
                        <tr>
                            <td><a class="cell-strong" href="<?= e(url('/tasks/' . $id)) ?>"><?= e((string) $t['title']) ?></a><span class="cell-sub"><?= e((string) ($t['category'] ?: 'General')) ?></span></td>
                            <td><?= e((string) $t['farm_name']) ?></td>
                            <td><?php if ($unassigned): ?><span class="muted">Unassigned</span><?php else: ?><?= e((string) $t['assignees']) ?><?php endif; ?></td>
                            <td><?= e(fmt_date($t['due_date'] ?? null, 'M j, Y')) ?><?php if ($overdue): ?><span class="cell-sub"><span class="badge bad">Overdue</span></span><?php elseif ($status === 'completed' && !empty($t['completed_at'])): ?><span class="cell-sub">Done <?= e(fmt_date($t['completed_at'], 'M j, H:i')) ?></span><?php endif; ?></td>
                            <td><span class="badge <?= in_array($t['priority'], ['urgent', 'high'], true) ? 'bad' : ($t['priority'] === 'medium' ? 'warn' : 'neutral') ?>"><?= e(pretty_label((string) $t['priority'])) ?></span></td>
                            <td><span class="badge <?= status_class($status) ?>"><?= e(pretty_label($status)) ?></span></td>
                            <td class="actions">
                                <span class="cell-actions">
                                    <a class="btn btn-ghost btn-icon btn-sm" href="<?= e(url('/tasks/' . $id)) ?>" title="Open" aria-label="Open task"><?= icon('eye') ?></a>
                                    <?php if ($canComplete && $status === 'pending'): ?>
                                        <form method="post" action="<?= e(url('/tasks/' . $id . '/start')) ?>">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-ghost btn-sm" type="submit" title="Move this task to In progress">Start</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($canComplete && in_array($status, ['pending', 'in_progress'], true)): ?>
                                        <form method="post" action="<?= e(url('/tasks/' . $id . '/complete')) ?>" data-confirm="Mark “<?= e((string) $t['title']) ?>” as completed?">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-primary btn-sm" type="submit"><?= icon('check') ?> Complete</button>
                                        </form>
                                    <?php endif; ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= render_partial('partials/pagination', ['page' => $page, 'pages' => $pages, 'total' => $total, 'baseUrl' => '/tasks', 'query' => array_filter($filters, static fn($v) => $v !== '')]) ?>
    <?php endif; ?>
</div>
