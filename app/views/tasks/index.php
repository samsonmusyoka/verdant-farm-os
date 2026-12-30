<?php
/**
 * Tasks list with assignment-aware scoping and inline create form.
 * Vars: $tasks, $total, $page, $pages, $filters, $canAssign, $canCreate, $canComplete, $farmOptions, $userOptions, $crewOptions, $sopOptions.
 */
$farmOptions = $farmOptions ?? []; $userOptions = $userOptions ?? []; $crewOptions = $crewOptions ?? []; $sopOptions = $sopOptions ?? [];
$qs = static function (array $extra = []) use ($filters): string { return http_build_query(array_merge(array_filter($filters, static fn($v) => $v !== ''), $extra)); };
$pageLink = static function (int $p) use ($filters): string { return url('/tasks') . '?' . http_build_query(array_merge(array_filter($filters, static fn($v) => $v !== ''), ['page' => $p])); };
?>
<div class="page-head">
    <div>
        <p class="eyebrow">People · Field work</p>
        <h1>Tasks</h1>
        <p class="subtitle"><?= $canAssign ? 'All farm tasks with due dates, priorities, SOPs and assignees. Overdue tasks are flagged automatically.' : 'Tasks assigned to you directly or through your crew. You only see work that is yours to complete.' ?></p>
    </div>
    <div class="page-head-actions">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/employees/time-logs')) ?>"><?= icon('clock') ?> Time logs</a>
        <?php if ($canAssign): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/ops/tasks')) ?>"><?= icon('database') ?> Full task table</a><?php endif; ?>
    </div>
</div>

<?php if ($canCreate): ?>
    <details class="glass-card" style="margin-bottom:1rem"<?= (($_GET['new'] ?? '') === '1') ? ' open' : '' ?>>
        <summary style="cursor:pointer;font-weight:700;display:flex;align-items:center;gap:.45rem"><?= icon('plus') ?> Create a new task</summary>
        <form method="post" action="<?= e(url('/tasks')) ?>" class="mt-2" data-dirty-check>
            <?= csrf_field() ?>
            <div class="form-grid form-grid--3">
                <div class="field"><label class="form-label" for="task_farm">Farm <span class="req">*</span></label><select class="form-control" id="task_farm" name="farm_id" required><?php foreach ($farmOptions as $f): ?><option value="<?= (int) $f['id'] ?>"<?= (int) $f['id'] === (int) (\App\Core\Auth::currentFarmId() ?? 0) ? ' selected' : '' ?>><?= e((string) $f['name']) ?></option><?php endforeach; ?></select></div>
                <div class="field"><label class="form-label" for="task_title">Task title <span class="req">*</span></label><input class="form-control" type="text" id="task_title" name="title" required maxlength="180" placeholder="e.g. Scout Plot B2 for pests"></div>
                <div class="field"><label class="form-label" for="task_category">Category</label><input class="form-control" type="text" id="task_category" name="category" maxlength="80" placeholder="Field work, Finance, Compliance…"></div>
                <div class="field"><label class="form-label" for="task_priority">Priority <span class="req">*</span></label><select class="form-control" id="task_priority" name="priority"><option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option><option value="urgent">Urgent</option></select></div>
                <div class="field"><label class="form-label" for="task_due">Due date <span class="req">*</span></label><input class="form-control" type="date" id="task_due" name="due_date" value="<?= e(date('Y-m-d', strtotime('+3 days'))) ?>" required></div>
                <div class="field"><label class="form-label" for="task_status">Initial status</label><select class="form-control" id="task_status" name="status"><option value="pending">Pending</option><option value="in_progress">In progress</option></select></div>
                <?php if ($canAssign): ?>
                    <div class="field"><label class="form-label" for="assign_user">Assign to user</label><select class="form-control" id="assign_user" name="assign_user_id"><option value="">— Unassigned —</option><?php foreach ($userOptions as $u): ?><option value="<?= (int) $u['id'] ?>"><?= e((string) $u['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="field"><label class="form-label" for="assign_crew">Assign to crew</label><select class="form-control" id="assign_crew" name="assign_crew_id"><option value="">— No crew —</option><?php foreach ($crewOptions as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e((string) $c['name']) ?></option><?php endforeach; ?></select></div>
                <?php endif; ?>
                <div class="field"><label class="form-label" for="task_sop">SOP document</label><select class="form-control" id="task_sop" name="sop_document_id"><option value="">— None —</option><?php foreach ($sopOptions as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e((string) $s['title']) ?></option><?php endforeach; ?></select></div>
                <div class="field field--full"><label class="form-label" for="task_desc">Description / instructions</label><textarea class="form-control" id="task_desc" name="description" rows="2" placeholder="What needs to be done, where and to what standard?"></textarea></div>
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
            <button class="btn btn-primary btn-sm" type="submit"><?= icon('search') ?> Filter</button>
            <?php if ($filters['q'] !== '' || $filters['status'] !== '' || $filters['priority'] !== ''): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/tasks')) ?>">Reset</a><?php endif; ?>
        </div>
        <span class="badge neutral"><?= fmt_num($total) ?> task(s)</span>
    </form>

    <?php if (!$tasks): ?>
        <div class="empty-state"><?= icon('check') ?><strong>No tasks match these filters</strong><p><?= $canAssign ? 'Create a task or clear the filters to see everything.' : 'You have no assigned tasks right now. New assignments will appear here and trigger a notification.' ?></p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Task</th><th>Farm</th><th>Assignees</th><th>Due</th><th>Priority</th><th>Status</th><th style="text-align:right">Action</th></tr></thead>
                <tbody>
                    <?php foreach ($tasks as $t): ?>
                        <?php
                        $id = (int) $t['id'];
                        $overdue = in_array($t['status'], ['pending', 'in_progress'], true) && ($t['due_date'] ?? '') < date('Y-m-d');
                        ?>
                        <tr>
                            <td><a class="cell-strong" href="<?= e(url('/tasks/' . $id)) ?>"><?= e((string) $t['title']) ?></a><span class="cell-sub"><?= e((string) ($t['category'] ?: 'General')) ?></span></td>
                            <td><?= e((string) $t['farm_name']) ?></td>
                            <td><?= e((string) $t['assignees']) ?></td>
                            <td><?= e(fmt_date($t['due_date'] ?? null, 'M j, Y')) ?><?php if ($overdue): ?><span class="cell-sub"><span class="badge bad">Overdue</span></span><?php endif; ?></td>
                            <td><span class="badge <?= in_array($t['priority'], ['urgent', 'high'], true) ? 'bad' : ($t['priority'] === 'medium' ? 'warn' : 'neutral') ?>"><?= e(pretty_label((string) $t['priority'])) ?></span></td>
                            <td><span class="badge <?= status_class((string) $t['status']) ?>"><?= e(pretty_label((string) $t['status'])) ?></span></td>
                            <td class="actions">
                                <span class="cell-actions">
                                    <a class="btn btn-ghost btn-icon btn-sm" href="<?= e(url('/tasks/' . $id)) ?>" title="Open" aria-label="Open task"><?= icon('eye') ?></a>
                                    <?php if ($canComplete && in_array($t['status'], ['pending', 'in_progress'], true)): ?>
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
