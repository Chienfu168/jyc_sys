<?php
$active = 'board-meetings';
$documentTitle = $type === 'agenda' ? '董事會議議程'
    : ($type === 'signin' ? '董事會議簽到簿'
    : ($type === 'notice' ? '董事會議開會通知' : '董事會議紀錄'));
$sessionTitle = \App\Domain\BoardMeetings\MeetingLabel::sessionTitle((int) $meeting['term_no'], (int) $meeting['session_no']);
$foundationName = $profile['foundation_name'] ?? foundation_name();
$directors = array_values(array_filter($attendees, static fn (array $a): bool => in_array($a['role'], ['director', 'chairman'], true)));
// 列席:非董事／董事長的出列席人員,涵蓋「列席」「執行長」與自訂身分(如秘書、法律顧問等)。
$observers = array_values(array_filter($attendees, static fn (array $a): bool => !in_array($a['role'], ['director', 'chairman'], true)));
// 出席董事:請假者不計入出席,不列於此(與開會通知邀請全體董事的名單語意不同)。
$directorNames = implode('、', array_map(
    static fn (array $a): string => $a['name'] . ($a['attendance_status'] === 'proxy' ? '(委託出席)' : ''),
    array_values(array_filter($directors, static fn (array $a): bool => $a['attendance_status'] !== 'leave'))
));

$files = $files ?? [];
$attachmentFiles = array_values(array_filter($files, static fn (array $f): bool => $f['category'] === 'attachment'));
$attachmentImages = array_values(array_filter($attachmentFiles, static fn (array $f): bool => str_starts_with((string) ($f['mime_type'] ?? ''), 'image/')));
ob_start();
?>
<style>
/* 董事會議議程／紀錄:四週邊界 2.5 公分(僅此文件,不影響其他列印)。 */
@media print {
    @page { size: A4 portrait; margin: 25mm; }
}
</style>
<section class="panel no-print">
    <div class="panel-header">
        <div>
            <p class="eyebrow"><?= e($documentTitle) ?></p>
            <h2><?= e($sessionTitle) ?></h2>
        </div>
        <div class="actions">
            <a class="btn" href="/board-meetings/<?= e((string) $meeting['id']) ?>">返回明細</a>
            <a class="btn" href="?type=notice">開會通知版</a>
            <a class="btn" href="?type=agenda">議程版</a>
            <a class="btn" href="?type=minutes">會議紀錄版</a>
            <a class="btn" href="?type=signin">簽到簿</a>
            <button class="btn primary" type="button" onclick="window.print()">列印 / 另存 PDF</button>
        </div>
    </div>
</section>

<?php if ($type === 'signin'): ?>
    <article class="board-meeting-print bm-signin-sheet">
        <h2 class="bm-doc-title">簽到簿</h2>
        <h3 class="bm-doc-subtitle"><?= e($foundationName . $sessionTitle) ?></h3>
        <div class="bm-signin-meta">
            <span>會議日期：<?= e(roc_date($meeting['meeting_date'])) ?><?= $meeting['meeting_time'] ? '　' . e($meeting['meeting_time']) : '' ?></span>
            <span>會議地點：<?= e($meeting['location'] ?: '　　　　') ?></span>
        </div>
        <table class="table bm-signin-table">
            <thead><tr><th style="width:56px">序</th><th style="width:160px">姓名</th><th style="width:110px">身分</th><th>簽名</th></tr></thead>
            <tbody>
            <?php foreach ($attendees as $index => $attendee): ?>
                <tr>
                    <td><?= e((string) ($index + 1)) ?></td>
                    <td><?= e($attendee['name']) ?></td>
                    <td><?= e(\App\Domain\BoardMeetings\MeetingLabel::roleLabel((string) $attendee['role'])) ?></td>
                    <td></td>
                </tr>
            <?php endforeach; ?>
            <?php
            // 簽到簿固定共 12 列(含實際出列席人員),不足以空白列補滿,
            // 列高放大以撐滿單頁版面,方便親筆簽名。
            for ($i = count($attendees); $i < max(count($attendees), 12); $i++): ?>
                <tr><td><?= e((string) ($i + 1)) ?></td><td></td><td></td><td></td></tr>
            <?php endfor; ?>
            </tbody>
        </table>
    </article>
