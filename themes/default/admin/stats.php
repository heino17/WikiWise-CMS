<?php
$today = (int)($today ?? 0);
$yesterday = (int)($yesterday ?? 0);
$week = (int)($week ?? 7);
$month = (int)($month ?? 30);
$total = (int)($total ?? 0);
$chart = is_array($chart ?? null) ? $chart : [];
$topRows = is_array($topRows ?? null) ? $topRows : [];
$retentionDays = (int)($retentionDays ?? 365);
$statsEnabled = !isset($statsEnabled) || !empty($statsEnabled);

$chartMax = 1;
foreach ($chart as $row) {
    $chartMax = max($chartMax, (int)($row['views'] ?? 0));
}
$fmtDay = static function (string $ymd): string {
    $ts = strtotime($ymd);
    return $ts ? date('d.m.', $ts) : $ymd;
};
$firstDate = $chart !== [] ? (string)($chart[0]['date'] ?? '') : '';
$lastDate = $chart !== [] ? (string)($chart[count($chart) - 1]['date'] ?? '') : '';
$midDate = $chart !== [] ? (string)($chart[(int)floor((count($chart) - 1) / 2)]['date'] ?? '') : '';
$topMax = 1;
foreach ($topRows as $row) {
    $topMax = max($topMax, (int)($row['views'] ?? 0));
}
$summary = [
    ['num' => $today, 'label' => t('stats_today')],
    ['num' => $yesterday, 'label' => t('stats_yesterday')],
    ['num' => $week, 'label' => t('stats_7d')],
    ['num' => $month, 'label' => t('stats_30d')],
    ['num' => $total, 'label' => t('stats_total')],
];
?>
<h1><?= e(t('stats')) ?></h1>
<p class="hint"><?= e(sprintf(t('stats_hint'), $retentionDays)) ?></p>
<?php if (!$statsEnabled): ?>
    <p class="hint stats-off-hint"><?= e(t('stats_off_hint')) ?></p>
<?php endif; ?>

<div class="stats-summary">
    <?php foreach ($summary as $item): ?>
        <div class="stats-stat">
            <span class="stats-stat-num"><?= (int)$item['num'] ?></span>
            <span class="stats-stat-label"><?= e($item['label']) ?></span>
        </div>
    <?php endforeach; ?>
</div>

<section class="stats-section" aria-labelledby="stats-chart-heading">
    <h2 id="stats-chart-heading"><?= e(t('stats_chart_title')) ?></h2>
    <?php if ($month === 0): ?>
        <p class="messages-empty"><?= e(t('stats_empty')) ?></p>
    <?php else: ?>
        <div class="stats-chart-wrap">
            <div class="stats-chart" role="img" aria-label="<?= e(t('stats_chart_title')) ?>">
                <?php foreach ($chart as $idx => $row):
                    $date = (string)($row['date'] ?? '');
                    $views = (int)($row['views'] ?? 0);
                    $pct = $chartMax > 0 ? (int)round($views / $chartMax * 100) : 0;
                    $isToday = $idx === count($chart) - 1;
                    $ts = strtotime($date);
                    $title = ($ts ? date('d.m.Y', $ts) : $date) . ': ' . $views . ' ' . t('stats_views');
                ?>
                    <span class="stats-bar<?= $views === 0 ? ' is-empty' : '' ?><?= $isToday ? ' is-today' : '' ?>" title="<?= e($title) ?>">
                        <span class="stats-bar-fill" style="height: <?= $pct ?>%"></span>
                    </span>
                <?php endforeach; ?>
            </div>
            <div class="stats-chart-labels" aria-hidden="true">
                <span><?= e($fmtDay($firstDate)) ?></span>
                <span><?= e($fmtDay($midDate)) ?></span>
                <span><?= e($fmtDay($lastDate)) ?></span>
            </div>
        </div>
    <?php endif; ?>
</section>

<section class="stats-section" aria-labelledby="stats-top-heading">
    <h2 id="stats-top-heading"><?= e(t('stats_top_title')) ?></h2>
    <?php if ($topRows === []): ?>
        <p class="messages-empty"><?= e(t('stats_empty')) ?></p>
    <?php else: ?>
        <table class="table files-table stats-table">
            <thead>
                <tr>
                    <th scope="col"><?= e(t('stats_col_page')) ?></th>
                    <th scope="col"><?= e(t('stats_today')) ?></th>
                    <th scope="col"><?= e(t('stats_30d')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($topRows as $row):
                    $slug = (string)($row['slug'] ?? '');
                    $title = (string)($row['title'] ?? $slug);
                    $lang = (string)($row['lang'] ?? '');
                    $views = (int)($row['views'] ?? 0);
                    $share = $topMax > 0 ? (int)round($views / $topMax * 100) : 0;
                    $exists = !empty($row['exists']);
                ?>
                    <tr>
                        <td data-label="<?= e(t('stats_col_page')) ?>">
                            <?php if ($exists): ?>
                                <a href="<?= e(url($slug)) ?>"><?= e($title) ?></a>
                            <?php else: ?>
                                <span><?= e($title) ?></span>
                            <?php endif; ?>
                            <div class="stats-page-meta">
                                <?php if ($lang !== ''): ?><span class="stats-lang"><?= e(lang_short($lang)) ?></span><?php endif; ?>
                                <code>/<?= e($slug) ?></code>
                            </div>
                        </td>
                        <td data-label="<?= e(t('stats_today')) ?>"><?= (int)($row['today'] ?? 0) ?></td>
                        <td data-label="<?= e(t('stats_30d')) ?>">
                            <span class="stats-top-count"><?= $views ?></span>
                            <span class="stats-share" aria-hidden="true"><span style="width: <?= $share ?>%"></span></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<?php if ($total > 0): ?>
    <div class="stats-foot">
        <form method="post" action="<?= e(url('admin/stats/clear')) ?>" onsubmit="return confirm(<?= e(json_encode(t('stats_clear_confirm'), JSON_UNESCAPED_UNICODE)) ?>);">
            <?= csrf_field() ?>
            <button type="submit" class="button-danger"><?= e(t('stats_clear')) ?></button>
        </form>
    </div>
<?php endif; ?>
