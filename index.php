<?php
// File: transaction_tracker.php
header('Content-Type: text/html; charset=utf-8');

define('DATA_DIR', 'transaction_data');
@mkdir(DATA_DIR); // Create directory if it doesn't exist

// Helper functions
function getMonthlyFilename($month, $year) {
    return DATA_DIR . '/' . sprintf('%04d-%02d-transactions.csv', $year, $month);
}

function loadTransactions($month, $year) {
    $filename = getMonthlyFilename($month, $year);
    $transactions = [];
    
    if (file_exists($filename)) {
        $file = fopen($filename, 'r');
        if ($file) {
            // Skip header row
            fgetcsv($file);
            
            while (($data = fgetcsv($file)) !== false) {
                $transactions[] = [
                    'id' => $data[0],
                    'date' => $data[1],
                    'description' => $data[2],
                    'amount' => $data[3],
                    'category' => $data[4]
                ];
            }
            fclose($file);
        }
    }
    
    return $transactions;
}

function saveTransactions($month, $year, $transactions) {
    $filename = getMonthlyFilename($month, $year);
    
    $file = fopen($filename, 'w');
    if ($file) {
        // Write header
        fputcsv($file, ['id', 'date', 'description', 'amount', 'category']);
        
        // Write data
        foreach ($transactions as $tx) {
            fputcsv($file, [
                $tx['id'],
                $tx['date'],
                $tx['description'],
                $tx['amount'],
                $tx['category']
            ]);
        }
        
        fclose($file);
        return true;
    }
    
    return false;
}

// Handle actions
$current_month = date('m');
$current_year = date('Y');
$month = $_GET['month'] ?? $current_month;
$year = $_GET['year'] ?? $current_year;

$transactions = loadTransactions($month, $year);

// Process form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $new_id = uniqid();
                $transactions[] = [
                    'id' => $new_id,
                    'date' => $_POST['date'],
                    'description' => $_POST['description'],
                    'amount' => (float)$_POST['amount'],
                    'category' => $_POST['category']
                ];
                break;
                
            case 'delete':
                $transactions = array_filter($transactions, function($tx) {
                    return $tx['id'] !== $_POST['id'];
                });
                break;
                
            case 'update':
                foreach ($transactions as &$tx) {
                    if ($tx['id'] === $_POST['id']) {
                        $tx['date'] = $_POST['date'];
                        $tx['description'] = $_POST['description'];
                        $tx['amount'] = (float)$_POST['amount'];
                        $tx['category'] = $_POST['category'];
                        break;
                    }
                }
                break;
        }
        
        // Re-index array and save
        $transactions = array_values($transactions);
        saveTransactions($month, $year, $transactions);
        
        // Redirect to prevent form resubmission
        header("Location: ?month=$month&year=$year");
        exit();
    }
}

