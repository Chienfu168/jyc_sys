<?php
$active = 'work-plans';
$documentTitle = roc_year($year) . ' 年度工作計畫';
ob_start();
?>
<?php require base_path('resources/views/shared/print-header.php'); ?>

<section class="panel">
    <div class="panel-header no-print">
        <div>
            <p class="eyebrow">主管機關核備</p>
            <h2><?= e($documentTitle) ?></h2>
        </div>
        <div class="actions">
            <a class="btn" href="/work-plans?year=<?= e((string) roc_year($year)) ?>">返回列表</a>
            <?php if ($relatedBudget): ?>
                <a class="btn" href="/annual-budgets/<?= e((string) $relatedBudget['id']) ?>">查看同年度經費預算表</a>
            <?php endif; ?>
            <button class="btn primary" type="button" onclick="window.print()">列印 / 另存 PDF</button>
        </div>
    </div>

    <div class="work-plan-annual-intro">
        <p>一、計畫依據：本基金會捐助章程第2條。</p>
        <p>二、計畫目標：依據本基金會之宗旨、目的與業務相關之工作計畫。</p>
        <p>三、實施內容：</p>
    </div>

    <div class="table-wrap">
        <table class="data-table work-plan-annual-table">
            <colgroup>
                <col style="width: 12%">
                <col style="width: 30%">
                <col style="width: 10%">
                <col style="width: 7%">
                <col style="width: 7%">
                <col style="width: 20%">
                <col style="width: 14%">
            </colgroup>
            <thead>
            <tr>
                <th rowspan="2">工作項目</th>
                <th rowspan="2">實施內容</th>
                <th rowspan="2">經費預算<br>(單位：新台幣元)</th>
                <th colspan="2">執行期間</th>
                <th rowspan="2">預期成果</th>
                <th rowspan="2">備註</th>
            </tr>
            <tr>
                <th>起</th>
                <th>迄</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <?php if ($row['type'] === 'category'): ?>
                    <tr class="wpa-category">
                        <td><?= e($row['letter']) ?>、<?= e($row['label']) ?></td>
                        <td></td>
                        <td class="amount"><?= e(work_plan_annual_money($row['subtotal'])) ?></td>
                        <td colspan="2"></td>
                        <td></td>
                        <td></td>
                    </tr>
                <?php else: ?>
                    <?php $plan = $row['plan']; ?>
                    <tr>
                        <td><?= e($plan['title']) ?></td>
                        <td><?= nl2br(e(work_plan_annual_content($plan))) ?></td>
                        <td class="amount"><?= e(work_plan_annual_money($plan['budget_total'])) ?></td>
                        <td class="wpa-date"><?= e($plan['period_start'] ? work_plan_annual_date($plan['period_start']) : '-') ?></td>
                        <td class="wpa-date"><?= e($plan['period_end'] ? work_plan_annual_date($plan['period_end']) : '-') ?></td>
                        <td><?= nl2br(e($plan['expected_outcomes'] ?: '-')) ?></td>
                        <td><?= nl2br(e($plan['notes'] ?: '-')) ?></td>
                    </tr>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="7" class="empty-state">本年度尚未建立工作計畫。</td></tr>
            <?php endif; ?>
            </tbody>
            <?php if ($rows): ?>
                <tfoot>
                <tr class="wpa-total">
                    <th colspan="2">預算總計</th>
                    <th class="amount"><?= e(work_plan_annual_money($grandTotal)) ?></th>
                    <th colspan="4"></th>
                </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>

    <p class="print-notes">填表說明：實施內容欄位應敘明辦理地點及參加對象之區域，備註欄位應敘明預估受益或參加人數。</p>

    <?php
    $signatureContext = 'work-plans-annual';
    require base_path('resources/views/shared/signatures.php');
    ?>
</section>
<?php
/** 將計畫目標與實施地點／對象合併為「實施內容」欄位文字,比照範本格式。 */
function work_plan_annual_content(array $plan): string
{
    $lines = [];
    $objective = trim((string) ($plan['objective'] ?? ''));
    if ($objective !== '') {
        $lines[] = $objective;
    }
    $serviceArea = trim((string) ($plan['service_area'] ?? ''));
    if ($serviceArea !== '') {
        $lines[] = '實施地點：' . $serviceArea;
    }
    $targetAudience = trim((string) ($plan['target_audience'] ?? ''));
    if ($targetAudience !== '') {
        $lines[] = '實施對象：' . $targetAudience;
    }

    return $lines ? implode("\n", $lines) : '-';
}

function work_plan_annual_money($value): string
{
    return number_format((float) $value, 0);
}

/** 執行期間欄位用的精簡民國日期(如「115/7/1」),避免窄欄位逐字斷行。 */
function work_plan_annual_date(string $date): string
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches)) {
        return '-';
    }

    return sprintf('%d/%d/%d', ((int) $matches[1]) - 1911, (int) $matches[2], (int) $matches[3]);
}

$content = ob_get_clean();
require base_path('resources/views/layouts/main.php');