<?php elseif ($type === 'notice'): ?>
    <?php
    // 發文日期(留空以列印當日)、發文字號(留空自動產生)。
    $issueDate = ($meeting['notice_issue_date'] ?? '') ?: date('Y-m-d');
    $issueTs = strtotime((string) $issueDate);
    $docNo = trim((string) ($meeting['notice_doc_no'] ?? ''));
    if ($docNo === '') {
        $docNo = '游議字第' . ((int) date('Y', $issueTs) - 1911) . date('md', $issueTs) . '001號';
    }
    $meetTs = strtotime((string) $meeting['meeting_date']);
    $weekday = '（星期' . ['日', '一', '二', '三', '四', '五', '六'][(int) date('w', $meetTs)] . '）';
    $meetDateRoc = str_replace('中華民國', '民國', roc_date($meeting['meeting_date']));
    $meetTime = ($meeting['meeting_time'] ?? '') !== '' ? (string) $meeting['meeting_time'] : '';
    // 地址來源:預設「通訊地址」,可於編輯會議時改選登記地址或自訂地址。
    $noticeAddrMode = (string) ($meeting['notice_address_mode'] ?? 'mailing');
    $mailingAddr = trim((string) ($profile['mailing_address'] ?? ''));
    $registeredAddr = trim((string) ($profile['address'] ?? ''));
    $noticeAddr = match ($noticeAddrMode) {
        'registered' => $registeredAddr ?: $mailingAddr,
        'custom' => trim((string) ($meeting['notice_address_custom'] ?? '')) ?: ($mailingAddr ?: $registeredAddr),
        default => $mailingAddr ?: $registeredAddr,
    };
    $noticePhone = trim((string) ($profile['phone'] ?? ''));
    $noticeContact = trim(trim((string) ($profile['undertaker'] ?? '')) . ' ' . trim((string) ($profile['email'] ?? '')));
    $splitLines = static fn (string $s): array => array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $s) ?: []), static fn ($l): bool => $l !== ''));
    $reportLines = $splitLines((string) ($meeting['report_items'] ?? ''));
    $extraLines = $splitLines((string) ($meeting['notice_extra'] ?? ''));
    $noticeAttendees = implode('、', array_map(static function (array $a) use ($meeting): string {
        $title = ((string) $a['name'] === (string) $meeting['chairperson']) ? '董事長' : '董事';
        return $title . $a['name'];
    }, $directors));
    ?>
    <article class="board-meeting-print bm-notice">
        <header class="bm-notice-head">
            <h2 class="bm-notice-org"><?= e($foundationName) ?></h2>
            <h3 class="bm-notice-kind">開會通知</h3>
        </header>

        <div class="bm-notice-orginfo">
            <?= board_meeting_notice_field('地　址', $noticeAddr ?: '　', false, 'bm-nf-label2') ?>
            <?= board_meeting_notice_field('電　話', $noticePhone ?: '　', false, 'bm-nf-label2') ?>
            <?= board_meeting_notice_field('承　辦', $noticeContact ?: '　', false, 'bm-nf-label2') ?>
        </div>

        <div class="bm-notice-fields">
            <?= board_meeting_notice_field('受文者', '董事成員', true) ?>
            <?= board_meeting_notice_field('發文日期', roc_date($issueDate)) ?>
            <?= board_meeting_notice_field('發文字號', $docNo) ?>
            <?= board_meeting_notice_field('速　別', '普通') ?>
            <?= board_meeting_notice_field('附　件', '如文') ?>
            <?= board_meeting_notice_field('會議地點', $meeting['location'] ?: '　') ?>
            <?= board_meeting_notice_field('主　旨', '召開本基金會' . $sessionTitle . '。', true) ?>
        </div>

        <div class="bm-nf bm-nf-strong bm-notice-explain-label">說明：</div>
        <ol class="bm-notice-ol">
            <li>謹訂於<?= e($meetDateRoc . $weekday) ?><?= $meetTime !== '' ? e($meetTime) : '' ?>，假<?= e($meeting['location'] ?: '本會會議室') ?>召開<?= e($sessionTitle) ?>，敬邀各位董事撥冗出席。</li>
            <li>本次<?= e($sessionTitle) ?>議程如下：
                <ol class="bm-notice-ol-cn">
                    <li>報告事項
                        <?php if ($reportLines): ?>
                            <ol class="bm-notice-ol-num">
                                <?php foreach ($reportLines as $rl): ?><li><?= e($rl) ?></li><?php endforeach; ?>
                            </ol>
                        <?php endif; ?>
                    </li>
                    <li>討論事項
                        <?php if ($agendaItems): ?>
                            <ol class="bm-notice-ol-num">
                                <?php foreach ($agendaItems as $item): ?><li><?= e($item['subject'] ?: '（未定）') ?></li><?php endforeach; ?>
                            </ol>
                        <?php else: ?>
                            （詳如所附議程）
                        <?php endif; ?>
                    </li>
                </ol>
            </li>
            <li>備註：敬請準時出席，共同審議基金會重大事宜。</li>
            <?php foreach ($extraLines as $el): ?>
                <li><?= e($el) ?></li>
            <?php endforeach; ?>
        </ol>

        <?php
        $noticeAttendeesText = ($noticeAttendees !== '' ? $noticeAttendees : '全體董事')
            . ($observers ? '　（列席：' . implode('、', array_column($observers, 'name')) . '）' : '');
        ?>
        <div class="bm-notice-meta">
            <?= board_meeting_notice_field('出席者', $noticeAttendeesText) ?>
            <?= board_meeting_notice_field('副　本', '本會留存。') ?>
        </div>

        <div class="bm-notice-sign">
            <span class="bm-notice-sign-title">董事長</span>
            <span class="bm-notice-sign-name bm-notice-sign-blue"><?= e((string) ($profile['representative'] ?? '')) ?></span>
        </div>
    </article>
