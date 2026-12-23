<?php
// All queries that use input go through a prepared statement.
class Database
{
    // XAMPP connection for all four portals
    private $host = "localhost";
    private $user = "root";
    private $pass = "";
    private $dbname = "foodloop";
    private $conn;

    public function __construct($install = false)
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->conn = new mysqli(
            getenv("FOODLOOP_HOST") ?: $this->host,
            getenv("FOODLOOP_USER") ?: $this->user,
            getenv("FOODLOOP_PASS") ?: $this->pass,
            $install ? null : $this->dbname,
            (int) (getenv("FOODLOOP_PORT") ?: 3306)
        );
        $this->conn->set_charset('utf8mb4');
        $this->conn->query("SET time_zone = '+06:00'");

        if ($install) {
            // This is the project's fixed schema file. Never pass form input to multi_query.
            $schema = file_get_contents(__DIR__ . '/path.sql');
            $this->conn->multi_query($schema);
            while ($this->conn->more_results()) {
                $this->conn->next_result();
            }
        }
    }

    public function __destruct()
    {
        if (isset($this->conn)) {
            $this->conn->close();
        }
    }

    private function run($sql, $types = '', $values = [])
    {
        $stmt = $this->conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$values);
        }
        $stmt->execute();
        return $stmt;
    }

    private function rows($sql, $types = '', $values = [])
    {
        $stmt = $this->run($sql, $types, $values);
        $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $data;
    }

    private function one($sql, $types = '', $values = [])
    {
        $rows = $this->rows($sql, $types, $values);
        return $rows[0] ?? null;
    }

    public function transaction($operation)
    {
        $this->conn->begin_transaction();
        try {
            $result = $operation();
            $this->conn->commit();
            return $result;
        } catch (Throwable $error) {
            $this->conn->rollback();
            throw $error;
        }
    }

    // Administrator, donor, receiver and volunteer accounts.
    public function hasAdmin()
    {
        return (bool) $this->one("SELECT id FROM users WHERE role='admin' AND status='approved' LIMIT 1");
    }

    // Serialize first-admin registration even when two forms are submitted together.
    public function registerAdmin($data, $password, $local)
    {
        return $this->transaction(function () use ($data, $password, $local) {
            $this->one("SELECT role_name FROM roles WHERE role_name='admin' FOR UPDATE");
            $admin = $this->one("SELECT id FROM users
                WHERE role='admin' AND status='approved' ORDER BY id LIMIT 1 FOR UPDATE");
            $status = (!$admin && $local) ? "approved" : "pending";
            $this->createUser($data, $password, "admin", $status);
            return $status;
        });
    }

    public function needsAdminUpgrade()
    {
        return (bool) $this->one("SELECT 1 FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'
            AND COLUMN_NAME = 'admin_slot'");
    }

    public function hasRoleTable()
    {
        return (bool) $this->one("SELECT 1 FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'
            AND COLUMN_NAME = 'role' AND REFERENCED_TABLE_NAME = 'roles'");
    }

    public function userExist($username, $email)
    {
        $sql = "SELECT id FROM users WHERE username = ? OR email = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('ss', $username, $email);
        $stmt->execute();
        $stmt->store_result();
        $exists = $stmt->num_rows > 0;
        $stmt->close();
        return $exists;
    }

    public function createUser($data, $password, $role, $status = 'pending')
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (name, phone, email, username, password, role, status,
                area, address, gender, extra) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->run($sql, 'sssssssssss', [
            $data['name'], $data['phone'], $data['email'], $data['username'], $hash,
            $role, $status, $data['area'], $data['address'], $data['gender'], $data['extra']
        ]);
        $id = $stmt->insert_id;
        $this->logEvent($id, 'user_registered');
        return $id;
    }

    public function findAccount($login)
    {
        $sql = "SELECT id, name, username, email, role, status, session_version, password
                FROM users WHERE username = ? OR email = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ss", $login, $login);
        $stmt->execute();
        $account = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $account;
    }

    public function getUser($id)
    {
        return $this->one("SELECT id, name, username, email, phone, role, status, area,
            address, gender, extra, session_version FROM users WHERE id=?", 'i', [$id]);
    }

    public function updateProfile($id, $data)
    {
        $this->run("UPDATE users SET name=?, phone=?, area=?, address=?, gender=?, extra=? WHERE id=?",
            'ssssssi', [$data['name'], $data['phone'], $data['area'], $data['address'],
                $data['gender'], $data['extra'], $id]);
        $this->logEvent($id, 'profile_updated');
    }

    public function changePassword($id, $password)
    {
        $this->run("UPDATE users SET password=?, session_version=session_version+1 WHERE id=?",
            'si', [password_hash($password, PASSWORD_DEFAULT), $id]);
        $this->run("DELETE FROM remember_tokens WHERE user_id=?", 'i', [$id]);
        $this->logEvent($id, 'password_changed');
    }

    public function members($adminId)
    {
        return $this->rows("SELECT u.id, u.name, r.display_name AS role, u.username, u.area,
            u.extra, u.created_at, u.status, u.email, u.phone
            FROM users u JOIN roles r ON u.role = r.role_name
            WHERE u.id <> ? AND (u.role <> 'admin' OR u.status IN ('pending','rejected'))
            ORDER BY u.status='pending' DESC, u.id DESC", "i", [$adminId]);
    }

    public function setMemberStatus($adminId, $id, $old, $new)
    {
        $stmt = $this->run("UPDATE users SET status=?, session_version=session_version+1
            WHERE id=? AND status=? AND id<>?
            AND (role <> 'admin' OR status IN ('pending','rejected'))",
            'sisi', [$new, $id, $old, $adminId]);
        if (!$stmt->affected_rows) {
            throw new DomainException('That account has changed. Please check its current status.');
        }
        $this->run("DELETE FROM remember_tokens WHERE user_id=?", 'i', [$id]);
        $this->logEvent($adminId, 'account_' . $new, null, $id);
    }

    public function attempts($key)
    {
        $this->run("DELETE FROM login_attempts WHERE created_at < NOW() - INTERVAL 10 MINUTE");
        return $this->one("SELECT COUNT(*) AS total FROM login_attempts WHERE attempt_key=?",
            's', [$key])['total'];
    }

    public function recordAttempt($key, $success)
    {
        $sql = $success ? "DELETE FROM login_attempts WHERE attempt_key=?"
                        : "INSERT INTO login_attempts (attempt_key) VALUES (?)";
        $this->run($sql, 's', [$key]);
    }

    public function remember($userId, $token)
    {
        $this->run("DELETE FROM remember_tokens WHERE expires_at <= NOW()");
        $this->run("INSERT INTO remember_tokens (user_id, digest, expires_at)
            VALUES (?, ?, NOW() + INTERVAL 7 DAY)", 'is', [$userId, hash('sha256', $token)]);
    }

    public function forget($token)
    {
        return $this->run("DELETE FROM remember_tokens WHERE digest=?",
            's', [hash('sha256', $token)])->affected_rows;
    }

    public function consumeToken($token)
    {
        $row = $this->one("SELECT user_id FROM remember_tokens WHERE digest=? AND expires_at>NOW()",
            's', [hash('sha256', $token)]);
        if ($row && $this->forget($token)) {
            return $this->getUser($row['user_id']);
        }
        return null;
    }

    public function logEvent($userId, $event, $donationId = null, $memberId = null)
    {
        $this->run("INSERT INTO activity (user_id, event, donation_id, member_id) VALUES (?,?,?,?)",
            'isii', [$userId, $event, $donationId, $memberId]);
    }

    public function activity($user)
    {
        $sql = "SELECT a.event, u.username, m.username AS member, d.title,
                a.created_at AS timestamp FROM activity a JOIN users u ON u.id=a.user_id
                LEFT JOIN users m ON m.id=a.member_id LEFT JOIN donations d ON d.id=a.donation_id";
        $end = " ORDER BY a.id DESC LIMIT 50";
        if ($user['role'] === 'admin') {
            return $this->rows($sql . $end);
        }
        return $this->rows($sql . " WHERE a.user_id=? OR a.member_id=? OR d.donor_id=?
            OR ((d.receiver_id=? OR d.volunteer_id=?) AND a.member_id IS NULL
            AND a.user_id IN (d.donor_id, d.receiver_id, d.volunteer_id))" . $end,
            'iiiii', array_fill(0, 5, $user['id']));
    }

    // Donations and handoffs.
    public function addDonation($donorId, $data)
    {
        $sql = "INSERT INTO donations (donor_id, title, category, quantity, area,
                pickup_address, deadline, notes) VALUES (?,?,?,?,?,?,?,?)";
        $stmt = $this->run($sql, 'ississss', [$donorId, $data['title'], $data['category'],
            $data['quantity'], $data['area'], $data['pickup_address'], $data['deadline'], $data['notes']]);
        $this->logEvent($donorId, 'donation_posted', $stmt->insert_id);
    }

    public function editDonation($userId, $id, $version, $data)
    {
        $stmt = $this->run("UPDATE donations SET title=?, category=?, quantity=?, area=?,
            pickup_address=?, deadline=?, notes=?, version=version+1
            WHERE id=? AND donor_id=? AND version=? AND status='available' AND deadline>NOW()",
            'ssissssiii', [$data['title'], $data['category'], $data['quantity'], $data['area'],
                $data['pickup_address'], $data['deadline'], $data['notes'], $id, $userId, $version]);
        if (!$stmt->affected_rows) {
            throw new DomainException('This listing changed or expired. Check your dashboard.');
        }
        $this->logEvent($userId, 'donation_edited', $id);
    }

    public function donationById($id, $lock = false)
    {
        $sql = "SELECT * FROM donations WHERE id=?";
        return $this->one($sql . ($lock ? " FOR UPDATE" : ""), 'i', [$id]);
    }

    public function transition($row, $userId, $event)
    {
        $sql = "UPDATE donations SET status=?, receiver_id=?, volunteer_id=?, method=?, delivery_address=?,
            version=version+1, completed_at=IF(?='completed',NOW(),NULL) WHERE id=? AND version=?";
        $stmt = $this->run($sql, 'siisssii', [$row['status'], $row['receiver_id'], $row['volunteer_id'],
            $row['method'], $row['delivery_address'], $row['status'], $row['id'], $row['version']]);
        if (!$stmt->affected_rows) {
            throw new DomainException('Someone updated this listing first. Please refresh.');
        }
        $this->logEvent($userId, $event, $row['id'], $row['previous_receiver'] ?? null);
    }

    public function impact()
    {
        return $this->one("SELECT COALESCE(SUM(IF(d.status='completed',d.quantity,0)),0) AS portions,
            COUNT(IF(d.status='completed',1,NULL)) AS shared,
            COUNT(IF(d.status='available' AND d.deadline>NOW() AND u.status='approved',1,NULL)) AS available
            FROM donations d JOIN users u ON u.id=d.donor_id");
    }

    // Each portal sees only the listings that belong to it.
    public function dashboard($user)
    {
        $sql = "SELECT d.*, donor.name AS donor, donor.phone AS donor_phone,
                r.name AS receiver, r.phone AS receiver_phone,
                v.name AS volunteer, v.phone AS volunteer_phone
                FROM donations d JOIN users donor ON donor.id = d.donor_id
                LEFT JOIN users r ON r.id = d.receiver_id
                LEFT JOIN users v ON v.id = d.volunteer_id";

        switch ($user["role"]) {
            case "admin":
                return $this->rows($sql . " ORDER BY d.id DESC");
            case "donor":
                $sql .= " WHERE d.donor_id = ?";
                break;
            case "receiver":
                $sql .= " WHERE d.receiver_id = ?";
                break;
            case "volunteer":
                $sql .= " WHERE d.volunteer_id = ?";
                break;
            default:
                return [];
        }
        return $this->rows($sql . " ORDER BY d.id DESC", "i", [$user["id"]]);
    }

    // Search returns public listing fields only, with no address, phone or private user record.
    public function search($role, $query, $area, $category)
    {
        $sql = "SELECT d.id, d.version, d.title, d.category, d.quantity, d.area, d.deadline, d.notes
                FROM donations d JOIN users u ON d.donor_id=u.id
                LEFT JOIN users r ON d.receiver_id=r.id
                WHERE u.status='approved' AND d.deadline>NOW()
                AND (LOCATE(?,d.title)>0 OR LOCATE(?,d.notes)>0)
                AND (?='' OR d.area=?) AND (?='' OR d.category=?)";
        if ($role === "receiver") {
            $sql .= " AND d.status='available'";
        } elseif ($role === "volunteer") {
            $sql .= " AND d.status='approved' AND d.method='delivery' AND r.status='approved'";
        } else {
            return [];
        }
        return $this->rows($sql . " ORDER BY d.deadline, d.id", "ssssss",
            [$query, $query, $area, $area, $category, $category]);
    }
}
