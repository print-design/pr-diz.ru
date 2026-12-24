<?php
include '../include/topscripts.php';
include './_pallet_list.php';

// Авторизация (те же роли, что и на странице списка)
if(!IsInRole(array(ROLE_NAMES[ROLE_TECHNOLOGIST], ROLE_NAMES[ROLE_STOREKEEPER], ROLE_NAMES[ROLE_MANAGER], ROLE_NAMES[ROLE_MANAGER_SENIOR]))) {
    include '../include/_unauthorized.php';
}

// Номер страницы, фильтр и сортировка берутся из адреса, как на странице списка
include '../include/pager_top.php';
$total_weight = GetPalletTotalWeight();
$pager_total_count = GetPalletTotalCount();
$pages_count = ceil($pager_total_count / $pager_take);
$fetcher = GetPalletList($pager_skip, $pager_take);
$rowcounter = 0;
?>
<!DOCTYPE html>
<html lang="ru">
    <head>
        <?php
        include '../include/head.php';
        ?>
        <style>
            /* В bootstrap для печати задан лист A3, из-за этого на A4 всё печатается мельче */
            /* Ориентация книжная, слева поле под подшивку (верх, право, низ, лево) */
            @page { size: A4 portrait; margin: 8mm 5mm 8mm 20mm; }
            
            body {
                font-family: Arial, sans-serif;
                padding: 0;
                min-width: 0 !important;
                color: black;
            }
            
            h1 {
                font-size: 24px;
                line-height: 30px;
            }
            
            table.table {
                border-collapse: separate;
                border-spacing: 0;
                border-bottom: 0;
            }
            
            /* Размер шрифта списка */
            table.table tr th, table.table tr td {
                font-size: 16px;
                line-height: 19px;
                height: auto;
                padding: 4px 3px;
                color: black;
                border: solid 1px gray;
                border-bottom: 0;
                border-left: 0;
            }
            
            table.table tr th:first-child, table.table tr td:first-child {
                border-left: solid 1px gray;
            }
            
            table.table tr:last-child td {
                border-bottom: solid 1px gray;
            }
            
            table.table td.comment {
                overflow-wrap: anywhere;
                min-width: 108px;
            }
            
            table.table tr th {
                font-size: 11px;
                line-height: 13px;
                font-weight: bold;
            }
            
            table.table tr {
                page-break-inside: avoid;
                break-inside: avoid;
            }
        </style>
    </head>
    <body>
        <h1>Паллеты, <?= number_format($total_weight ?? 0, 0, ',', ' ') ?> кг<?= $pages_count > 1 ? " (страница $pager_page из $pages_count)" : "" ?></h1>
        <table class="table">
            <thead>
                <tr>
                    <th>Дата<br />прихода</th>
                    <th>Марка пленки</th>
                    <th>Толщ.,<br />мкм</th>
                    <th>Плотн.,<br />г/м<sup>2</sup></th>
                    <th>Шир.,<br />мм</th>
                    <th>Вес,<br />кг</th>
                    <th>Длина,<br />м</th>
                    <th>Поставщик</th>
                    <th>ID паллета</th>
                    <th>Рулонов</th>
                    <th>№ ячейки</th>
                    <th>Комментарий</th>
                </tr>
            </thead>
            <tbody>
                <?php
                while ($row = $fetcher->Fetch()):
                $rowcounter++;
                ?>
                <tr>
                    <td><?= $row['date'] ?></td>
                    <td><?= htmlspecialchars($row['film'] ?? '') ?></td>
                    <td class="text-right"><?= $row['thickness'] ?></td>
                    <td class="text-right"><?= round($row['density'] ?? 0, 2) ?></td>
                    <td class="text-right"><?= $row['width'] ?></td>
                    <td class="text-right"><?= $row['net_weight'] ?></td>
                    <td class="text-right"><?= $row['length'] ?></td>
                    <td><?= htmlspecialchars($row['supplier'] ?? '') ?></td>
                    <td class="text-nowrap"><?= "П".$row['id'] ?></td>
                    <td class="text-nowrap"><?= $row['rolls_number'].' из '.($row['absent_rolls_number'] + $row['rolls_number']) ?></td>
                    <td class="text-nowrap font-weight-bold"><?= htmlspecialchars($row['cell'] ?? '') ?></td>
                    <td class="comment"><?= htmlspecialchars($row['comment'] ?? '') ?></td>
                </tr>
                <?php
                endwhile;
                ?>
            </tbody>
        </table>
        <?php
        if($rowcounter == 0) {
            echo '<p>Ничего не найдено.</p>';
        }
        ?>
        <script>
            window.print();
        </script>
    </body>
</html>
