<?php
class StatisticsHelper {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function getCustomerCount() {
        try {
            $stmt = $this->pdo->query("SELECT COUNT(DISTINCT user_id) as customer_count FROM orders");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['customer_count'] >= 100 ? $result['customer_count'] : 100;
        } catch (PDOException $e) {
            return 100; // Default fallback
        }
    }
    
    public function getDesignsCount() {
        try {
            $stmt = $this->pdo->query("SELECT COUNT(*) as design_count FROM designs");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['design_count'] >= 200 ? $result['design_count'] : 200;
        } catch (PDOException $e) {
            return 200; // Default fallback
        }
    }
    
    public function formatNumber($number) {
        if ($number >= 1000) {
            return round($number/1000, 1) . 'k+';
        }
        return $number . '+';
    }
    
    public function getStatistics() {
        return [
            'customers' => $this->formatNumber($this->getCustomerCount()),
            'designs' => $this->formatNumber($this->getDesignsCount()),
            'support' => '24/7'
        ];
    }
}
?>
