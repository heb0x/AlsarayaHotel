<?php
require_once __DIR__ . '/../Models/RoomModel.php';
require_once __DIR__ . '/../Models/BookingModel.php';
require_once __DIR__ . '/../Models/ServiceModel.php';
require_once __DIR__ . '/../Models/OfferModel.php';

class AdminController {
    public function dashboard() {
        global $conn;
        
        $roomModel = new RoomModel($conn);
        $bookingModel = new BookingModel($conn);
        $serviceModel = new ServiceModel($conn);
        $offerModel = new OfferModel($conn);

        $rooms_count = $roomModel->getTotalRoomsCount();
        $bookings_count = $bookingModel->getTotalBookingsCount();
        $approved_count = $bookingModel->getApprovedBookingsCount();
        
        $services_check = $conn->query("SHOW TABLES LIKE 'services'");
        $services_count = ($services_check && $services_check->num_rows > 0) ? $serviceModel->getTotalServicesCount() : 0;
        
        $offers_check = $conn->query("SHOW TABLES LIKE 'offers'");
        $offers_count = ($offers_check && $offers_check->num_rows > 0) ? $offerModel->getTotalOffersCount() : 0;

        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $available_rooms = $roomModel->getAvailableRoomsCount($today, $tomorrow);
        
        $recent_bookings_res = $bookingModel->getRecentBookings(5);
        $recent_bookings = [];
        if ($recent_bookings_res && $recent_bookings_res->num_rows > 0) {
            while ($row = $recent_bookings_res->fetch_assoc()) {
                $recent_bookings[] = $row;
            }
        }
        
        require_once __DIR__ . '/../Views/Admin/dashboard.php';
    }
    public function manageRooms() {
        global $conn;
        $roomModel = new RoomModel($conn);

        $message = '';
        $messageType = '';

        if (isset($_GET['delete'])) {
            if (!isset($_GET['csrf_token']) || !verify_csrf_token($_GET['csrf_token'])) {
                http_response_code(403);
                die("<div style='font-family: \"Tajawal\", sans-serif; text-align: center; margin-top: 100px; direction: rtl;'><h2>❌ خطأ أمني (CSRF): عملية غير مصرح بها</h2><p>فشل التحقق من توكن الحماية الخاص بعملية الحذف. يرجى تحديث الصفحة والمحاولة مجدداً.</p></div>");
            }
            $id = (int)$_GET['delete'];
            if ($roomModel->deleteRoom($id)) {
                $message = "تم حذف الغرفة بنجاح!";
                $messageType = "success";
            } else {
                $message = "خطأ أثناء الحذف: " . $conn->error;
                $messageType = "error";
            }
        }

        $rooms_result = $roomModel->getAllRooms('id DESC');

        require_once __DIR__ . '/../Views/Admin/manage_rooms.php';
    }
    public function editService() {
    global $conn;
    require_once __DIR__ . '/../Views/Admin/edite_service.php';
}
public function editRoom() {
    global $conn;
    require_once __DIR__ . '/../Views/Admin/edit_room.php';
}
    public function manageBookings() {
        global $conn;
        $bookingModel = new BookingModel($conn);

        $message = '';
        $messageType = '';

        if (isset($_GET['action']) && isset($_GET['id'])) {
            $id = (int)$_GET['id'];
            $action = $_GET['action'];
            if ($action == 'delete') {
                if (!isset($_GET['csrf_token']) || !verify_csrf_token($_GET['csrf_token'])) {
                    http_response_code(403);
                    die("<div style='font-family: \"Tajawal\", sans-serif; text-align: center; margin-top: 100px; direction: rtl;'><h2>❌ خطأ أمني (CSRF): عملية غير مصرح بها</h2><p>فشل التحقق من توكن الحماية الخاص بعملية الحذف. يرجى تحديث الصفحة والمحاولة مجدداً.</p></div>");
                }
                if ($bookingModel->deleteBooking($id)) {
                    $message = "تم حذف الحجز بنجاح!";
                    $messageType = "success";
                }
            }
        }

        $bookings_result = $bookingModel->getAllBookingsWithRooms();

        require_once __DIR__ . '/../Views/Admin/manage_bookings.php';
    }
    public function manageOffers() {
        global $conn;
        $offerModel = new OfferModel($conn);

        $message = '';
        $messageType = '';

        if (isset($_GET['delete'])) {
            if (!isset($_GET['csrf_token']) || !verify_csrf_token($_GET['csrf_token'])) {
                http_response_code(403);
                die("<div style='font-family: \"Tajawal\", sans-serif; text-align: center; margin-top: 100px; direction: rtl;'><h2>❌ خطأ أمني (CSRF): عملية غير مصرح بها</h2><p>فشل التحقق من توكن الحماية الخاص بعملية الحذف. يرجى تحديث الصفحة والمحاولة مجدداً.</p></div>");
            }
            $id = (int)$_GET['delete'];
            if ($offerModel->deleteOffer($id)) {
                $message = "تم حذف العرض بنجاح!";
                $messageType = "success";
            } else {
                $message = "خطأ أثناء الحذف: " . $conn->error;
                $messageType = "error";
            }
        }

        $offers_result = $offerModel->getAllOffersOrdered();

        require_once __DIR__ . '/../Views/Admin/manage_offers.php';
    }
    public function editOffer() {
    global $conn;
    require_once __DIR__ . '/../Views/Admin/edit_offer.php';
}
    public function manageServices() {
        global $conn;
        $serviceModel = new ServiceModel($conn);

        $message = '';
        $messageType = '';

        if (isset($_GET['delete'])) {
            if (!isset($_GET['csrf_token']) || !verify_csrf_token($_GET['csrf_token'])) {
                http_response_code(403);
                die("<div style='font-family: \"Tajawal\", sans-serif; text-align: center; margin-top: 100px; direction: rtl;'><h2>❌ خطأ أمني (CSRF): عملية غير مصرح بها</h2><p>فشل التحقق من توكن الحماية الخاص بعملية الحذف. يرجى تحديث الصفحة والمحاولة مجدداً.</p></div>");
            }
            $id = (int)$_GET['delete'];
            if ($serviceModel->deleteService($id)) {
                $message = "تم حذف الخدمة بنجاح!";
                $messageType = "success";
            } else {
                $message = "خطأ أثناء الحذف: " . $conn->error;
                $messageType = "error";
            }
        }

        $services_result = $serviceModel->getAllServicesOrdered();

        require_once __DIR__ . '/../Views/Admin/manage_services.php';
    }
    public function addRoom() {
        global $conn; require_once __DIR__ . '/../Views/Admin/add_room.php';
    }
    public function addOffer() {
        global $conn; require_once __DIR__ . '/../Views/Admin/add_offer.php';
    }
    public function addService() {
        global $conn; require_once __DIR__ . '/../Views/Admin/add_service.php';
    }
}

