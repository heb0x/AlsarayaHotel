<?php

class OfferModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    public function getAllOffers() {
        $sql = "SELECT * FROM offers ORDER BY id DESC";
        return $this->conn->query($sql);
    }

    public function getOfferById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM offers WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $offer = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        return $offer;
    }

    public function getAllOffersOrdered($orderBy = 'id DESC') {
        $allowed = ['id DESC', 'id ASC', 'discounted_price DESC', 'discounted_price ASC', 'title ASC', 'title DESC', 'start_date DESC', 'start_date ASC'];
        if (!in_array($orderBy, $allowed)) {
            $orderBy = 'id DESC';
        }
        $sql = "SELECT * FROM offers ORDER BY $orderBy";
        return $this->conn->query($sql);
    }

    public function deleteOffer($id) {
        $stmt_img = $this->conn->prepare("SELECT image FROM offers WHERE id = ?");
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

        $stmt = $this->conn->prepare("DELETE FROM offers WHERE id = ?");
        $stmt->bind_param("i", $id);
        $success = $stmt->execute();
        $stmt->close();
        return $success;
    }

    public function getTotalOffersCount() {
        $sql = "SELECT COUNT(*) as total FROM offers";
        $result = $this->conn->query($sql);
        if ($result && $row = $result->fetch_assoc()) {
            return $row['total'];
        }
        return 0;
    }
}
?>