<?php else: ?>
    <?php
    $bmReport = trim((string) ($meeting['report_items'] ?? ''));
    $bmRemarks = trim((string) ($meeting['chair_remarks'] ?? ''));
    $bmAttachments = trim((string) ($meeting['attachments'] ?? ''));
    $bmExtempore = trim((string) ($meeting['extempore_motions'] ?? ''));
    $hasAttachments = $bmAttachments !== '' || $attachmentFiles !== [];
    ?>
    <article class="board-meeting-print bm-doc-sheet">
        <h2 class="bm-doc-title"><?= e($documentTitle) ?></h2>
        <h3 class="bm-doc-subtitle"><?= e($foundationName . $sessionTitle) ?></h3>
        <h3 class="bm-doc-subtitle">會議<?= $type === 'agenda' ? '議程' : '紀錄' ?></h3>

        <ol class="bm-body">
            <li>會議日期：<?= e(roc_date($meeting['meeting_date'])) ?><?= $meeting['meeting_time'] !== null && $meeting['meeting_time'] !== '' ? '　' . e($meeting['meeting_time']) : '' ?></li>
            <li>會議地點：<?= e($meeting['location'] ?: '　　　　') ?></li>
            <li><span class="bm-attendees-wrap">出席董事：<?= $type === 'agenda' ? '全體董事' : ($directorNames !== '' ? e($directorNames) : '詳見簽到簿') ?></span></li>
            <?php if ($observers): ?>
                <li>列席人員：<?= e(implode('、', array_column($observers, 'name'))) ?></li>
            <?php endif; ?>
            <li>主　席：<?= e($meeting['chairperson'] ?: '　　　　') ?>　　　　紀　錄：<?= e($meeting['recorder'] ?: '　　　　') ?></li>
            <?php if ($type === 'agenda' && $bmRemarks !== ''): ?>
                <li>主席致詞：<div class="bm-multiline"><?= nl2br(e($bmRemarks)) ?></div></li>
            <?php endif; ?>
            <li>
                報告事項：
                <?php if ($bmReport === ''): ?>無<?php else: ?>
                    <?php $bmReportLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $bmReport) ?: []), static fn ($l): bool => $l !== '')); ?>
                    <ol class="bm-notice-ol-num">
                        <?php foreach ($bmReportLines as $rl): ?><li><?= e($rl) ?></li><?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </li>
            <li>
                討論事項：
                <?php if ($agendaItems): ?>
                    <?php foreach ($agendaItems as $index => $item): ?>
                        <?php
                        $bmExplain = trim((string) ($item['explanation'] ?? ''));
                        $bmProposal = trim((string) ($item['proposal'] ?? ''));
                        ?>
                        <div class="bm-agenda-item">
                            <?= board_meeting_clause('案由' . board_meeting_case_no($index + 1) . '：', (string) ($item['subject'] ?? '')) ?>
                            <?php if ($bmExplain !== ''): ?><?= board_meeting_clause('說　明：', $bmExplain) ?><?php endif; ?>
                            <?php if ($bmProposal !== ''): ?><?= board_meeting_clause('擬　辦：', $bmProposal) ?><?php endif; ?>
                            <?php if ($type === 'minutes'): ?><?= board_meeting_clause('決　議：', trim((string) ($item['resolution'] ?? '')) !== '' ? (string) $item['resolution'] : '照案通過') ?><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p><?= $type === 'agenda' ? '（尚未擬定討論案由）' : '無' ?></p>
                <?php endif; ?>
            </li>
            <li>臨時動議：<?= $bmExtempore !== '' ? '<div class="bm-multiline">' . nl2br(e($bmExtempore)) . '</div>' : ($type === 'agenda' ? '（如有臨時動議，於會議中提出）' : '略') ?></li>
            <li>
                附　件：
                <?php if (!$hasAttachments): ?>無<?php else: ?>
                    <div class="bm-multiline">
                        <?php if ($bmAttachments !== ''): ?><?= nl2br(e($bmAttachments)) ?><?php endif; ?>
                        <?php if ($attachmentFiles): ?>
                            <?php if ($bmAttachments !== ''): ?><br><?php endif; ?>
                            <?php foreach ($attachmentFiles as $i => $af): ?>
                                附件<?= e(board_meeting_case_no($i + 1)) ?>：<?= e($af['title'] ?: $af['original_name']) ?><br>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </li>
            <li>散　會。</li>
        </ol>

        <?php if ($type === 'minutes'): ?>
            <div class="bm-signatures">
                <div class="bm-signature-line">紀錄：<span class="bm-signature-space"></span></div>
                <div class="bm-signature-line">主席：<span class="bm-signature-space"></span></div>
            </div>
        <?php endif; ?>
    </article>

    <?php foreach ($attachmentImages as $index => $img): ?>
        <?php $dataUri = board_meeting_image_data_uri((string) $img['stored_path']); ?>
        <?php if ($dataUri !== null): ?>
            <article class="board-meeting-print bm-attachment-page">
                <h3 class="bm-attachment-caption">附件<?= e(board_meeting_case_no($index + 1)) ?>：<?= e($img['title'] ?: $img['original_name']) ?></h3>
                <img class="bm-attachment-img" src="<?= e($dataUri) ?>" alt="">
            </article>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>
