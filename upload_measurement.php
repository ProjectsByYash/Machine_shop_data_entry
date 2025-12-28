<?php
require_once 'config.php';

$message = '';
$success = false;

// Process form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn = getDBConnection();
    
    try {
        // Get form data
        $product_id = $_POST['product_id'];
        $measurement_date = $_POST['measurement_date'];
        $reading_value = $_POST['reading_value'];
        $operator_name = $_POST['operator_name'] ?? '';
        $machine_id = $_POST['machine_id'] ?? '';
        $shift = $_POST['shift'] ?? '';
        $comments = $_POST['comments'] ?? '';
        
        // Validate required fields
        if (empty($product_id) || empty($measurement_date) || empty($reading_value)) {
            throw new Exception("Product, Date, and Reading Value are required!");
        }
        
        // Validate reading value is numeric
        if (!is_numeric($reading_value)) {
            throw new Exception("Reading value must be a number!");
        }
        
        // Prepare SQL statement
        $stmt = $conn->prepare("
            INSERT INTO measurement_readings 
            (product_id, measurement_date, reading_value, operator_name, machine_id, shift, comments) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->bind_param(
            "ssdssss",
            $product_id,
            $measurement_date,
            $reading_value,
            $operator_name,
            $machine_id,
            $shift,
            $comments
        );
        
        // Execute the statement
        if ($stmt->execute()) {
            $success = true;
            $message = "Measurement successfully recorded!";
        } else {
            throw new Exception("Error recording measurement: " . $stmt->error);
        }
        
        $stmt->close();
        
    } catch (Exception $e) {
        $message = "Error: " . $e->getMessage();
    } finally {
        $conn->close();
    }
}

// Get product list for dropdown
function getProductList() {
    $conn = getDBConnection();
    $products = [];
    
    $sql = "SELECT id, product_code, nominal_dimension FROM product_specs ORDER BY product_code";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
    }
    
    $conn->close();
    return $products;
}

$products = getProductList();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Dimensional Measurements</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f5f7fa;
            padding: 20px;
            color: #333;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            padding: 30px;
        }
        
        h1 {
            color: #2c3e50;
            margin-bottom: 20px;
            text-align: center;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
        }
        
        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-weight: bold;
            text-align: center;
        }
        
        .success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
        }
        
        input[type="text"],
        input[type="number"],
        input[type="date"],
        select,
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        input:focus,
        select:focus,
        textarea:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.2);
        }
        
        .required {
            color: #e74c3c;
        }
        
        .form-row {
            display: flex;
            gap: 20px;
        }
        
        .form-row .form-group {
            flex: 1;
        }
        
        .submit-btn {
            background-color: #3498db;
            color: white;
            border: none;
            padding: 15px 30px;
            font-size: 18px;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
            transition: background-color 0.3s;
            font-weight: 600;
        }
        
        .submit-btn:hover {
            background-color: #2980b9;
        }
        
        .info-box {
            background-color: #f8f9fa;
            border-left: 4px solid #3498db;
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 0 5px 5px 0;
        }
        
        .info-box h3 {
            color: #2c3e50;
            margin-bottom: 10px;
        }
        
        .info-box ul {
            padding-left: 20px;
        }
        
        .info-box li {
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Dimensional Measurement Upload</h1>
        
        <?php if ($message): ?>
            <div class="message <?php echo $success ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <div class="info-box">
            <h3>Product Specifications (Customer: customer1)</h3>
            <ul>
                <li>Product A: 20.000mm ±0.150mm</li>
                <li>Product B: 55.000mm ±0.150mm</li>
                <li>Product C: 56.000mm ±0.150mm</li>
            </ul>
            <p><strong>Note:</strong> All dimensions are for final bore with tolerance of +0.15mm/-0.15mm</p>
        </div>
        
        <form method="POST" action="">
            <div class="form-row">
                <div class="form-group">
                    <label for="product_id">Product <span class="required">*</span></label>
                    <select name="product_id" id="product_id" required>
                        <option value="">Select Product</option>
                        <?php foreach ($products as $product): ?>
                            <option value="<?php echo $product['id']; ?>">
                                <?php echo htmlspecialchars($product['product_code'] . ' (' . $product['nominal_dimension'] . 'mm)'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="measurement_date">Measurement Date <span class="required">*</span></label>
                    <input type="date" 
                           name="measurement_date" 
                           id="measurement_date" 
                           value="<?php echo date('Y-m-d'); ?>" 
                           required>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="reading_value">Reading Value (mm) <span class="required">*</span></label>
                    <input type="number" 
                           name="reading_value" 
                           id="reading_value" 
                           step="0.001" 
                           placeholder="Enter measurement in mm" 
                           required>
                </div>
                
                <div class="form-group">
                    <label for="operator_name">Operator Name</label>
                    <input type="text" 
                           name="operator_name" 
                           id="operator_name" 
                           placeholder="Optional">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="machine_id">Machine ID</label>
                    <input type="text" 
                           name="machine_id" 
                           id="machine_id" 
                           placeholder="e.g., HMC-001">
                </div>
                
                <div class="form-group">
                    <label for="shift">Shift</label>
                    <select name="shift" id="shift">
                        <option value="">Select Shift</option>
                        <option value="Day">Day</option>
                        <option value="Night">Night</option>
                        <option value="Swing">Swing</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label for="comments">Comments / Notes</label>
                <textarea name="comments" 
                          id="comments" 
                          rows="3" 
                          placeholder="Any additional notes about this measurement"></textarea>
            </div>
            
            <button type="submit" class="submit-btn">Upload Measurement</button>
        </form>
    </div>
    
    <script>
        // Set focus to first field
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('product_id').focus();
            
            // Validate reading value on input
            document.getElementById('reading_value').addEventListener('input', function(e) {
                if (this.value && isNaN(this.value)) {
                    this.setCustomValidity('Please enter a valid number');
                } else {
                    this.setCustomValidity('');
                }
            });
        });
    </script>
</body>
</html>