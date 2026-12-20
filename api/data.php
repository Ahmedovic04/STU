<?php
require_once '../includes/config.php';
autoResetCalls();
startSecureSession();

$action = $_GET['action'] ?? '';
$db = getDB();
$today = date('Y-m-d');

/* ================= HELPERS ================= */
function generateBarcodeFromNumber($num) {
    // Generate a fixed 16-char hex string based on the student number
    return substr(md5("STU_SECURE_SALT_" . $num), 0, 16);
}

function generateRandomStudentNumber($db) {
    do {
        $num = rand(10000000, 99999999);
        $stmt = $db->prepare("SELECT id FROM students WHERE student_number = ?");
        $stmt->execute([$num]);
    } while ($stmt->fetch());
    return (string)$num;
}

/* ================= PUBLIC ================= */

if ($action === 'get_classes') {
    $stmt = $db->query("
        SELECT c.*, 
               (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id) as student_count 
        FROM classes c 
        ORDER BY c.grade, c.name
    ");
    jsonResponse(true, '', $stmt->fetchAll());
}

if ($action === 'get_students') {
    $classId = intval($_GET['class_id'] ?? 0);

    $stmt = $db->prepare("
        SELECT s.id, s.full_name, s.student_number, s.rfid_uid,
               dc.call_time, dc.id as call_id,
               u.full_name as called_by_name
        FROM students s
        LEFT JOIN dismissal_calls dc 
            ON dc.student_id = s.id AND dc.call_date = ?
        LEFT JOIN users u 
            ON u.id = dc.called_by
        WHERE s.class_id = ?
        ORDER BY s.full_name
    ");

    $stmt->execute([$today, $classId]);
    jsonResponse(true, '', $stmt->fetchAll());
}

/* ================= TODAY ALL CALLS (PUBLIC) ================= */

if ($action === 'get_today_all_calls') {
    $stmt = $db->prepare("
        SELECT dc.id as call_id, dc.call_time,
               s.id as student_id, s.full_name as student_name,
               c.name as class_name, c.grade,
               u.full_name as called_by_name
        FROM dismissal_calls dc
        JOIN students s ON s.id = dc.student_id
        JOIN classes c ON c.id = s.class_id
        JOIN users u ON u.id = dc.called_by
        WHERE dc.call_date = ?
        ORDER BY dc.call_time DESC
    ");
    $stmt->execute([$today]);
    jsonResponse(true, '', $stmt->fetchAll());
}

/* ================= ADMIN CHECK ================= */

if (in_array($action, [
    'add_class','delete_class','rename_class',
    'add_student','delete_student','update_student',
    'assign_rfid','get_all_students','add_user','edit_user','delete_user',
    'get_users','bulk_import_students'
])) {
    requireAdmin();
}

/* ================= ADMIN ACTIONS ================= */

if ($action === 'get_all_students') {
    $classId = intval($_GET['class_id'] ?? 0);

    if ($classId) {
        $stmt = $db->prepare("
            SELECT s.*, c.name as class_name 
            FROM students s 
            JOIN classes c ON c.id = s.class_id 
            WHERE s.class_id = ? 
            ORDER BY s.full_name
        ");
        $stmt->execute([$classId]);
    } else {
        $stmt = $db->query("
            SELECT s.*, c.name as class_name 
            FROM students s 
            JOIN classes c ON c.id = s.class_id 
            ORDER BY c.name, s.full_name
        ");
    }

    jsonResponse(true, '', $stmt->fetchAll());
}

if ($action === 'add_class') {
    $name  = trim($_POST['name'] ?? '');
    $grade = trim($_POST['grade'] ?? '');

    if (empty($name)) jsonResponse(false, 'اسم الصف مطلوب');

    $stmt = $db->prepare("INSERT INTO classes (name, grade) VALUES (?,?)");
    $stmt->execute([$name, $grade]);

    jsonResponse(true, 'تم إضافة الصف بنجاح');
}

if ($action === 'delete_class') {
    $id = intval($_POST['id'] ?? 0);

    $stmt = $db->prepare("DELETE FROM classes WHERE id = ?");
    $stmt->execute([$id]);

    jsonResponse(true, 'تم حذف الصف وجميع طلابه');
}

if ($action === 'bulk_delete_classes') {
    requireAdmin();
    $ids = $_POST['ids'] ?? [];
    if (empty($ids)) jsonResponse(false, 'لم يتم تحديد صفوف');
    
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $db->prepare("DELETE FROM classes WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    jsonResponse(true, 'تم حذف الصفوف المحددة');
}

if ($action === 'bulk_delete_students') {
    requireAdmin();
    $ids = $_POST['ids'] ?? [];
    if (empty($ids)) jsonResponse(false, 'لم يتم تحديد طلاب');
    
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $db->prepare("DELETE FROM students WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    jsonResponse(true, 'تم حذف الطلاب المحددين');
}

if ($action === 'add_student') {
    $name    = trim($_POST['full_name'] ?? '');
    $classId = intval($_POST['class_id'] ?? 0);
    $number  = trim($_POST['student_number'] ?? '');
    $rfidUid = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', trim($_POST['rfid_uid'] ?? '')));

    if (empty($name) || !$classId)
        jsonResponse(false, 'الاسم والصف مطلوبان');

    // Check if student number already exists
    if (!empty($number)) {
        $checkNum = $db->prepare("SELECT id FROM students WHERE student_number = ?");
        $checkNum->execute([$number]);
        if ($checkNum->fetch()) {
            jsonResponse(false, 'هذا الطالب موجود بالفعل (رقم الطالب مسجل مسبقاً)');
        }
    }

    // Check if RFID UID already exists
    if (!empty($rfidUid)) {
        $checkRfid = $db->prepare("SELECT id, full_name FROM students WHERE UPPER(REPLACE(REPLACE(REPLACE(rfid_uid, ':', ''), ' ', ''), '-', '')) = ?");
        $checkRfid->execute([$rfidUid]);
        $existing = $checkRfid->fetch();
        if ($existing) {
            jsonResponse(false, 'رقم بطاقة RFID مسجل مسبقاً للطالب: ' . $existing['full_name']);
        }
    } else {
        $rfidUid = null;
    }

    // If student number is empty, generate a random one
    if (empty($number)) {
        $number = generateRandomStudentNumber($db);
    }

    // Generate persistent barcode based on student number
    $barcode = generateBarcodeFromNumber($number);

    $stmt = $db->prepare("
        INSERT INTO students (full_name, class_id, student_number, barcode, rfid_uid)
        VALUES (?,?,?,?,?)
    ");

    $stmt->execute([$name, $classId, $number, $barcode, $rfidUid]);

    jsonResponse(true, 'تم إضافة الطالب بنجاح ورقم الطالب هو: ' . $number);
}

if ($action === 'delete_student') {
    $id = intval($_POST['id'] ?? 0);

    $stmt = $db->prepare("DELETE FROM students WHERE id = ?");
    $stmt->execute([$id]);

    jsonResponse(true, 'تم حذف الطالب');
}

if ($action === 'update_student') {
    $id      = intval($_POST['id'] ?? 0);
    $name    = trim($_POST['full_name'] ?? '');
    $classId = intval($_POST['class_id'] ?? 0);
    $number  = trim($_POST['student_number'] ?? '');
    $rfidUid = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', trim($_POST['rfid_uid'] ?? '')));

    if (!$id || empty($name) || !$classId)
        jsonResponse(false, 'بيانات ناقصة');

    // Check if RFID UID already exists for another student
    if (!empty($rfidUid)) {
        $checkRfid = $db->prepare("SELECT id, full_name FROM students WHERE UPPER(REPLACE(REPLACE(REPLACE(rfid_uid, ':', ''), ' ', ''), '-', '')) = ? AND id != ?");
        $checkRfid->execute([$rfidUid, $id]);
        $existing = $checkRfid->fetch();
        if ($existing) {
            jsonResponse(false, 'رقم بطاقة RFID مسجل مسبقاً للطالب: ' . $existing['full_name']);
        }
    } else {
        $rfidUid = null;
    }

    // If number is empty, generate one
    if (empty($number)) {
        $number = generateRandomStudentNumber($db);
    }

    // Regenerate barcode based on number
    $barcode = generateBarcodeFromNumber($number);

    $stmt = $db->prepare("
        UPDATE students 
        SET full_name=?, class_id=?, student_number=?, barcode=?, rfid_uid=? 
        WHERE id=?
    ");

    $stmt->execute([$name, $classId, $number, $barcode, $rfidUid, $id]);

    jsonResponse(true, 'تم تعديل بيانات الطالب بنجاح');
}

if ($action === 'assign_rfid') {
    $id      = intval($_POST['id'] ?? 0);
    $rfidUid = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', trim($_POST['rfid_uid'] ?? '')));

    if (!$id) jsonResponse(false, 'معرف الطالب مطلوب');

    if (!empty($rfidUid)) {
        $checkRfid = $db->prepare("SELECT id, full_name FROM students WHERE UPPER(REPLACE(REPLACE(REPLACE(rfid_uid, ':', ''), ' ', ''), '-', '')) = ? AND id != ?");
        $checkRfid->execute([$rfidUid, $id]);
        $existing = $checkRfid->fetch();
        if ($existing) {
            jsonResponse(false, 'هذه البطاقة مسجلة مسبقاً للطالب: ' . $existing['full_name']);
        }
    } else {
        $rfidUid = null;
    }

    $stmt = $db->prepare("UPDATE students SET rfid_uid = ? WHERE id = ?");
    $stmt->execute([$rfidUid, $id]);

    jsonResponse(true, empty($rfidUid) ? 'تم إلغاء ربط بطاقة RFID بنجاح' : 'تم ربط بطاقة RFID بنجاح');
}

/* ================= MANAGEMENT ================= */

if ($action === 'call_student') {
    if (!requireLogin('management')) {
        jsonResponse(false, 'غير مسجل دخول');
    }

    $studentId = intval($_POST['student_id'] ?? 0);
    $user = currentUser();

    $check = $db->prepare("
        SELECT id FROM dismissal_calls 
        WHERE student_id=? AND call_date=?
    ");
    $check->execute([$studentId, $today]);

    if ($check->fetch()) {
        $del = $db->prepare("
            DELETE FROM dismissal_calls 
            WHERE student_id=? AND call_date=?
        ");
        $del->execute([$studentId, $today]);

        jsonResponse(true, 'تم إلغاء الاستدعاء', ['status' => 'cancelled']);
    }

    $stmt = $db->prepare("
        INSERT INTO dismissal_calls (student_id, called_by, call_date, call_time)
        VALUES (?,?,?,?)
    ");

    $stmt->execute([
        $studentId,
        $user['id'],
        $today,
        date('H:i:s')
    ]);

    jsonResponse(true, 'تم استدعاء الطالب', [
        'status'    => 'called',
        'call_time' => date('H:i'),
        'called_by' => $user['full_name']
    ]);
}

/* ================= USERS ================= */

if ($action === 'get_users') {
    $stmt = $db->query("
        SELECT id, username, full_name, role, created_at 
        FROM users 
        ORDER BY role, full_name
    ");

    jsonResponse(true, '', $stmt->fetchAll());
}

if ($action === 'add_user') {
    $username = trim($_POST['username'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? 'management';

    if (empty($username) || empty($fullName) || empty($password))
        jsonResponse(false, 'جميع الحقول مطلوبة');

    if (!in_array($role, ['admin','management']))
        jsonResponse(false, 'دور غير صالح');

    $hashed = password_hash($password, PASSWORD_DEFAULT);

    try {
        $stmt = $db->prepare("
            INSERT INTO users (username, password, full_name, role)
            VALUES (?,?,?,?)
        ");
        $stmt->execute([$username, $hashed, $fullName, $role]);

        jsonResponse(true, 'تم إضافة المستخدم');
    } catch (PDOException $e) {
        jsonResponse(false, 'اسم المستخدم موجود مسبقاً');
    }
}


if ($action === 'edit_user') {
    $id       = intval($_POST['id'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $fullName = trim($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? 'management';
    $current  = currentUser();

    if (!$id || empty($username) || empty($fullName))
        jsonResponse(false, 'الاسم واسم المستخدم مطلوبان');

    if (!in_array($role, ['admin','management']))
        jsonResponse(false, 'دور غير صالح');

    if ($id == $current['id'] && $role !== 'admin')
        jsonResponse(false, 'لا يمكنك تغيير دور حسابك الحالي');

    if ($password !== '' && strlen($password) < 8)
        jsonResponse(false, 'كلمة المرور الجديدة يجب أن تكون 8 أحرف على الأقل');

    $stmt = $db->prepare("SELECT id FROM users WHERE id = ?");
    $stmt->execute([$id]);
    if (!$stmt->fetch())
        jsonResponse(false, 'المستخدم غير موجود');

    try {
        if ($password !== '') {
            $stmt = $db->prepare("
                UPDATE users SET username = ?, full_name = ?, role = ?, password = ?
                WHERE id = ?
            ");
            $stmt->execute([$username, $fullName, $role,
                            password_hash($password, PASSWORD_DEFAULT), $id]);
        } else {
            $stmt = $db->prepare("
                UPDATE users SET username = ?, full_name = ?, role = ?
                WHERE id = ?
            ");
            $stmt->execute([$username, $fullName, $role, $id]);
        }
    } catch (PDOException $e) {
        jsonResponse(false, 'اسم المستخدم موجود مسبقاً');
    }

    if ($id == $current['id']) {
        $_SESSION['username']  = $username;
        $_SESSION['full_name'] = $fullName;
    }

    jsonResponse(true, 'تم تعديل المستخدم');
}

if ($action === 'change_password') {
    if (!requireLogin() || empty($_SESSION['user_id']))
        jsonResponse(false, 'يرجى تسجيل الدخول أولاً');

    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword     = $_POST['new_password'] ?? '';

    if (strlen($newPassword) < 8)
        jsonResponse(false, 'كلمة المرور الجديدة يجب أن تكون 8 أحرف على الأقل');
    if ($newPassword === $currentPassword)
        jsonResponse(false, 'كلمة المرور الجديدة مطابقة للحالية');

    $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([intval($_SESSION['user_id'])]);
    $row = $stmt->fetch();
    if (!$row)
        jsonResponse(false, 'المستخدم غير موجود');

    $isValid = str_starts_with($row['password'], 'PLAIN:')
        ? hash_equals(substr($row['password'], 6), $currentPassword)
        : password_verify($currentPassword, $row['password']);
    if (!$isValid)
        jsonResponse(false, 'كلمة المرور الحالية غير صحيحة');

    $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), intval($_SESSION['user_id'])]);
    jsonResponse(true, 'تم تغيير كلمة المرور بنجاح');
}

if ($action === 'delete_user') {
    $id = intval($_POST['id'] ?? 0);
    $current = currentUser();

    if ($id == $current['id'])
        jsonResponse(false, 'لا يمكنك حذف حسابك الحالي');

    $stmt = $db->prepare("DELETE FROM users WHERE id=?");
    $stmt->execute([$id]);

    jsonResponse(true, 'تم حذف المستخدم');
}

/* ================= LOG ================= */

if ($action === 'get_today_log') {
    requireLogin();

    $stmt = $db->prepare("
        SELECT dc.*, s.full_name as student_name,
               c.name as class_name,
               u.full_name as called_by_name
        FROM dismissal_calls dc
        JOIN students s ON s.id = dc.student_id
        JOIN classes c ON c.id = s.class_id
        JOIN users u ON u.id = dc.called_by
        WHERE dc.call_date = ?
        ORDER BY dc.call_time DESC
    ");

    $stmt->execute([$today]);

    jsonResponse(true, '', $stmt->fetchAll());
}

/* ================= RENAME CLASS ================= */

if ($action === 'rename_class') {
    requireAdmin();

    $id    = intval($_POST['id'] ?? 0);
    $name  = trim($_POST['name'] ?? '');
    $grade = trim($_POST['grade'] ?? '');

    if (!$id || empty($name))
        jsonResponse(false, 'البيانات ناقصة');

    $stmt = $db->prepare("
        UPDATE classes SET name=?, grade=? WHERE id=?
    ");

    $stmt->execute([$name, $grade, $id]);

    jsonResponse(true, 'تم تعديل اسم الصف');
}

/* ================= BULK IMPORT ================= */

if ($action === 'bulk_import_students') {
    requireAdmin();

    $classId = intval($_POST['class_id'] ?? 0);
    $names   = trim($_POST['names'] ?? '');

    if (!$classId || empty($names))
        jsonResponse(false, 'الصف والأسماء مطلوبة');

    $lines = preg_split('/[\r\n،,]+/u', $names);

    $inserted = 0;
    $skipped = 0;

    foreach ($lines as $line) {
        $name = preg_replace('/^[\d٠-٩]+[\.\-\)\s]+/u', '', trim($line));
        $name = trim($name);

        if (empty($name) || mb_strlen($name) < 2) {
            $skipped++;
            continue;
        }

        try {
            $number = generateRandomStudentNumber($db);
            $barcode = generateBarcodeFromNumber($number);
            $stmt = $db->prepare("
                INSERT INTO students (full_name, class_id, student_number, barcode)
                VALUES (?,?,?,?)
            ");
            $stmt->execute([$name, $classId, $number, $barcode]);
            $inserted++;
        } catch (Exception $e) {
            $skipped++;
        }
    }

    jsonResponse(true, "تم إضافة {$inserted} طالب", [
        'inserted' => $inserted,
        'skipped'  => $skipped
    ]);
}
/* ================= BARCODE PUBLIC CALL ================= */

if ($action === 'call_by_barcode') {
    if (!isLoggedIn()) {
        jsonResponse(false, 'يرجى تسجيل الدخول أولاً');
    }

    $code = trim($_GET['code'] ?? $_POST['code'] ?? '');
    if (empty($code)) jsonResponse(false, 'رمز غير صالح');

    // Find student by barcode
    $stmt = $db->prepare("
        SELECT s.id, s.full_name, c.name as class_name
        FROM students s
        JOIN classes c ON c.id = s.class_id
        WHERE s.barcode = ?
    ");
    $stmt->execute([$code]);
    $student = $stmt->fetch();

    if (!$student) jsonResponse(false, 'الطالب غير موجود');

    // Use current logged-in user
    $user = currentUser();
    $callerId = $user['id'];

    // Check if already called today
    $check = $db->prepare("SELECT id FROM dismissal_calls WHERE student_id=? AND call_date=?");
    $check->execute([$student['id'], $today]);

    if ($check->fetch()) {
        jsonResponse(false, 'الطالب مستدعى مسبقاً اليوم', [
            'status'     => 'already_called',
            'student'    => $student['full_name'],
            'class_name' => $student['class_name']
        ]);
    }

    $ins = $db->prepare("
        INSERT INTO dismissal_calls (student_id, called_by, call_date, call_time)
        VALUES (?,?,?,?)
    ");
    $ins->execute([$student['id'], $callerId, $today, date('H:i:s')]);

    jsonResponse(true, 'تم استدعاء الطالب بنجاح', [
        'status'     => 'called',
        'student'    => $student['full_name'],
        'class_name' => $student['class_name'],
        'call_time'  => date('H:i')
    ]);
}

/* ================= EXTRA FEATURES ================= */

// ===== LOGOUT =====
if ($action === 'logout') {
    logout();
}

// ===== RESET CALLS =====
if ($action === 'reset_calls') {
    requireAdmin();

    $stmt = $db->prepare("DELETE FROM dismissal_calls");
    $stmt->execute();

    jsonResponse(true, 'تم تصفير جميع الاستدعاءات');
}

// ===== REPORT =====
if ($action === 'report') {
    requireAdmin();

    $from = $_GET['from'] ?? '';
    $to   = $_GET['to'] ?? '';

    if (!$from || !$to) {
        jsonResponse(false, 'حدد التاريخ');
    }

    $stmt = $db->prepare("
        SELECT dc.call_date, dc.call_time,
               s.full_name AS student_name,
               c.name AS class_name,
               u.full_name AS called_by
        FROM dismissal_calls dc
        JOIN students s ON s.id = dc.student_id
        JOIN classes c ON c.id = s.class_id
        JOIN users u ON u.id = dc.called_by
        WHERE dc.call_date BETWEEN ? AND ?
        ORDER BY dc.call_date DESC, dc.call_time DESC
    ");

    $stmt->execute([$from, $to]);

    jsonResponse(true, '', $stmt->fetchAll());
}
if ($action === 'reset_calls') {
    requireAdmin();
    $db->exec("DELETE FROM dismissal_calls");
    jsonResponse(true, 'تم التصفير');
}
/* ================= CARD SETTINGS ================= */

if ($action === 'get_card_settings') {
    try {
        // Add new columns if they don't exist (safe migration)
        $db->exec("
            CREATE TABLE IF NOT EXISTS card_settings (
                id INT PRIMARY KEY DEFAULT 1,
                font_size INT DEFAULT 11,
                card_width FLOAT DEFAULT 3.37,
                card_height FLOAT DEFAULT 2.125,
                barcode_size INT DEFAULT 80,
                header_color VARCHAR(20) DEFAULT '#4f46e5',
                text_color VARCHAR(20) DEFAULT '#1e293b',
                show_rfid TINYINT(1) DEFAULT 1,
                show_student_number TINYINT(1) DEFAULT 1,
                show_qr TINYINT(1) DEFAULT 1,
                school_name VARCHAR(200) DEFAULT '',
                school_subtitle VARCHAR(200) DEFAULT ''
            ) ENGINE=InnoDB
        ");
        // Safe: add columns if missing
        $cols = ['header_color VARCHAR(20) DEFAULT \'#4f46e5\'', 'text_color VARCHAR(20) DEFAULT \'#1e293b\'',
                 'show_rfid TINYINT(1) DEFAULT 1', 'show_student_number TINYINT(1) DEFAULT 1',
                 'show_qr TINYINT(1) DEFAULT 1', 'school_name VARCHAR(200) DEFAULT \'\'',
                 'school_subtitle VARCHAR(200) DEFAULT \'\'', 'print_mode VARCHAR(20) DEFAULT \'card\''];
        foreach ($cols as $col) {
            $colName = explode(' ', $col)[0];
            try { $db->exec("ALTER TABLE card_settings ADD COLUMN $col"); } catch (PDOException $e) { /* already exists */ }
        }
        $db->exec("INSERT IGNORE INTO card_settings (id, font_size, card_width, card_height, barcode_size) VALUES (1, 11, 3.37, 2.125, 80)");
        $stmt = $db->query("SELECT * FROM card_settings WHERE id = 1");
        $settings = $stmt->fetch();
    } catch (PDOException $e) {
        $settings = false;
    }
    
    if (!$settings) {
        $settings = ['font_size'=>11,'card_width'=>3.37,'card_height'=>2.125,'barcode_size'=>80,
                     'header_color'=>'#4f46e5','text_color'=>'#1e293b',
                     'show_rfid'=>1,'show_student_number'=>1,'show_qr'=>1,
                     'school_name'=>'','school_subtitle'=>'','print_mode'=>'card'];
    }
    // Fill defaults for missing keys
    $settings['header_color'] = $settings['header_color'] ?? '#4f46e5';
    $settings['text_color']   = $settings['text_color']   ?? '#1e293b';
    $settings['show_rfid']    = isset($settings['show_rfid'])    ? (int)$settings['show_rfid']    : 1;
    $settings['show_student_number'] = isset($settings['show_student_number']) ? (int)$settings['show_student_number'] : 1;
    $settings['show_qr']      = isset($settings['show_qr'])      ? (int)$settings['show_qr']      : 1;
    $settings['school_name']  = $settings['school_name']  ?? '';
    $settings['school_subtitle'] = $settings['school_subtitle'] ?? '';
    $settings['print_mode']   = $settings['print_mode']   ?? 'card';
    
    jsonResponse(true, '', $settings);
}

if ($action === 'update_card_settings') {
    requireAdmin();
    
    $fontSize       = intval($_POST['font_size'] ?? 11);
    $cardWidth      = floatval($_POST['card_width'] ?? 3.37);
    $cardHeight     = floatval($_POST['card_height'] ?? 2.125);
    $barcodeSize    = intval($_POST['barcode_size'] ?? 80);
    $headerColor    = preg_replace('/[^#a-fA-F0-9]/', '', $_POST['header_color'] ?? '#4f46e5');
    $textColor      = preg_replace('/[^#a-fA-F0-9]/', '', $_POST['text_color'] ?? '#1e293b');
    $showRfid       = isset($_POST['show_rfid']) ? 1 : 0;
    $showStudentNum = isset($_POST['show_student_number']) ? 1 : 0;
    $showQr         = isset($_POST['show_qr']) ? 1 : 0;
    $schoolName     = trim($_POST['school_name'] ?? '');
    $schoolSubtitle = trim($_POST['school_subtitle'] ?? '');
    $printMode      = in_array($_POST['print_mode'] ?? 'card', ['card', 'sheet']) ? $_POST['print_mode'] : 'card';
    
    $stmt = $db->prepare("
        UPDATE card_settings 
        SET font_size=?, card_width=?, card_height=?, barcode_size=?,
            header_color=?, text_color=?,
            show_rfid=?, show_student_number=?, show_qr=?,
            school_name=?, school_subtitle=?, print_mode=?
        WHERE id = 1
    ");
    $stmt->execute([$fontSize, $cardWidth, $cardHeight, $barcodeSize,
                    $headerColor, $textColor,
                    $showRfid, $showStudentNum, $showQr,
                    $schoolName, $schoolSubtitle, $printMode]);
    
    jsonResponse(true, 'تم حفظ إعدادات البطاقة بنجاح ✅');
}

/* ================= DEFAULT ================= */

jsonResponse(false, 'طلب غير معروف');
