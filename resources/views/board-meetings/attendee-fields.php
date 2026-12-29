<?php
// 身分預設選項:固定代碼(英文)對應中文標籤;亦可選「其他(自行輸入)」,
// 由使用者自行輸入清單以外的身分文字(直接存入 role 欄位,顯示時原樣輸出)。
$attendeeRolePresets = [
    'director' => '董事',
    'chairman' => '董事長',
    'executive_director' => '執行長',
    'observer' => '列席',
];
$attendeeRoleRaw = (string) ($attendee['role'] ?? 'director');
$attendeeRoleIsPreset = array_key_exists($attendeeRoleRaw, $attendeeRolePresets);
$attendeeRoleSelectValue = $attendeeRoleIsPreset ? $attendeeRoleRaw : '__custom__';
?>
<div class="board-meeting-line-grid">
    <label>
        <span>姓名</span>
        <input type="text" name="attendees[<?= e((string) $index) ?>][name]" value="<?= e((string) ($attendee['name'] ?? '')) ?>">
    </label>
    <label>
        <span>身分</span>
        <select name="attendees[<?= e((string) $index) ?>][role]" data-role-select>
            <?php foreach ($attendeeRolePresets as $roleCode => $roleLabel): ?>
                <option value="<?= e($roleCode) ?>" <?= $attendeeRoleSelectValue === $roleCode ? 'selected' : '' ?>><?= e($roleLabel) ?></option>
            <?php endforeach; ?>
            <option value="__custom__" <?= $attendeeRoleSelectValue === '__custom__' ? 'selected' : '' ?>>其他(自行輸入)</option>
        </select>
        <input type="text" class="board-meeting-role-custom" name="attendees[<?= e((string) $index) ?>][role_custom]"
            value="<?= e($attendeeRoleIsPreset ? '' : $attendeeRoleRaw) ?>" placeholder="輸入自訂身分"
            <?= $attendeeRoleSelectValue === '__custom__' ? '' : 'hidden' ?>>
    </label>
    <label>
        <span>出席狀態</span>
        <?php $attendeeStatus = (string) ($attendee['attendance_status'] ?? 'present'); ?>
        <select name="attendees[<?= e((string) $index) ?>][attendance_status]">
            <option value="present" <?= $attendeeStatus === 'present' ? 'selected' : '' ?>>出席</option>
            <option value="leave" <?= $attendeeStatus === 'leave' ? 'selected' : '' ?>>請假</option>
            <option value="proxy" <?= $attendeeStatus === 'proxy' ? 'selected' : '' ?>>委託出席</option>
        </select>
    </label>
    <button class="btn small" type="button" data-remove-line>移除</button>
</div>
