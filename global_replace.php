<?php
$directory = new RecursiveDirectoryIterator('app');
$iterator = new RecursiveIteratorIterator($directory);
$files = [];

foreach ($iterator as $info) {
    if ($info->isFile() && $info->getExtension() === 'php') {
        $files[] = $info->getPathname();
    }
}

foreach ($files as $file) {
    $content = file_get_contents($file);
    $newContent = $content;

    // Direct replacements
    $newContent = str_replace('SalesInvoice', 'Invoice', $newContent);
    $newContent = str_replace('salesInvoice', 'invoice', $newContent);
    $newContent = str_replace('sales_invoice', 'invoice', $newContent);

    // SalesOrder -> ClientOrder
    $newContent = str_replace('SalesOrder', 'ClientOrder', $newContent);
    $newContent = str_replace('salesOrder', 'clientOrder', $newContent);
    $newContent = str_replace('sales_order', 'client_order', $newContent);

    // Some cases with $
    $newContent = str_replace('$SalesInvoice', '$Invoice', $newContent);
    $newContent = str_replace('$SalesOrder', '$ClientOrder', $newContent);

    if ($content !== $newContent) {
        file_put_contents($file, $newContent);
        echo "Updated $file\n";
    }
}
echo "Done.\n";