<?php
/**
 * 開會通知欄位列(如「受文者：董事成員」):標籤與內容以 flex 排列,使冒號對齊、
 * 內容左右對齊一致;內容換行時自動對齊於內容起始處(懸掛縮排),不會退回標籤下方。
 */
function board_meeting_notice_field(string $label, string $content, bool $strong = false, string $labelClass = 'bm-nf-label'): string
{
    $cls = 'bm-nf' . ($strong ? ' bm-nf-strong' : '');
    return '<div class="' . $cls . '"><span class="' . e($labelClass) . '">' . e($label) . '</span>'
        . '<span class="bm-nf-colon">：</span><span class="bm-nf-content">' . e($content) . '</span></div>';
}

function board_meeting_case_no(int $n): string
{
    $digits = ['零', '一', '二', '三', '四', '五', '六', '七', '八', '九'];
    if ($n <= 0) {
        return (string) $n;
    }
    if ($n < 10) {
        return $digits[$n];
    }
    if ($n < 20) {
        return '十' . ($n % 10 === 0 ? '' : $digits[$n % 10]);
    }
    if ($n < 100) {
        return $digits[intdiv($n, 10)] . '十' . ($n % 10 === 0 ? '' : $digits[$n % 10]);
    }
    return (string) $n;
}

/**
 * 討論案由的「案由／說明／擬辦／決議」單元排版:標籤(4 全形字)靠左對齊,內容自標籤後起,
 * 內文若為「一、二、三…」或「（一）（二）…」多點,各點換行並懸掛縮排,續行對齊該點文字。
 */
function board_meeting_clause(string $label, string $text): string
{
    $lines = preg_split('/\r\n|\r|\n/', trim($text)) ?: [];
    $body = '';
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        $cls = 'bm-clause-line';
        if (preg_match('/^（[一二三四五六七八九十]+）/u', $line)) {
            $cls .= ' is-bracket';
        } elseif (preg_match('/^[一二三四五六七八九十百]+、/u', $line) || preg_match('/^\d+[、.)]/u', $line)) {
            $cls .= ' is-numbered';
        }
        $body .= '<p class="' . $cls . '">' . e($line) . '</p>';
    }
    if ($body === '') {
        $body = '<p class="bm-clause-line">　</p>';
    }

    return '<div class="bm-clause"><span class="bm-clause-label">' . e($label) . '</span>'
        . '<div class="bm-clause-body">' . $body . '</div></div>';
}

/** 讀取董事會議上傳的圖片附件為 data: URI,供列印時內嵌於文件之後。 */
function board_meeting_image_data_uri(string $storedPath): ?string
{
    $storedPath = trim($storedPath);
    if ($storedPath === '' || !str_starts_with($storedPath, 'private_uploads/board_meetings/')) {
        return null;
    }
    $full = storage_path($storedPath);
    if (!is_file($full) || !is_readable($full)) {
        return null;
    }
    $mimeByExt = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp'];
    $ext = strtolower(pathinfo($full, PATHINFO_EXTENSION));
    if (!isset($mimeByExt[$ext])) {
        return null;
    }
    $data = @file_get_contents($full);
    if ($data === false || $data === '') {
        return null;
    }
    return 'data:' . $mimeByExt[$ext] . ';base64,' . base64_encode($data);
}
$content = ob_get_clean();
require base_path('resources/views/layouts/main.php');
