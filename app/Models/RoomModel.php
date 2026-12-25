<?php

class RoomModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getAllRooms($orderBy = 'id DESC') {
        // ترتيب آمن لتجنب حقن SQL
        $allowed = ['id DESC', 'id ASC', 'price DESC', 'price ASC', 'title ASC'];
        if (!in_array($orderBy, $allowed)) {
            $orderBy = 'rooms.id DESC';
        } else {
            // Map old column names to new ones
            $orderBy = str_replace(
                ['id', 'price', 'title'], 
                ['rooms.id', 'room_types.price', 'room_types.title'], 
                $orderBy
            );
        }
        
        // التحقق من وجود الجداول الجديدة، إذا لم تكن موجودة، قم بإرجاع البيانات القديمة
        $check = $this->conn->query("SHOW TABLES LIKE 'room_types'");
        if ($check->num_rows == 0) {
            $sql = "SELECT * FROM rooms ORDER BY " . str_replace('rooms.id', 'id', $orderBy);
            return $this->conn->query($sql);
        }

        $sql = "SELECT rooms.id, rooms.room_number, rooms.status, 
                       room_types.title, room_types.description, room_types.price, room_types.image, room_types.room_type,
                       (SELECT CONCAT('[', GROUP_CONCAT(CONCAT('\"', amenities.name, '\"')), ']') 
                        FROM room_type_amenities 
                        JOIN amenities ON room_type_amenities.amenity_id = amenities.id 
                        WHERE room_type_amenities.room_type_id = room_types.id) as services
                FROM rooms 
                JOIN room_types ON rooms.room_type_id = room_types.id 
                ORDER BY $orderBy";
        return $this->conn->query($sql);
    }

    public function deleteRoom($id) {
        // Fallback for legacy
        $check = $this->conn->query("SHOW TABLES LIKE 'room_types'");
        if ($check->num_rows == 0) {
            $stmt_img = $this->conn->prepare("SELECT image FROM rooms WHERE id = ?");
            $stmt_img->bind_param("i", $id);
            $stmt_img->execute();
            $img_result = $stmt_img->get_result();
            if ($img_result && $img_result->num_rows > 0) {
                $img_name = $img_result->fetch_assoc()['image'];
                $img_path = __DIR__ . '/../../../public/uploads/' . $img_name;
                if (file_exists($img_path) && !empty($img_name)) unlink($img_path);
            }
            $stmt_img->close();
            $stmt = $this->conn->prepare("DELETE FROM rooms WHERE id = ?");
            $stmt->bind_param("i", $id);
            return $stmt->execute();
        }

        // New Logic
        $stmt_img = $this->conn->prepare("SELECT room_types.image FROM rooms JOIN room_types ON rooms.room_type_id = room_types.id WHERE rooms.id = ?");
        $stmt_img->bind_param("i", $id);
        $stmt_img->execute();
        $img_result = $stmt_img->get_result();
        $stmt = $this->conn->prepare("DELETE FROM rooms WHERE id = ?");
        $stmt->bind_param("i", $id);
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }

    public function checkAvailability($room_id, $check_in, $check_out) {
        $stmt = $this->conn->prepare("SELECT id FROM bookings 
                WHERE room_id = ? 
                AND (status = 'approved' OR status = 'pending')
                AND (check_in < ? AND check_out > ?)");
        $stmt->bind_param("iss", $room_id, $check_out, $check_in);
        $stmt->execute();
        $result = $stmt->get_result();
        $available = $result && $result->num_rows == 0;
        $stmt->close();
        return $available;
    }
    
    public function addRoom($data, $image_name) {
        $check = $this->conn->query("SHOW TABLES LIKE 'room_types'");
        if ($check->num_rows == 0) {
            // Legacy add
            $this->conn->query("ALTER TABLE rooms ADD COLUMN IF NOT EXISTS room_type VARCHAR(50) NULL");
            $this->conn->query("ALTER TABLE rooms ADD COLUMN IF NOT EXISTS services TEXT NULL");
            $stmt = $this->conn->prepare("INSERT INTO rooms (title, description, price, image, room_type, services) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssdsss", $data['title'], $data['description'], $data['price'], $image_name, $data['room_type'], $data['services_json']);
            return $stmt->execute();
        }

        $title = $data['title'];
        $description = $data['description'];
        $price = (float)$data['price'];
        $room_type = $data['room_type'];
        $services_json = $data['services_json'];
        
        // Check if room_type exists
        $stmt = $this->conn->prepare("SELECT id FROM room_types WHERE title = ? AND price = ?");
        $stmt->bind_param("sd", $title, $price);
        $stmt->execute();
        $rt_res = $stmt->get_result();
        
        if ($rt_res->num_rows > 0) {
            $rt_id = $rt_res->fetch_assoc()['id'];
        } else {
            $stmt_ins = $this->conn->prepare("INSERT INTO room_types (title, description, price, image, room_type) VALUES (?, ?, ?, ?, ?)");
            $stmt_ins->bind_param("ssdss", $title, $description, $price, $image_name, $room_type);
            if (!$stmt_ins->execute()) return false;
            $rt_id = $this->conn->insert_id;
            
            // Handle amenities
            $services = json_decode($services_json, true);
            if (is_array($services)) {
                foreach ($services as $service) {
                    $service = trim($service);
                    if (empty($service)) continue;
                    
                    $stmt_am = $this->conn->prepare("SELECT id FROM amenities WHERE name = ?");
                    $stmt_am->bind_param("s", $service);
                    $stmt_am->execute();
                    $am_res = $stmt_am->get_result();
                    if ($am_res->num_rows > 0) {
                        $am_id = $am_res->fetch_assoc()['id'];
                    } else {
                        $stmt_am_ins = $this->conn->prepare("INSERT INTO amenities (name, icon) VALUES (?, 'fa-check')");
                        $stmt_am_ins->bind_param("s", $service);
                        $stmt_am_ins->execute();
                        $am_id = $this->conn->insert_id;
                    }
                    $this->conn->query("INSERT IGNORE INTO room_type_amenities (room_type_id, amenity_id) VALUES ($rt_id, $am_id)");
                }
            }
        }
        
        // Physical room
        $room_num = "R-" . rand(100, 999);
        $stmt_room = $this->conn->prepare("INSERT INTO rooms (room_number, room_type_id) VALUES (?, ?)");
        $stmt_room->bind_param("si", $room_num, $rt_id);
        return $stmt_room->execute();
    }

    public function getDistinctRoomTitles() {
        $check = $this->conn->query("SHOW TABLES LIKE 'room_types'");
        if ($check->num_rows == 0) {
            return $this->conn->query("SELECT DISTINCT title FROM rooms");
        }
        return $this->conn->query("SELECT DISTINCT title FROM room_types");
    }

    public function getRoomById($id) {
        $check = $this->conn->query("SHOW TABLES LIKE 'room_types'");
        if ($check->num_rows == 0) {
            $stmt = $this->conn->prepare("SELECT * FROM rooms WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $res = $stmt->get_result();
            return $res ? $res->fetch_assoc() : null;
        }

        $stmt = $this->conn->prepare("SELECT rooms.id, rooms.room_number, rooms.status, 
                       room_types.title, room_types.description, room_types.price, room_types.image, room_types.room_type,
                       (SELECT CONCAT('[', GROUP_CONCAT(CONCAT('\"', amenities.name, '\"')), ']') 
                        FROM room_type_amenities 
                        JOIN amenities ON room_type_amenities.amenity_id = amenities.id 
                        WHERE room_type_amenities.room_type_id = room_types.id) as services
                FROM rooms 
                JOIN room_types ON rooms.room_type_id = room_types.id 
                WHERE rooms.id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result ? $result->fetch_assoc() : null;
    }

    public function getTotalRoomsCount() {
        $result = $this->conn->query("SELECT COUNT(*) as total FROM rooms");
        if ($result && $row = $result->fetch_assoc()) return $row['total'];
        return 0;
    }

    public function getRoomsWithConflictCount($check_in, $check_out) {
        $check = $this->conn->query("SHOW TABLES LIKE 'room_types'");
        if ($check->num_rows == 0) {
            $stmt = $this->conn->prepare("SELECT r.*, 
                    (SELECT COUNT(*) FROM bookings b 
                     WHERE b.room_id = r.id 
                     AND (b.status = 'approved' OR b.status = 'pending') 
                     AND (b.check_in < ? AND b.check_out > ?)) as conflict_count
                    FROM rooms r");
            $stmt->bind_param("ss", $check_out, $check_in);
            $stmt->execute();
            return $stmt->get_result();
        }

        $stmt = $this->conn->prepare("SELECT rooms.id, rooms.room_number, rooms.status, 
                       room_types.title, room_types.description, room_types.price, room_types.image, room_types.room_type,
                    (SELECT COUNT(*) FROM bookings b 
                     WHERE b.room_id = rooms.id 
                     AND (b.status = 'approved' OR b.status = 'pending') 
                     AND (b.check_in < ? AND b.check_out > ?)) as conflict_count
                    FROM rooms 
                    JOIN room_types ON rooms.room_type_id = room_types.id");
        $stmt->bind_param("ss", $check_out, $check_in);
        $stmt->execute();
        return $stmt->get_result();
    }

    public function getAvailableRoomsCount($check_in, $check_out) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) as available FROM rooms WHERE id NOT IN (
            SELECT room_id FROM bookings 
            WHERE (status = 'approved' OR status = 'pending')
            AND (check_in < ? AND check_out > ?)
        )");
        $stmt->bind_param("ss", $check_out, $check_in);
        $stmt->execute();
        $result = $stmt->get_result();
        $count = 0;
        if ($result && $row = $result->fetch_assoc()) {
            $count = $row['available'];
        }
        $stmt->close();
        return $count;
    }

    public function updateRoom($id, $title, $description, $price, $image, $room_type_key, $services_array) {
        $check = $this->conn->query("SHOW TABLES LIKE 'room_types'");
        if ($check->num_rows == 0) {
            // Legacy schema update
            $services_json = json_encode($services_array);
            $stmt = $this->conn->prepare("UPDATE rooms SET title = ?, description = ?, price = ?, image = ?, room_type = ?, services = ? WHERE id = ?");
            $stmt->bind_param("ssdsssi", $title, $description, $price, $image, $room_type_key, $services_json, $id);
            return $stmt->execute();
        } else {
            // New normalized schema update
            
            // Get physical room details
            $stmt = $this->conn->prepare("SELECT room_type_id FROM rooms WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($res->num_rows == 0) return false;
            $row = $res->fetch_assoc();
            $room_type_id = $row['room_type_id'];
            $stmt->close();
            
            // Update room_types
            $stmt_type = $this->conn->prepare("UPDATE room_types SET title = ?, description = ?, price = ?, image = ?, room_type = ? WHERE id = ?");
            $stmt_type->bind_param("ssdssi", $title, $description, $price, $image, $room_type_key, $room_type_id);
            if (!$stmt_type->execute()) return false;
            
            // Update amenities
            $this->conn->query("DELETE FROM room_type_amenities WHERE room_type_id = " . intval($room_type_id));
            
            if (!empty($services_array) && is_array($services_array)) {
                foreach ($services_array as $service) {
                    $service_str = $this->conn->real_escape_string($service);
                    $check_am = $this->conn->query("SELECT id FROM amenities WHERE name = '$service_str'");
                    if ($check_am->num_rows > 0) {
                        $am_id = $check_am->fetch_assoc()['id'];
                    } else {
                        $this->conn->query("INSERT INTO amenities (name) VALUES ('$service_str')");
                        $am_id = $this->conn->insert_id;
                    }
                    $this->conn->query("INSERT INTO room_type_amenities (room_type_id, amenity_id) VALUES ($room_type_id, $am_id)");
                }
            }
            return true;
        }
    }
    
    public function getAvailableRoomsList($check_in, $check_out) {
        $check = $this->conn->query("SHOW TABLES LIKE 'room_types'");
        if ($check->num_rows == 0) {
            $stmt = $this->conn->prepare("SELECT * FROM rooms WHERE id NOT IN (
                SELECT room_id FROM bookings 
                WHERE (status = 'approved' OR status = 'pending')
                AND (check_in < ? AND check_out > ?)
            ) ORDER BY title");
            $stmt->bind_param("ss", $check_out, $check_in);
            $stmt->execute();
            return $stmt->get_result();
        }

        $stmt = $this->conn->prepare("SELECT rooms.id, rooms.room_number, rooms.status, 
                       room_types.title, room_types.description, room_types.price, room_types.image, room_types.room_type,
                       (SELECT CONCAT('[', GROUP_CONCAT(CONCAT('\"', amenities.name, '\"')), ']') 
                        FROM room_type_amenities 
                        JOIN amenities ON room_type_amenities.amenity_id = amenities.id 
                        WHERE room_type_amenities.room_type_id = room_types.id) as services
                FROM rooms 
                JOIN room_types ON rooms.room_type_id = room_types.id 
                WHERE rooms.id NOT IN (
                    SELECT room_id FROM bookings 
                    WHERE (status = 'approved' OR status = 'pending')
                    AND (check_in < ? AND check_out > ?)
                ) ORDER BY room_types.title");
        $stmt->bind_param("ss", $check_out, $check_in);
        $stmt->execute();
        return $stmt->get_result();
    }

    public function getRoomCapacity($type) {
        $room_type = strtolower($type);
        if ($room_type === 'single') return 1;
        elseif ($room_type === 'double') return 2;
        elseif ($room_type === 'family') return 5;
        elseif ($room_type === 'suite') return 4;
        elseif ($room_type === 'presidential') return 6;
        else return 2;
    }
}
?>
