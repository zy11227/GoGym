<?php
// Author : Lim Jia Li
//(Strategy Interface)
interface SortStrategy {
    public function sort(&$products);
}

//(Concrete Strategy A)
class PriceAscStrategy implements SortStrategy {
    public function sort(&$products) {
        usort($products, function($a, $b) {
            return $a->price <=> $b->price;
        });
    }
}

//(Concrete Strategy B)
class PriceDescStrategy implements SortStrategy {
    public function sort(&$products) {
        usort($products, function($a, $b) {
            return $b->price <=> $a->price;
        });
    }
}

//(Context Class)
class ProductSorter {
    private $strategy;

    public function setStrategy(SortStrategy $strategy) {
        $this->strategy = $strategy;
    }

    public function executeSort(&$products) {
        if ($this->strategy) {
            $this->strategy->sort($products);
        }
    }
}
?>