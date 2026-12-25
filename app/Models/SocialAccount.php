<?php
require_once __DIR__ . '/Database.php';

class SocialAccount {
    private $db;
    private $conn;
    
    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }
    
    /**
     * البحث عن حساب اجتماعي موجود أو إنشاء حساب جديد
     * @param string $provider اسم المزود (google, facebook)
     * @param array $providerData بيانات المزود (id)
     * @param array $userData بيانات المستخدم (email, name, avatar)
     * @return int معرف المستخدم (user_id)
     */
    public function findOrCreate($provider, $providerData, $userData) {
        // 1. البحث عن حساب اجتماعي موجود
        $sql = "SELECT * FROM social_accounts WHERE provider = ? AND provider_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ss", $provider, $providerData['id']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            // تحديث آخر تسجيل دخول
            $update = "UPDATE social_accounts SET last_login = NOW() WHERE id = ?";
            $stmt2 = $this->conn->prepare($update);
            $stmt2->bind_param("i", $row['id']);
            $stmt2->execute();
            $stmt2->close();
            $stmt->close();
            
            // إرجاع معرف المستخدم الموجود
            return $row['user_id'];
        }
        $stmt->close();
        
        // 2. التحقق من وجود مستخدم بنفس البريد الإلكتروني
        $user_id = null;
        
        // التأكد من أن البريد الإلكتروني ليس فارغاً
        if (empty($userData['email'])) {
            $userData['email'] = $providerData['id'] . '@' . $provider . '.local';
        }
        
        $sql = "SELECT id FROM users WHERE email = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $userData['email']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            // مستخدم موجود بنفس البريد
            $user_id = $row['id'];
        }
        $stmt->close();
        
        // 3. إذا لم يوجد مستخدم، قم بإنشاء مستخدم جديد
        if ($user_id === null) {
            $username = $this->generateUniqueUsername($userData['name']);
            $sql = "INSERT INTO users (username, email, password, role) VALUES (?, ?, '', 'user')";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("ss", $username, $userData['email']);
            
            if ($stmt->execute()) {
                $user_id = $this->conn->insert_id;
            } else {
                error_log("Failed to create user: " . $this->conn->error);
                throw new Exception("Could not create user account");
            }
            $stmt->close();
        }
        
        // 4. ربط الحساب الاجتماعي بالمستخدم
        $sql = "INSERT INTO social_accounts (user_id, provider, provider_id, email, name, avatar, last_login) 
                VALUES (?, ?, ?, ?, ?, ?, NOW())";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("isssss", $user_id, $provider, $providerData['id'], $userData['email'], $userData['name'], $userData['avatar']);
        
        if (!$stmt->execute()) {
            error_log("Failed to link social account: " . $this->conn->error);
        }
        $stmt->close();
        
        return $user_id;
    }
    
    /**
     * جلب بيانات المستخدم بواسطة ID
     * @param int $user_id معرف المستخدم
     * @return array|null بيانات المستخدم أو null إذا لم يوجد
     */
    public function getUserById($user_id) {
        $sql = "SELECT id, username, email, role FROM users WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
        return $user;
    }
    
    /**
     * البحث عن مستخدم بواسطة البريد الإلكتروني
     * @param string $email البريد الإلكتروني
     * @return array|null بيانات المستخدم أو null إذا لم يوجد
     */
    public function findUserByEmail($email) {
        $sql = "SELECT id, username, email, role FROM users WHERE email = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
        return $user;
    }
    
    /**
     * جلب بيانات المستخدم مع الحسابات الاجتماعية المرتبطة
     * @param int $user_id معرف المستخدم
     * @return array|null بيانات المستخدم مع الحسابات الاجتماعية
     */
    public function getUserWithSocialAccounts($user_id) {
        $user = $this->getUserById($user_id);
        if (!$user) {
            return null;
        }
        
        $sql = "SELECT provider, provider_id, email, name, avatar, created_at, last_login 
                FROM social_accounts 
                WHERE user_id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $socialAccounts = [];
        while ($row = $result->fetch_assoc()) {
            $socialAccounts[] = $row;
        }
        $stmt->close();
        
        $user['social_accounts'] = $socialAccounts;
        return $user;
    }
    
    /**
     * تحديث آخر تسجيل دخول للحساب الاجتماعي
     * @param int $social_account_id معرف الحساب الاجتماعي
     * @return bool
     */
    public function updateLastLogin($social_account_id) {
        $sql = "UPDATE social_accounts SET last_login = NOW() WHERE id = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $social_account_id);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }
    
    /**
     * إلغاء ربط حساب اجتماعي بمستخدم
     * @param int $user_id معرف المستخدم
     * @param string $provider اسم المزود
     * @return bool
     */
    public function unlinkSocialAccount($user_id, $provider) {
        $sql = "DELETE FROM social_accounts WHERE user_id = ? AND provider = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("is", $user_id, $provider);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }
    
    /**
     * إنشاء اسم مستخدم فريد بناءً على الاسم الأصلي
     * @param string $name الاسم الأصلي
     * @return string اسم مستخدم فريد
     */
    private function generateUniqueUsername($name) {
        // تنظيف الاسم: إزالة المسافات والأحرف الخاصة (يدعم العربية)
        $base = mb_strtolower(preg_replace('/[^\p{L}0-9]/u', '', $name), 'UTF-8');
        
        // إذا كان الاسم فارغاً بعد التنظيف، استخدم 'user'
        if (empty($base)) {
            $base = 'user';
        }
        
        // قطع الاسم إذا كان طويلاً جداً (حد أقصى 50 حرف)
        if (mb_strlen($base, 'UTF-8') > 45) {
            $base = mb_substr($base, 0, 45, 'UTF-8');
        }
        
        $username = $base;
        $counter = 1;
        
        // التحقق من uniqueness
        while (true) {
            $check = $this->conn->prepare("SELECT id FROM users WHERE username = ?");
            $check->bind_param("s", $username);
            $check->execute();
            $result = $check->get_result();
            
            if ($result->num_rows == 0) {
                $check->close();
                break;
            }
            $check->close();
            
            $username = $base . $counter;
            $counter++;
            
            // أمان إضافي: منع الحلقات اللانهائية
            if ($counter > 1000) {
                $username = $base . time();
                break;
            }
        }
        
        return $username;
    }
    
    /**
     * الحصول على اتصال قاعدة البيانات (للاستخدام الخارجي)
     * @return mysqli
     */
    public function getConnection() {
        return $this->conn;
    }
}
?>