// Calculate total
$total = array_reduce($transactions, function($sum, $tx) {
    return $sum + $tx['amount'];
}, 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Local Transaction Tracker</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 text-gray-800 font-sans p-5">
    <div class="max-w-6xl mx-auto bg-white p-6 rounded-lg shadow-lg">
        <h1 class="text-3xl font-bold text-center border-b pb-4 mb-6 text-gray-800">Local Transaction Tracker</h1>
        
        <!-- Month & Year Selector -->
        <div class="flex flex-wrap items-center gap-4 mb-6">
            <label for="month" class="font-semibold">Month:</label>
            <select id="month" onchange="updateMonthYearFilter()" class="border rounded px-3 py-2">
                <?php for ($i = 1; $i <= 12; $i++): ?>
                    <option value="<?= $i ?>" <?= $i == $month ? 'selected' : '' ?>>
                        <?= date('F', mktime(0, 0, 0, $i, 1)) ?>
                    </option>
                <?php endfor; ?>
            </select>

            <label for="year" class="font-semibold">Year:</label>
            <select id="year" onchange="updateMonthYearFilter()" class="border rounded px-3 py-2">
                <?php for ($i = $current_year - 5; $i <= $current_year + 5; $i++): ?>
                    <option value="<?= $i ?>" <?= $i == $year ? 'selected' : '' ?>><?= $i ?></option>
                <?php endfor; ?>
            </select>

            <a href="<?= getMonthlyFilename($month, $year) ?>" download class="bg-blue-500 text-white font-semibold px-4 py-2 rounded hover:bg-blue-600">
                Download CSV for Excel
            </a>
        </div>

        <!-- Add New Transaction Form -->
        <div class="bg-gray-50 p-5 rounded mb-6">
            <h2 class="text-xl font-semibold mb-4">Add New Transaction</h2>
            <form method="post">
                <input type="hidden" name="action" value="add">
                <div class="flex flex-wrap gap-4">
                    <div class="flex-1 min-w-[200px]">
                        <label for="date" class="block mb-1 font-semibold">Date</label>
                        <input type="date" id="date" name="date" required value="<?= date('Y-m-d') ?>" class="w-full px-3 py-2 border rounded">
                    </div>
                    <div class="flex-1 min-w-[200px]">
                        <label for="description" class="block mb-1 font-semibold">Description</label>
                        <input type="text" id="description" name="description" required class="w-full px-3 py-2 border rounded">
                    </div>
                    <div class="flex-1 min-w-[200px]">
                        <label for="amount" class="block mb-1 font-semibold">Amount</label>
                        <input type="number" id="amount" name="amount" step="0.01" required class="w-full px-3 py-2 border rounded">
                    </div>
                    <div class="flex-1 min-w-[200px]">
                        <label for="category" class="block mb-1 font-semibold">Category</label>
                        <select id="category" name="category" required class="w-full px-3 py-2 border rounded">
                            <option value="">Select Category</option>
                            <option value="Food">Food</option>
                            <option value="Transport">Transport</option>
                            <option value="Housing">Housing</option>
                            <option value="Utilities">Utilities</option>
                            <option value="Entertainment">Entertainment</option>
                            <option value="Healthcare">Healthcare</option>
                            <option value="Education">Education</option>
                            <option value="Shopping">Shopping</option>
                            <option value="Income">Income</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="mt-4 bg-blue-500 text-white px-5 py-2 rounded font-semibold hover:bg-blue-600">Add Transaction</button>
            </form>
        </div>

        <!-- Transaction Table -->
        <h2 class="text-2xl font-semibold mb-4">Transactions for <?= date('F Y', mktime(0, 0, 0, $month, 1, $year)) ?></h2>
        
        <?php if (empty($transactions)): ?>
            <p class="text-gray-500">No transactions found for this month.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full border border-gray-200">
                    <thead class="bg-gray-100 text-left">
                        <tr>
                            <th class="p-3">Date</th>
                            <th class="p-3">Description</th>
                            <th class="p-3">Category</th>
                            <th class="p-3">Amount</th>
                            <th class="p-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $transaction): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="p-3"><?= htmlspecialchars(date('M j, Y', strtotime($transaction['date']))) ?></td>
                            <td class="p-3"><?= htmlspecialchars($transaction['description']) ?></td>
                            <td class="p-3"><?= htmlspecialchars($transaction['category']) ?></td>
                            <td class="p-3 text-right font-mono font-semibold <?= $transaction['amount'] < 0 ? 'text-red-500' : 'text-green-600' ?>">
                                <?= number_format($transaction['amount'], 2) ?>
                            </td>
                            <td class="p-3">
                                <form method="post" onsubmit="return confirm('Are you sure you want to delete this transaction?')" class="inline-block">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= htmlspecialchars($transaction['id']) ?>">
                                    <button type="submit" class="bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Monthly Total -->
            <div class="mt-6 text-right text-lg font-bold">
                Monthly Total:
                <span class="<?= $total < 0 ? 'text-red-500' : 'text-green-600' ?> text-2xl">
                    <?= number_format($total, 2) ?>
                </span>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function updateMonthYearFilter() {
            const month = document.getElementById('month').value;
            const year = document.getElementById('year').value;
            window.location.href = `?month=${month}&year=${year}`;
        }
    </script>
</body>
</html>
