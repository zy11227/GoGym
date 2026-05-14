<?php
// Lim Jia Li
require_once __DIR__ . '/../models/Product.php';

class ShopController {
    public function index() {
        $products = Product::getAllProducts();
        require_once __DIR__ . '/../views/shop.php';
    }
}
?>