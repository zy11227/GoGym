<?php
// Lim Jia Li
require_once __DIR__ . '/../config/Database.php';

class Product {
    public $id, $name, $price, $category, $product_type, $image_url, $description, $stock_quantity, $gallery_images;

    public function __construct($data) {
        $this->id = $data['id'] ?? 0;
        $this->name = $data['name'] ?? 'Unknown';
        $this->price = $data['price'] ?? 0.00;
        
        $this->category = $data['category'] ?? ($data['product_type'] ?? 'General');
        $this->product_type = $data['product_type'] ?? 'physical';
        $this->stock_quantity = $data['stock_quantity'] ?? 0;
        
        $raw_image = $data['image_url'] ?? '';
        if (empty($raw_image)) {
            $this->image_url = 'https://via.placeholder.com/150';
        } elseif (strpos($raw_image, 'http') === 0) {
            $this->image_url = $raw_image;
        } else {
            $this->image_url = '../' . $raw_image; 
        }
        
        $this->description = $data['description'] ?? 'No description available.';
        
        $gallery_str = $data['gallery_images'] ?? '';
        $this->gallery_images = $gallery_str ? explode(',', $gallery_str) : [];
    }
    
    public function getDetails() {
        $type = strtolower($this->product_type);
        if ($type === 'membership' || $type === 'digital') {
            return "🎫 VIRTUAL MEMBERSHIP";
        }
        return "📦 STOCK: " . $this->stock_quantity . " AVAILABLE";
    }

    public static function getAllProducts() {
        $apiUrl = "http://localhost/GoGym/api/get_products.php";
        $json = @file_get_contents($apiUrl);
        if ($json === false) return [];
        $data = json_decode($json, true);
        $products = [];
        if (is_array($data)) {
            foreach ($data as $item) {
                $products[] = new self($item);
            }
        }
        return $products;
    }
}
?>