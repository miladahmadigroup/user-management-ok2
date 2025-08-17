<?php
/**
 * API افزونه user-management
 */

$action = $GLOBALS['plugin_action'] ?? '';
$data = $GLOBALS['plugin_data'] ?? [];

switch ($action) {
    case 'register':
        handleRegister($data);
        break;
        
    case 'login':
        handleLogin($data);
        break;
        
    case 'profile':
        handleProfile($data);
        break;
        
    case 'test':
        handleTest($data);
        break;
        
    default:
        jsonResponse([
            'success' => false,
            'message' => 'عملیات نامعتبر: ' . $action
        ], 400);
}

function handleTest($data) {
    jsonResponse([
        'success' => true,
        'message' => 'افزونه user-management فعال است',
        'timestamp' => time()
    ]);
}

function handleRegister($data) {
    global $db;
    
    // اعتبارسنجی
    if (empty($data['email']) || empty($data['password']) || empty($data['name'])) {
        jsonResponse([
            'success' => false,
            'message' => 'نام، ایمیل و رمز عبور الزامی است'
        ], 400);
    }
    
    // اعتبارسنجی ایمیل
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        jsonResponse([
            'success' => false,
            'message' => 'ایمیل معتبر نیست'
        ], 400);
    }
    
    // اعتبارسنجی موبایل
    if (!empty($data['mobile']) && !preg_match('/^09\d{9}$/', $data['mobile'])) {
        jsonResponse([
            'success' => false,
            'message' => 'شماره موبایل باید 11 رقم و با 09 شروع شود'
        ], 400);
    }
    
    // اعتبارسنجی رمز عبور
    if (strlen($data['password']) < 6) {
        jsonResponse([
            'success' => false,
            'message' => 'رمز عبور باید حداقل 6 کاراکتر باشد'
        ], 400);
    }
    
    try {
        // بررسی تکراری بودن ایمیل
        $stmt = $db->prepare("SELECT id FROM um_users WHERE email = ?");
        $stmt->execute([$data['email']]);
        if ($stmt->fetch()) {
            jsonResponse([
                'success' => false,
                'message' => 'این ایمیل قبلاً ثبت شده است'
            ], 400);
        }
        
        // بررسی تکراری بودن موبایل
        if (!empty($data['mobile'])) {
            $stmt = $db->prepare("SELECT id FROM um_users WHERE mobile = ?");
            $stmt->execute([$data['mobile']]);
            if ($stmt->fetch()) {
                jsonResponse([
                    'success' => false,
                    'message' => 'این شماره موبایل قبلاً ثبت شده است'
                ], 400);
            }
        }
        
        // تشخیص client app id (اختیاری)
        $clientAppId = null;
        if (!empty($data['client_app_id'])) {
            $stmt = $db->prepare("SELECT id FROM client_apps WHERE id = ? AND status = 'active'");
            $stmt->execute([$data['client_app_id']]);
            if ($stmt->fetch()) {
                $clientAppId = $data['client_app_id'];
            }
        }
        
        // ایجاد کاربر
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        $stmt = $db->prepare("
            INSERT INTO um_users (name, email, mobile, password, source, client_app_id) 
            VALUES (?, ?, ?, ?, 'client_app', ?)
        ");
        
        $result = $stmt->execute([
            $data['name'],
            $data['email'],
            !empty($data['mobile']) ? $data['mobile'] : null,
            $hashedPassword,
            $clientAppId
        ]);
        
        if ($result) {
            $userId = $db->lastInsertId();
            
            // اجرای hook برای اطلاع سایر افزونه‌ها
            if (function_exists('do_action')) {
                do_action('user_registered', [
                    'user_id' => $userId,
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'mobile' => $data['mobile'] ?? null,
                    'source' => 'client_app',
                    'client_app_id' => $clientAppId
                ]);
            }
            
            jsonResponse([
                'success' => true,
                'message' => 'ثبت‌نام با موفقیت انجام شد',
                'data' => [
                    'user_id' => $userId,
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'mobile' => $data['mobile'] ?? null
                ]
            ]);
        } else {
            throw new Exception('خطا در ذخیره کاربر');
        }
        
    } catch (Exception $e) {
        logError('Register error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطا در ثبت‌نام: ' . $e->getMessage()
        ], 500);
    }
}

function handleLogin($data) {
    global $db;
    
    // اعتبارسنجی
    if (empty($data['email']) || empty($data['password'])) {
        jsonResponse([
            'success' => false,
            'message' => 'ایمیل و رمز عبور الزامی است'
        ], 400);
    }
    
    try {
        // جستجو با ایمیل یا موبایل
        $stmt = $db->prepare("SELECT * FROM um_users WHERE (email = ? OR mobile = ?) AND status = 'active'");
        $stmt->execute([$data['email'], $data['email']]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($data['password'], $user['password'])) {
            // تولید JWT token
            $auth = new Auth();
            $token = $auth->generateJWT([
                'user_id' => $user['id'],
                'email' => $user['email'],
                'role' => $user['role']
            ]);
            
            // اجرای hook
            if (function_exists('do_action')) {
                do_action('user_login', [
                    'user_id' => $user['id'],
                    'email' => $user['email'],
                    'login_method' => 'api'
                ]);
            }
            
            jsonResponse([
                'success' => true,
                'message' => 'ورود موفق',
                'data' => [
                    'user' => [
                        'id' => $user['id'],
                        'name' => $user['name'],
                        'email' => $user['email'],
                        'mobile' => $user['mobile'],
                        'role' => $user['role']
                    ],
                    'token' => $token
                ]
            ]);
        } else {
            jsonResponse([
                'success' => false,
                'message' => 'اطلاعات ورود اشتباه است'
            ], 401);
        }
        
    } catch (Exception $e) {
        logError('Login error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطا در ورود: ' . $e->getMessage()
        ], 500);
    }
}

function handleProfile($data) {
    global $db;
    
    // بررسی token
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (strpos($authHeader, 'Bearer ') !== 0) {
        jsonResponse([
            'success' => false,
            'message' => 'Token مورد نیاز است'
        ], 401);
    }
    
    $token = substr($authHeader, 7);
    $auth = new Auth();
    $payload = $auth->validateJWT($token);
    
    if (!$payload) {
        jsonResponse([
            'success' => false,
            'message' => 'Token نامعتبر است'
        ], 401);
    }
    
    try {
        $stmt = $db->prepare("SELECT id, name, email, mobile, role, created_at FROM um_users WHERE id = ? AND status = 'active'");
        $stmt->execute([$payload['user_id']]);
        $user = $stmt->fetch();
        
        if ($user) {
            jsonResponse([
                'success' => true,
                'data' => $user
            ]);
        } else {
            jsonResponse([
                'success' => false,
                'message' => 'کاربر یافت نشد'
            ], 404);
        }
        
    } catch (Exception $e) {
        logError('Profile error: ' . $e->getMessage());
        jsonResponse([
            'success' => false,
            'message' => 'خطا در دریافت پروفایل: ' . $e->getMessage()
        ], 500);
    }
}