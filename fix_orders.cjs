const fs = require('fs');
const path = require('path');

function replaceInFile(filePath, replacements) {
    if (!fs.existsSync(filePath)) return;
    let content = fs.readFileSync(filePath, 'utf8');
    let changed = false;
    replacements.forEach(([regex, replacement]) => {
        const newContent = content.replace(regex, replacement);
        if (newContent !== content) {
            content = newContent;
            changed = true;
        }
    });
    if (changed) {
        fs.writeFileSync(filePath, content);
        console.log('Updated ' + filePath);
    }
}

// 1. Rename and update OrderPolicy.php
const oldPolicyPath = 'app/Policies/OrderPolicy.php';
const newPolicyPath = 'app/Policies/ClientOrderPolicy.php';
if (fs.existsSync(oldPolicyPath)) {
    let content = fs.readFileSync(oldPolicyPath, 'utf8');
    content = content.replace(/class OrderPolicy/g, 'class ClientOrderPolicy');
    content = content.replace(/use App\\Models\\Order;/g, 'use App\\Models\\ClientOrder;');
    content = content.replace(/Order \$order/g, 'ClientOrder $order');
    content = content.replace(/sales-orders/g, 'client-orders');
    fs.writeFileSync(newPolicyPath, content);
    fs.unlinkSync(oldPolicyPath);
    console.log('Renamed OrderPolicy to ClientOrderPolicy and updated contents.');
}

// 2. Update Controllers & Providers
const filesToUpdate = [
    'app/Http/Controllers/Admin/ClientOrderController.php',
    'app/Http/Controllers/Admin/ClientOrderReviewController.php',
    'app/Http/Controllers/Admin/InvoiceController.php',
    'app/Http/Controllers/Client/ClientOnlineOrderController.php',
    'app/Providers/AppServiceProvider.php',
    'app/View/Composers/PendingClientOrderComposer.php'
];

filesToUpdate.forEach(file => {
    replaceInFile(file, [
        [/\bOrder::/g, 'ClientOrder::'],
        [/new Order\(/g, 'new ClientOrder('],
        [/use App\\Models\\Order;/g, 'use App\\Models\\ClientOrder;'],
        [/Order \$order/g, 'ClientOrder $order'],
        [/App\\Policies\\OrderPolicy::class/g, 'App\\Policies\\ClientOrderPolicy::class'],
        [/App\\Models\\Order::class/g, 'App\\Models\\ClientOrder::class']
    ]);
});
