<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$orders = \App\Models\ClientOrder::withoutGlobalScopes()->whereNull('branch_id')->get();
foreach ($orders as $order) {
    if ($order->employee_id_sales) {
        $employee = \App\Models\Employee::find($order->employee_id_sales);
        if ($employee && $employee->branch_id) {
            $order->branch_id = $employee->branch_id;
            $order->save();
            echo "Updated Order ID {$order->order_id} to branch_id {$employee->branch_id}\n";
        }
    }
}
