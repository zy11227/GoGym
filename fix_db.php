<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config/Database.php';

echo "<div style='font-family: sans-serif; padding: 30px;'>";

try {
    $db = Database::getInstance();

    $db->exec("CREATE TABLE IF NOT EXISTS `order_items` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `order_id` INT NOT NULL,
      `product_id` INT NOT NULL,
      `quantity` INT NOT NULL,
      `price` DECIMAL(10,2) NOT NULL
    )");
    echo "<h3 style='color:green;'>order_items ！</h3>";

    try {
        $db->exec("ALTER TABLE `orders` ADD COLUMN `shipping_status` VARCHAR(50) DEFAULT 'Processing'");
        echo "<h3 style='color:green;'>✅ 2. shipping_status ！</h3>";
    } catch (Exception $e) {
        echo "<h3 style='color:orange;'>⚠️ 2. shipping_status</h3>";
    }

    try {
        $db->exec("ALTER TABLE `orders` ADD COLUMN `estimated_delivery` DATE DEFAULT NULL");
        echo "<h3 style='color:green;'>✅ 3. estimated_delivery </h3>";
    } catch (Exception $e) {
        echo "<h3 style='color:orange;'>⚠️ 3. estimated_delivery </h3>";
    }

    echo "<hr><h2 style='color:blue;'>🎉 done</h2>";

} catch (Exception $e) {
    echo "<h2 style='color:red;'>❌ something went wrong：" . $e->getMessage() . "</h2>";
}

echo "</div>";
?>