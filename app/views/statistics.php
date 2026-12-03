<?php
require_once __DIR__.'/components.php';
$sort = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'goals';
$columns = ['goals'=>'Goals', 'assists'=>'Assists', 'contributions'=>'G+A'];
if (!array_key_exists($sort, $columns)) $sort = 'goals';
$rankedPlayers = [];
foreach (rankings($sort) as $player) {
    if ((int)$player['goals'] > 0 || (int)$player['assists'] > 0) {
        $rankedPlayers[] = $player;
    }
}
?>
<div class="statistics-page">
    <?php metric_cards(); ?>
    <section class="panel mt-4">
        <?php section_heading('Player statistics'); ?>
        <p class="panel-subtitle">Chỉ tính các trận Completed. Chọn chỉ số để sắp xếp.</p>
        <nav class="statistics-sort" aria-label="Sort player statistics">
            <?php foreach ($columns as $key=>$label): ?>
                <a href="<?= url('statistics',['sort'=>$key]) ?>" <?= $sort===$key?'aria-current="page"':'' ?>><?= e($label) ?> <?= $sort===$key?'↓':'↕' ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="table-responsive">
            <table class="table statistics-table">
                <caption class="visually-hidden">Player statistics — completed matches only</caption>
                <thead><tr><th scope="col">#</th><th scope="col">Player</th>
                    <?php foreach ($columns as $key=>$label): ?>
                        <th scope="col"><a href="<?= url('statistics',['sort'=>$key]) ?>"><?= e($label) ?> <?= $sort===$key?'↓':'↕' ?></a></th>
                    <?php endforeach; ?>
                </tr></thead>
                <tbody>
                    <?php foreach ($rankedPlayers as $i=>$p): ?>
                        <tr>
                            <td class="statistics-rank"><?= $i+1 ?></td>
                            <td class="statistics-player"><a class="table-player" href="<?= url('profile',['id'=>$p['id']]) ?>"><?= avatar($p) ?><span><?= e($p['full_name']) ?><small>#<?= e($p['jersey_number']) ?></small></span></a></td>
                            <?php foreach ($columns as $key=>$label): ?>
                                <td class="statistics-number <?= in_array($key,['goals','assists'],true)?'statistics-highlight':'' ?>" data-label="<?= e($label) ?>"><strong><?= e($p[$key]) ?></strong></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
