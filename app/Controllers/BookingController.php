<?php
require_once __DIR__ . '/../Models/RoomModel.php';
require_once __DIR__ . '/../Models/OfferModel.php';
require_once __DIR__ . '/../Models/BookingModel.php';
require_once __DIR__ . '/../Models/ServiceModel.php';
require_once __DIR__ . '/../Models/UserModel.php';

class BookingController {
    public function index() {
        global $conn;
        
        $booking_type = isset($_GET['type']) ? $_GET['type'] : 'room';
        $selected_id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_GET['room_id']) ? (int)$_GET['room_id'] : 0);
        $today = date('Y-m-d');
        
        $selected_item = null;
        $max_guests = 1;
        
        $roomModel = new RoomModel($conn);
        $offerModel = new OfferModel($conn);

        if ($selected_id > 0) {
            if ($booking_type == 'offer') {
                $selected_item = $offerModel->getOfferById($selected_id);
                if ($selected_item) {
                    $selected_item['type'] = 'offer';
                    $selected_item['price_field'] = 'discounted_price';
                    $selected_item['display_price'] = $selected_item['discounted_price'];
                    
                    if (!empty($selected_item['room_id'])) {
                        $room = $roomModel->getRoomById($selected_item['room_id']);
                        if ($room) {
                            $max_guests = $roomModel->getRoomCapacity($room['title']);
                        } else {
                            $max_guests = 4;
                        }
                    } else {
                        $max_guests = 5;
                    }
                }
            } else {
                $selected_item = $roomModel->getRoomById($selected_id);
                if ($selected_item) {
                    $selected_item['type'] = 'room';
                    $selected_item['price_field'] = 'price';
                    $selected_item['display_price'] = $selected_item['price'];
                    
                    $max_guests = $roomModel->getRoomCapacity($selected_item['title']);
                }
            }
        }
        
        if ($booking_type == 'offer') {
            $items_list = $offerModel->getAllOffers();
        } else {
            // Need a getRoomsForBooking method, or getAllRooms
            $items_list = $roomModel->getAllRooms();
        }

        require_once __DIR__ . '/../Views/Frontend/Booking.php';
    }
    public function makeBooking() {
        global $conn;
        
        $booking_type = $_POST['booking_type'] ?? $_GET['type'] ?? 'room';
        $item_id = $_POST['item_id'] ?? $_GET['item_id'] ?? $_GET['room_id'] ?? $_GET['id'] ?? null;
        $check_in = $_POST['check_in'] ?? $_GET['in'] ?? '';
        $check_out = $_POST['check_out'] ?? $_GET['out'] ?? '';
        $guests = $_POST['guests'] ?? $_GET['guests'] ?? 1;

        if (!isset($_SESSION['user_id'])) {
            show_php_dialog('الرجاء تسجيل الدخول أولاً لإتمام الحجز', 'login.php');
        }

        $roomModel = new RoomModel($conn);
        $offerModel = new OfferModel($conn);
        $serviceModel = new ServiceModel($conn);

        $item = null;
        $item_title = '';
        $item_price = 0;
        $is_offer = false;

        if ($booking_type == 'offer' && $item_id) {
            $item = $offerModel->getOfferById($item_id);
            if ($item) {
                $item_title = $item['title'];
                $item_price = $item['discounted_price'];
                $is_offer = true;
                
                if (empty($item['room_id'])) {
                    if (!empty($check_in) && !empty($check_out)) {
                        $db_rooms = $roomModel->getAvailableRoomsList($check_in, $check_out);
                    } else {
                        $db_rooms = $roomModel->getAllRooms();
                    }
                    
                    $available_rooms_list = [];
                    if ($db_rooms) {
                        while($r = $db_rooms->fetch_assoc()) {
                            // إذا كان العرض مخصصاً لنوع معين من الغرف
                            if (!empty($item['room_type']) && $r['room_type'] !== $item['room_type']) {
                                continue;
                            }
                            
                            if ($roomModel->getRoomCapacity($r['room_type']) >= $guests) {
                                $available_rooms_list[] = $r;
                            }
                        }
                    }
                } else {
                    $offer_room = $roomModel->getRoomById($item['room_id']);
                }
            } else {
                header("Location: offers.php");
                exit();
            }
        } elseif ($item_id) {
            $item = $roomModel->getRoomById($item_id);
            if ($item) {
                $item_title = $item['title'];
                $item_price = $item['price'];
                $is_offer = false;
            } else {
                header("Location: rooms.php");
                exit();
            }
        } else {
            header("Location: " . ($booking_type == 'offer' ? 'offers.php' : 'rooms.php'));
            exit();
        }

        $services_result = $serviceModel->getAllServices();

        require_once __DIR__ . '/../Views/Frontend/make_booking.php';
    }
    public function checkAvailability() {
        global $conn;
        header('Content-Type: application/json');

        $room_id = isset($_POST['room_id']) ? (int)$_POST['room_id'] : 0;
        $check_in = isset($_POST['check_in']) ? $_POST['check_in'] : '';
        $check_out = isset($_POST['check_out']) ? $_POST['check_out'] : '';

        if ($room_id == 0 || empty($check_in) || empty($check_out)) {
            echo json_encode(['available' => false, 'message' => 'بيانات غير مكتملة']);
            exit();
        }

        if ($check_in >= $check_out) {
            echo json_encode(['available' => false, 'message' => 'تاريخ المغادرة يجب أن يكون بعد تاريخ الدخول']);
            exit();
        }

        if ($check_in < date('Y-m-d')) {
            echo json_encode(['available' => false, 'message' => 'لا يمكن الحجز لتاريخ مضى']);
            exit();
        }

        $roomModel = new RoomModel($conn);
        $available = $roomModel->checkAvailability($room_id, $check_in, $check_out);

        if ($available) {
            echo json_encode(['available' => true, 'message' => 'الغرفة متاحة']);
        } else {
            echo json_encode(['available' => false, 'message' => 'عذراً، هذه الغرفة غير متاحة في الفترة المحددة. الرجاء اختيار تواريخ أخرى أو غرفة مختلفة.']);
        }
        exit();
    }
    public function submitBooking() {
        global $conn;

        // ========== إضافة الأعمدة المفقودة في جدول bookings ==========
        $columns_to_add = [
            'offer_id' => 'INT NULL',
            'guests' => 'INT DEFAULT 1',
            'passport_number' => 'VARCHAR(50) NULL',
            'payment_method' => 'VARCHAR(50) DEFAULT "cash"',
            'total_price' => 'DECIMAL(10,2) DEFAULT 0',
            'payment_status' => "ENUM('pending', 'paid', 'failed') DEFAULT 'pending'",
            'transaction_id' => 'VARCHAR(100) NULL'
        ];

        foreach ($columns_to_add as $column => $definition) {
            $check_column = $conn->query("SHOW COLUMNS FROM bookings LIKE '$column'");
            if ($check_column && $check_column->num_rows == 0) {
                $conn->query("ALTER TABLE bookings ADD COLUMN $column $definition");
            }
        }

        // التأكد من أن المستخدم مسجل دخول
        if (!isset($_SESSION['user_id'])) {
            die("يجب تسجيل الدخول أولاً لإتمام الحجز.");
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $user_id = $_SESSION['user_id'];
            
            // استقبال البيانات
            $booking_type = $_POST['booking_type'] ?? 'room';
            $item_id = $_POST['item_id'] ?? 0;
            $check_in = $_POST['check_in'] ?? '';
            $check_out = $_POST['check_out'] ?? '';
            $guests = $_POST['guests'] ?? 1;
            $full_name = $_POST['full_name'] ?? '';
            $phone = $_POST['phone'] ?? '';
            $passport_number = $_POST['passport_number'] ?? '';
            $payment_method = $_POST['payment_method'] ?? 'cash';
            
            // معالجة الخدمات الإضافية
            $services = isset($_POST['services']) ? implode(", ", $_POST['services']) : "لا يوجد";
            
            // التحقق من البيانات
            if (empty($item_id) || empty($check_in) || empty($check_out)) {
                die("بيانات الحجز غير مكتملة. الرجاء العودة والمحاولة مرة أخرى.");
            }
            
            // تحديد room_id و offer_id
            $offer_id = null;
            $item_price = $_POST['item_price'] ?? 0;
            
            if ($booking_type == 'offer') {
                $offer_id = $item_id;
                $room_id = $_POST['selected_room_id'] ?? 0;
                
                // جلب بيانات العرض للتحقق
                $offerModel = new OfferModel($conn);
                $offer = $offerModel->getOfferById($offer_id);
                if ($offer) {
                    if (!empty($offer['room_id'])) {
                        $room_id = $offer['room_id'];
                    }
                    
                    // التحقق من تاريخ الإقامة المسموح للعرض (stay dates)
                    $stay_start = $offer['stay_start_date'] ?? null;
                    $stay_end = $offer['stay_end_date'] ?? null;
                    if (!empty($stay_start) && !empty($stay_end)) {
                        if ($check_in < $stay_start || $check_out > $stay_end) {
                            show_php_dialog('تواريخ إقامتك تقع خارج فترة الإقامة المسموحة لهذا العرض (' . $stay_start . ' إلى ' . $stay_end . ').', 'Booking.php');
                            exit();
                        }
                    }
                }
            } else {
                $room_id = $item_id;
            }
            
            if (empty($room_id)) {
                show_php_dialog('الرجاء اختيار الغرفة.', 'Booking.php');
                exit();
            }
            
            // حساب السعر النهائي بأمان
            $roomModel = new RoomModel($conn);
            $room = $roomModel->getRoomById($room_id);
            if ($room) {
                $item_price = $room['price'];
                if ($booking_type == 'offer' && isset($offer)) {
                    $discount = $offer['discount_percentage'];
                    $item_price = $item_price - ($item_price * ($discount / 100));
                }
            }
            
            $bookingModel = new BookingModel($conn);

            // التحقق من عدم تداخل الحجوزات (Overlap Check) لجميع الحجوزات (عروض وغرف)
            if ($bookingModel->checkOverlap($room_id, $check_in, $check_out)) {
                show_php_dialog('نأسف! قام مستخدم آخر بحجز هذه الغرفة في نفس التواريخ المحددة. يرجى اختيار تواريخ أخرى أو غرفة أخرى.', 'Booking.php');
                exit();
            }
            
            // حساب عدد الليالي
            $date1 = new DateTime($check_in);
            $date2 = new DateTime($check_out);
            $nights = $date1->diff($date2)->days;
            if ($nights == 0) $nights = 1;
            
            // حساب إجمالي الخدمات
            $services_total = 0;
            if (isset($_POST['services']) && is_array($_POST['services'])) {
                foreach ($_POST['services'] as $service_id) {
                    $stmt_service = $conn->prepare("SELECT price FROM services WHERE id = ?");
                    $service_id_int = intval($service_id);
                    $stmt_service->bind_param("i", $service_id_int);
                    $stmt_service->execute();
                    $service_price_query = $stmt_service->get_result();
                    if ($service_price_query && $service_price_query->num_rows > 0) {
                        $services_total += $service_price_query->fetch_assoc()['price'];
                    }
                    $stmt_service->close();
                }
            }
            
            $total_price = ($item_price * $nights) + $services_total;
            
            // إنشاء رقم معاملة
            $transaction_id = 'TXN_' . strtoupper(uniqid()) . '_' . date('YmdHis');
            $payment_status = 'paid';
            
            $bookingData = [
                'user_id' => $user_id,
                'room_id' => $room_id,
                'offer_id' => $offer_id,
                'check_in' => $check_in,
                'check_out' => $check_out,
                'guests' => $guests,
                'customer_name' => $full_name,
                'phone' => $phone,
                'passport_number' => $passport_number,
                'payment_method' => $payment_method,
                'additional_services' => $services,
                'total_price' => $total_price,
                'status' => 'approved',
                'payment_status' => $payment_status,
                'transaction_id' => $transaction_id
            ];
            
            $booking_id = $bookingModel->createBooking($bookingData);
            
            if ($booking_id) {
                // ========== إرسال إيميل تأكيد للعميل ==========
require_once __DIR__ . '/../config/send_email.php';
                $userModel = new UserModel($conn);
                $user = $userModel->getUserById($user_id);
                $user_email = $user['email'];
                
                $roomModel = new RoomModel($conn);
                $room_name = 'غرفة';
                if ($room_id) {
                    $room = $roomModel->getRoomById($room_id);
                    if ($room) $room_name = $room['title'];
                }
                
                // إرسال الإيميل
                $email_sent = sendBookingConfirmation(
                    $user_email, 
                    $full_name, 
                    $booking_id, 
                    $check_in, 
                    $check_out, 
                    $room_name, 
                    $total_price,
                    $guests
                );
                
                require_once __DIR__ . '/../Views/Frontend/submit_booking.php';
            } else {
                show_php_dialog('❌ حدث خطأ أثناء الحجز', 'Booking.php');
            }
        } else {
            header("Location: Booking.php");
            exit();
        }
    }
    public function simulatePayment() {
        global $conn;

        if (!isset($_SESSION['user_id'])) {
            header("Location: login.php");
            exit();
        }

        $booking_type = $_POST['booking_type'] ?? $_GET['type'] ?? 'room';
        $item_id = $_POST['item_id'] ?? $_GET['id'] ?? 0;
        $selected_room_id = $_POST['selected_room_id'] ?? 0;
        $check_in = $_POST['check_in'] ?? $_GET['in'] ?? '';
        $check_out = $_POST['check_out'] ?? $_GET['out'] ?? '';
        $guests = $_POST['guests'] ?? $_GET['guests'] ?? 1;
        $item_price = $_POST['item_price'] ?? $_GET['price'] ?? 0;
        $full_name = $_POST['full_name'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $passport_number = $_POST['passport_number'] ?? '';
        $payment_method = $_POST['payment_method'] ?? 'cash';
        $services = $_POST['services'] ?? [];
        
        // حساب السعر النهائي بأمان
        $roomModel = new RoomModel($conn);
        $room_id_to_check = ($booking_type == 'offer' && empty($selected_room_id)) ? $item_id : (($booking_type == 'offer') ? $selected_room_id : $item_id);
        
        // تصحيح: بالنسبة للعروض، $item_id هو رقم العرض، $selected_room_id هو رقم الغرفة إذا كانت جميع الغرف
        $actual_room_id = $selected_room_id ?: $item_id;
        
        if ($booking_type == 'offer') {
            $offerModel = new OfferModel($conn);
            $offer = $offerModel->getOfferById($item_id);
            if ($offer && !empty($offer['room_id'])) {
                $actual_room_id = $offer['room_id'];
            }
        }
        
        $room = $roomModel->getRoomById($actual_room_id);
        if ($room) {
            $item_price = $room['price'];
            if ($booking_type == 'offer' && isset($offer)) {
                $discount = $offer['discount_percentage'];
                $item_price = $item_price - ($item_price * ($discount / 100));
            }
        }

        $_SESSION['temp_booking'] = [
            'booking_type' => $booking_type,
            'item_id' => $item_id,
            'selected_room_id' => $selected_room_id,
            'check_in' => $check_in,
            'check_out' => $check_out,
            'guests' => $guests,
            'item_price' => $item_price,
            'full_name' => $full_name,
            'phone' => $phone,
            'passport_number' => $passport_number,
            'payment_method' => $payment_method,
            'services' => $services
        ];

        $serviceModel = new ServiceModel($conn);
        $services_total = 0;
        if (!empty($services)) {
            foreach ($services as $service_id) {
                $service = $serviceModel->getServiceById($service_id);
                if ($service) {
                    $services_total += $service['price'];
                }
            }
        }

        $date1 = new DateTime($check_in);
        $date2 = new DateTime($check_out);
        $nights = $date1->diff($date2)->days;
        if ($nights == 0) $nights = 1;

        $total_amount = ($item_price * $nights) + $services_total;

        require_once __DIR__ . '/../Views/Frontend/simulate_payment.php';
    }
}
?>