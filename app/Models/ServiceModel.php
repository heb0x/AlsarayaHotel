<?php

class ServiceModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getAllServices() {
        $sql = "SELECT * FROM services ORDER BY title";
        return $this->conn->query($sql);
    }

    public function getServiceById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM services WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $service = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        return $service;
    }

    // ========== دالة تحديث الخدمة ==========
    public function updateService($id, $title, $description, $price, $image = null) {
        $price = floatval($price);
        
        if ($image) {
            // إذا تم رفع صورة جديدة
            $stmt = $this->conn->prepare("UPDATE services SET title = ?, description = ?, price = ?, image = ? WHERE id = ?");
            $stmt->bind_param("ssdsi", $title, $description, $price, $image, $id);
        } else {
            // بدون تغيير الصورة
            $stmt = $this->conn->prepare("UPDATE services SET title = ?, description = ?, price = ? WHERE id = ?");
            $stmt->bind_param("ssdi", $title, $description, $price, $id);
        }
        
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }

    public function getAllServicesOrdered($orderBy = 'id DESC') {
        $allowed = ['id DESC', 'id ASC', 'price DESC', 'price ASC', 'title ASC'];
        if (!in_array($orderBy, $allowed)) {
            $orderBy = 'id DESC';
        }
        $sql = "SELECT * FROM services ORDER BY $orderBy";
        return $this->conn->query($sql);
    }

    public function deleteService($id) {
        $stmt_img = $this->conn->prepare("SELECT image FROM services WHERE id = ?");
        $stmt_img->bind_param("i", $id);
        $stmt_img->execute();
        $img_result = $stmt_img->get_result();
        if ($img_result && $img_result->num_rows > 0) {
            $img_name = $img_result->fetch_assoc()['image'];
            $img_path = __DIR__ . '/../../../public/uploads/' . $img_name;
            if (!empty($img_name) && file_exists($img_path)) {
                unlink($img_path);
            }
        }
        $stmt_img->close();

        $stmt = $this->conn->prepare("DELETE FROM services WHERE id = ?");
        $stmt->bind_param("i", $id);
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }

    public function getTotalServicesCount() {
        $sql = "SELECT COUNT(*) as total FROM services";
        $result = $this->conn->query($sql);
        if ($result && $row = $result->fetch_assoc()) {
            return $row['total'];
        }
        return 0;
    }
}
?>