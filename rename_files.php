<?php
$files = array_merge(
    glob('app/Policies/*.php'),
    glob('app/Http/Requests/*.php')
);
foreach ($files as $file) {
    $newName = str_replace('SalesInvoice', 'Invoice', $file);
    $newName = str_replace('SalesOrder', 'ClientOrder', $newName);
    if ($file !== $newName) {
        rename($file, $newName);
        echo "Renamed $file to $newName\n";
    }
}
