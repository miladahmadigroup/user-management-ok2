<?php
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../core/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

spl_autoload_register(function ($className) {
    $file = __DIR__ . '/../../../core/' . $className . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

try {
    $db = Database::getInstance()->getConnection();
} catch (Exception $e) {
    die('خطا در اتصال به دیتابیس: ' . $e->getMessage());
}

$auth = new Auth();
$auth->requireAdminLogin();

$pageTitle = 'مدیریت کاربران';

// پردازش عملیات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'delete') {
        $userId = (int)($_POST['user_id'] ?? 0);
        try {
            $stmt = $db->prepare("DELETE FROM um_users WHERE id = ?");
            $stmt->execute([$userId]);
            setFlashMessage('success', 'کاربر حذف شد');
        } catch (Exception $e) {
            setFlashMessage('error', 'خطا در حذف کاربر');
        }
        redirect($_SERVER['REQUEST_URI']);
    }
}

// دریافت کاربران
try {
    $search = $_GET['search'] ?? '';
    $page = (int)($_GET['page'] ?? 1);
    $limit = 10;
    $offset = ($page - 1) * $limit;
    
    $where = '';
    $params = [];
    
    if ($search) {
        $where = "WHERE name LIKE ? OR email LIKE ? OR mobile LIKE ?";
        $params = ["%{$search}%", "%{$search}%", "%{$search}%"];
    }
    
    $stmt = $db->prepare("
        SELECT u.*, ca.name as client_app_name 
        FROM um_users u 
        LEFT JOIN client_apps ca ON u.client_app_id = ca.id 
        {$where} 
        ORDER BY u.created_at DESC 
        LIMIT {$limit} OFFSET {$offset}
    ");
    $stmt->execute($params);
    $users = $stmt->fetchAll();
    
    // تعداد کل
    $stmt = $db->prepare("SELECT COUNT(*) FROM um_users {$where}");
    $stmt->execute($params);
    $totalUsers = $stmt->fetchColumn();
    $totalPages = ceil($totalUsers / $limit);
    
} catch (Exception $e) {
    $users = [];
    $totalUsers = 0;
    $totalPages = 0;
}

ob_start();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1>مدیریت کاربران</h1>
    <a href="add-user.php" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>افزودن کاربر
    </a>
</div>

<!-- جستجو -->
<div class="row mb-3">
    <div class="col-md-6">
        <form method="get" class="d-flex">
            <input type="text" name="search" class="form-control me-2" 
                   placeholder="جستجو در نام، ایمیل یا موبایل..." 
                   value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
            <button type="submit" class="btn btn-outline-secondary">جستجو</button>
        </form>
    </div>
    <div class="col-md-6 text-end">
        <span class="text-muted">تعداد کل: <?php echo $totalUsers; ?> کاربر</span>
    </div>
</div>

<?php if (empty($users)): ?>
    <div class="text-center py-5">
        <i class="fas fa-users fa-3x text-muted mb-3"></i>
        <h5 class="text-muted">هیچ کاربری یافت نشد</h5>
        <?php if (empty($_GET['search'])): ?>
            <a href="add-user.php" class="btn btn-primary">ایجاد اولین کاربر</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>نام</th>
                            <th>ایمیل</th>
                            <th>موبایل</th>
                            <th>نقش</th>
                            <th>وضعیت</th>
                            <th>منبع</th>
                            <th>تاریخ عضویت</th>
                            <th width="120">عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($user['name']); ?></strong>
                            </td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo $user['mobile'] ? htmlspecialchars($user['mobile']) : '-'; ?></td>
                            <td>
                                <span class="badge bg-info"><?php echo htmlspecialchars($user['role']); ?></span>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $user['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                    <?php echo $user['status'] === 'active' ? 'فعال' : 'غیرفعال'; ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($user['source'] === 'admin'): ?>
                                    <span class="badge bg-primary">داشبورد</span>
                                <?php else: ?>
                                    <span class="badge bg-warning">اپ کلاینت</span>
                                    <?php if ($user['client_app_name']): ?>
                                        <br><small><?php echo htmlspecialchars($user['client_app_name']); ?></small>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('Y/m/d', strtotime($user['created_at'])); ?></td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="edit-user.php?id=<?php echo $user['id']; ?>" 
                                       class="btn btn-outline-primary" title="ویرایش">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button onclick="deleteUser(<?php echo $user['id']; ?>)" 
                                            class="btn btn-outline-danger" title="حذف">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- صفحه‌بندی -->
    <?php if ($totalPages > 1): ?>
    <nav class="mt-4">
        <ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                <a class="page-link" href="?page=<?php echo $i; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">
                    <?php echo $i; ?>
                </a>
            </li>
            <?php endfor; ?>
        </ul>
    </nav>
    <?php endif; ?>
<?php endif; ?>

<!-- فرم حذف -->
<form id="deleteForm" method="post" style="display:none;">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="user_id" id="deleteUserId">
</form>

<script>
function deleteUser(userId) {
    if (confirm('آیا مطمئن هستید که می‌خواهید این کاربر را حذف کنید؟')) {
        document.getElementById('deleteUserId').value = userId;
        document.getElementById('deleteForm').submit();
    }
}
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../../../admin/layout.php';
?>