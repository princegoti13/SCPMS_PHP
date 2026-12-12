<?php
require_once __DIR__ . '/../includes/init.php';
require_student();
$me  = refresh_session_user($pdo, 'student');
$sid = (int) $me['id'];

$st = $pdo->prepare("SELECT * FROM student_skills WHERE student_id = ? ORDER BY id DESC");
$st->execute([$sid]);
$rows = $st->fetchAll();

$PAGE_TITLE = 'My Skills';
$ROLE = 'student';
$ACTIVE = 'skills';
$USER = auth('student');
include __DIR__ . '/../includes/panel_top.php';
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card p-4">
            <h6 class="section-title">Add New Skill</h6>
            <form class="ajax-form" method="post" data-reset="yes"
                action="<?= BASE_URL ?>student/ajax.php?action=add_skill">
                <?= csrf_field() ?>
                <div class="mb-3"><label class="form-label required">Skill Name</label>
                    <input class="form-control" name="skill_name" maxlength="100" required
                        placeholder="e.g. PHP, MySQL, React" list="skillList">
                    <datalist id="skillList">
                        <?php foreach (
                            [
                                'PHP',
                                'MySQL',
                                'JavaScript',
                                'Java',
                                'Python',
                                'C++',
                                'HTML',
                                'CSS',
                                'Bootstrap',
                                'React',
                                'Node.js',
                                'Laravel',
                                'Git',
                                'Data Structures',
                                'Communication'
                            ] as $s
                        ): ?>
                            <option value="<?= $s ?>">
                            <?php endforeach; ?>
                    </datalist>
                </div>
                <div class="mb-3"><label class="form-label required">Skill Level</label>
                    <select class="form-select" name="skill_level" required>
                        <option value="Beginner">Beginner</option>
                        <option value="Intermediate" selected>Intermediate</option>
                        <option value="Advanced">Advanced</option>
                        <option value="Expert">Expert</option>
                    </select>
                </div>
                <button class="btn btn-brand w-100"><i class="fa-solid fa-plus me-2"></i>Add Skill</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fa-solid fa-lightbulb me-2 text-brand"></i>My Skills</span>
                <span class="badge badge-soft badge-soft-info"><?= count($rows) ?> total</span>
            </div>
            <div class="table-responsive">
                <table class="table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Skill</th>
                            <th style="width:190px">Level</th>
                            <th>Added</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$rows) echo empty_row(5, 'No skills added yet. Add your first skill from the left panel.'); ?>
                        <?php foreach ($rows as $i => $r): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td class="fw-semibold"><?= e($r['skill_name']) ?></td>
                                <td>
                                    <select class="form-select form-select-sm skill-level" data-id="<?= (int)$r['id'] ?>">
                                        <?php foreach (['Beginner', 'Intermediate', 'Advanced', 'Expert'] as $lvl): ?>
                                            <option <?= $r['skill_level'] === $lvl ? 'selected' : '' ?>><?= $lvl ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td class="meta"><?= dt($r['created_at']) ?></td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-danger"
                                        data-action="<?= BASE_URL ?>student/ajax.php?action=delete_skill"
                                        data-payload='{"id":<?= (int)$r['id'] ?>}'
                                        data-confirm="This skill will be removed from your profile.">
                                        <i class="fa-solid fa-trash"></i></button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    document.querySelectorAll('.skill-level').forEach(sel => {
        sel.addEventListener('change', async () => {
            const fd = new FormData();
            fd.append('id', sel.dataset.id);
            fd.append('skill_level', sel.value);
            try {
                const data = await CP.request(BASE_URL + 'student/ajax.php?action=update_skill', fd);
                CP.toast(data.status, data.message);
            } catch (e) {
                CP.toast('error', e.message);
            }
        });
    });
</script>
<?php include __DIR__ . '/../includes/panel_bottom.php'; ?>