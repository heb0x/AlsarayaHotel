<?php

class BookingModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getAllBookings() {
        $sql = "SELECT * FROM bookings ORDER BY created_at DESC";
        return $this->conn->query($sql);
    }

    public function getBookingById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM bookings WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $booking = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        return $booking;
    }

    public function getAllBookingsWithRooms() {
        $check = $this->conn->query("SHOW TABLES LIKE 'room_types'");
        if ($check->num_rows == 0) {
            $sql = "SELECT bookings.*, rooms.title as room_name 
                    FROM bookings 
                    JOIN rooms ON bookings.room_id = rooms.id 
                    ORDER BY bookings.id DESC";
        } else {
            $sql = "SELECT bookings.*, room_types.title as room_name 
                    FROM bookings 
                    JOIN rooms ON bookings.room_id = rooms.id 
                    JOIN room_types ON rooms.room_type_id = room_types.id
                    ORDER BY bookings.id DESC";
        }
        return $this->conn->query($sql);
    }

    public function deleteBooking($id) {
        $stmt = $this->conn->prepare("DELETE FROM bookings WHERE id = ?");
        $stmt->bind_param("i", $id);
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }

    public function getUserBookingsWithRoomTitle($user_id) {
        $check = $this->conn->query("SHOW TABLES LIKE 'room_types'");
        if ($check->num_rows == 0) {
            $stmt = $this->conn->prepare("SELECT b.*, r.title as room_name 
                    FROM bookings b 
                    JOIN rooms r ON b.room_id = r.id 
                    WHERE b.user_id = ? 
                    ORDER BY b.id DESC");
        } else {
            $stmt = $this->conn->prepare("SELECT b.*, rt.title as room_name 
                    FROM bookings b 
                    JOIN rooms r ON b.room_id = r.id 
                    JOIN room_types rt ON r.room_type_id = rt.id
                    WHERE b.user_id = ? 
                    ORDER BY b.id DESC");
        }
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result;
    }

    public function getTotalBookingsCount() {
        $sql = "SELECT COUNT(*) as total FROM bookings";
        $result = $this->conn->query($sql);
        if ($result && $row = $result->fetch_assoc()) {
            return $row['total'];
        }
        return 0;
    }

    public function getApprovedBookingsCount() {
        $check_column = $this->conn->query("SHOW COLUMNS FROM bookings LIKE 'status'");
        if ($check_column && $check_column->num_rows > 0) {
            $sql = "SELECT COUNT(*) as total FROM bookings WHERE status = 'approved'";
            $result = $this->conn->query($sql);
            if ($result && $row = $result->fetch_assoc()) {
                return $row['total'];
            }
        }
        return $this->getTotalBookingsCount();
    }

    public function getRecentBookings($limit = 5) {
        $limit = intval($limit);
        $check = $this->conn->query("SHOW TABLES LIKE 'room_types'");
        if ($check->num_rows == 0) {
            $stmt = $this->conn->prepare("SELECT b.*, r.title as room_name, u.username 
                    FROM bookings b 
                    JOIN rooms r ON b.room_id = r.id 
                    JOIN users u ON b.user_id = u.id 
                    ORDER BY b.id DESC LIMIT ?");
        } else {
            $stmt = $this->conn->prepare("SELECT b.*, rt.title as room_name, u.username 
                    FROM bookings b 
                    JOIN rooms r ON b.room_id = r.id 
                    JOIN room_types rt ON r.room_type_id = rt.id
                    JOIN users u ON b.user_id = u.id 
                    ORDER BY b.id DESC LIMIT ?");
        }
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result;
    }

    public function createBooking($data) {
        $user_id = intval($data['user_id']);
        $room_id = intval($data['room_id']);
        $offer_id = !empty($data['offer_id']) ? intval($data['offer_id']) : null;
        
        $check_in = $data['check_in'];
        $check_out = $data['check_out'];
        $guests = intval($data['guests']);
        $customer_name = $data['customer_name'];
        $phone = $data['phone'];
        $passport_number = $data['passport_number'];
        $payment_method = $data['payment_method'];
        $additional_services = $data['additional_services'];
        $total_price = floatval($data['total_price']);
        $status = $data['status'] ?? 'pending';
        $payment_status = $data['payment_status'] ?? 'pending';
        $transaction_id = $data['transaction_id'];

        $stmt = $this->conn->prepare("INSERT INTO bookings (
                    user_id, room_id, offer_id, check_in, check_out, guests, 
                    customer_name, phone, passport_number, payment_method,
                    additional_services, total_price, status, payment_status, transaction_id
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
                )");
        
        $stmt->bind_param("iiississsssdsss", 
            $user_id, $room_id, $offer_id, 
            $check_in, $check_out, $guests, 
            $customer_name, $phone, $passport_number, $payment_method,
            $additional_services, $total_price, $status, $payment_status, $transaction_id
        );
                
        $success = $stmt->execute();
        $insert_id = $this->conn->insert_id;
        $stmt->close();
        
        if ($success) {
            return $insert_id;
        }
        return false;
    }
    
    public function checkOverlap($room_id, $check_in, $check_out) {
        $stmt = $this->conn->prepare("SELECT id FROM bookings 
                WHERE room_id = ? 
                AND (status = 'approved' OR status = 'pending')
                AND (check_in < ? AND check_out > ?)");
        $stmt->bind_param("iss", $room_id, $check_out, $check_in);
        $stmt->execute();
        $result = $stmt->get_result();
        $overlap = $result && $result->num_rows > 0;
        $stmt->close();
        return $overlap;
    }
}
?>
