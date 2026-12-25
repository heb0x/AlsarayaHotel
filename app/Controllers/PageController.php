<?php
require_once __DIR__ . '/../Models/RoomModel.php';
require_once __DIR__ . '/../Models/OfferModel.php';
require_once __DIR__ . '/../Models/ServiceModel.php';

class PageController {
     public function offers() {
        global $conn;
        
        $today = date('Y-m-d');
        // جلب العروض النشطة فقط (لم تنتهِ بعد)
        $offers_query = "SELECT * FROM offers 
                         WHERE end_date IS NULL OR end_date >= '$today'
                         ORDER BY id DESC";
        $offers_result = $conn->query($offers_query);
        
        require_once __DIR__ . '/../Views/Frontend/offers.php';
    }
    public function rooms() {
        global $conn;
        $roomModel = new RoomModel($conn);
        
        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $check_in = $_GET['in'] ?? $today;
        $check_out = $_GET['out'] ?? $tomorrow;
        
        $rooms_result = $roomModel->getRoomsWithConflictCount($check_in, $check_out);
        require_once __DIR__ . '/../Views/Frontend/rooms.php';
    }
    // public function offers() {
    //     global $conn;
    //     $offerModel = new OfferModel($conn);
    //     $offers_result = $offerModel->getAllOffers();
    //     require_once __DIR__ . '/../Views/Frontend/offers.php';
    // }
    public function services() {
        global $conn;
        $serviceModel = new ServiceModel($conn);
        $services_result = $serviceModel->getAllServices();
        require_once __DIR__ . '/../Views/Frontend/services.php';
    }
    
}

