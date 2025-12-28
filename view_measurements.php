<?php
require_once 'config.php';

$conn = getDBConnection();

// Get filter parameters
$product_filter = $_GET['product_id'] ?? '';
$date_from = $_GET['date_from'] ?? date('Y-m-d', strtotime('-7 days'));
$date_to = $_GET['date_to'] ?? date('Y-m-d');

// Build query
$sql = "
    SELECT mr.*, ps.product_code, ps.nominal_dimension, ps.upper_tolerance, ps.lower_tolerance
    FROM measurement_readings mr
    JOIN product_specs ps ON mr.product_id = ps.id
    WHERE mr.measurement_date BETWEEN ? AND ?
";

$params = [$date_from, $date_to];
$types = "ss";

if (!empty($product_filter)) {
    $sql .= " AND mr.product_id = ?";
    $params[] = $product_filter;
    $types .= "s";
}

$sql .= " ORDER BY mr.measurement_date DESC, mr.created_at DESC";

$stmt = $conn->prepare($sql);
if ($types) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Get product list for filter
$products_result = $conn->query("SELECT id, product_code FROM product_specs ORDER BY product_code");
?>
<!DOCTYPE html>
<html>
<head>
    <title>View Measurements</title>
    <style>
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .in-tolerance { background-color: #d4edda; }
        .out-tolerance { background-color: #f8d7da; }
    </style>
</head>
<body>
    <h1>Measurement Records</h1>
    
    <form method="GET">
        <label>Product: 
            <select name="product_id">
                <option value="">All Products</option>
                <?php while($p = $products_result->fetch_assoc()): ?>
                    <option value="<?php echo $p['id']; ?>" <?php echo $product_filter == $p['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($p['product_code']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </label>
        
        <label>From: <input type="date" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>"></label>
        <label>To: <input type="date" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>"></label>
        
        <button type="submit">Filter</button>
    </form>
    
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Product</th>
                <th>Nominal (mm)</th>
                <th>Reading (mm)</th>
                <th>Deviation</th>
                <th>Tolerance</th>
                <th>Status</th>
                <th>Operator</th>
                <th>Machine</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $result->fetch_assoc()): 
                $deviation = $row['reading_value'] - $row['nominal_dimension'];
                $is_in_tolerance = ($deviation <= $row['upper_tolerance']) && ($deviation >= $row['lower_tolerance']);
                $tolerance_str = "+{$row['upper_tolerance']}/{$row['lower_tolerance']}";
            ?>
            <tr class="<?php echo $is_in_tolerance ? 'in-tolerance' : 'out-tolerance'; ?>">
                <td><?php echo htmlspecialchars($row['measurement_date']); ?></td>
                <td><?php echo htmlspecialchars($row['product_code']); ?></td>
                <td><?php echo number_format($row['nominal_dimension'], 3); ?></td>
                <td><?php echo number_format($row['reading_value'], 3); ?></td>
                <td><?php echo number_format($deviation, 3); ?></td>
                <td><?php echo htmlspecialchars($tolerance_str); ?></td>
                <td><?php echo $is_in_tolerance ? '✓ IN TOL' : '✗ OUT TOL'; ?></td>
                <td><?php echo htmlspecialchars($row['operator_name']); ?></td>
                <td><?php echo htmlspecialchars($row['machine_id']); ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</body>
</html>
<?php $conn->close(); ?>