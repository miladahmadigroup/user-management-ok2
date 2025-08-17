<?php
$redirect_url = $redirect_url ?? '/';
$show_mobile = $show_mobile ?? true;
$client_app_id = $client_app_id ?? null;
?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">ثبت‌نام</h5>
    </div>
    <div class="card-body">
        <form id="registerForm">
            <div class="mb-3">
                <label class="form-label">نام کامل</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label">ایمیل</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            
            <?php if ($show_mobile): ?>
            <div class="mb-3">
                <label class="form-label">شماره موبایل</label>
                <input type="text" name="mobile" class="form-control" placeholder="09123456789">
                <small class="text-muted">اختیاری</small>
            </div>
            <?php endif; ?>
            
            <div class="mb-3">
                <label class="form-label">رمز عبور</label>
                <input type="password" name="password" class="form-control" required>
                <small class="text-muted">حداقل 6 کاراکتر</small>
            </div>
            
            <div class="mb-3">
                <label class="form-label">تکرار رمز عبور</label>
                <input type="password" name="password_confirm" class="form-control" required>
            </div>
            
            <?php if ($client_app_id): ?>
            <input type="hidden" name="client_app_id" value="<?php echo htmlspecialchars($client_app_id); ?>">
            <?php endif; ?>
            
            <button type="submit" class="btn btn-primary w-100">ثبت‌نام</button>
        </form>
        
        <div id="registerResult" class="mt-3"></div>
    </div>
</div>

<script>
document.getElementById('registerForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    // استفاده از تابع مشترک
    if (window.handleCentralAuth) {
        window.handleCentralAuth('register', this);
    } else {
        // fallback در صورت عدم وجود تابع
        const formData = new FormData(this);
        const data = Object.fromEntries(formData);
        
        // بررسی تطابق رمز عبور
        if (data.password !== data.password_confirm) {
            showRegisterError('رمز عبور و تکرار آن باید یکسان باشند');
            return;
        }
        
        // حذف فیلد تکرار رمز
        delete data.password_confirm;
        
        if (window.callCentralAPI) {
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.textContent;
            submitBtn.textContent = 'در حال ثبت‌نام...';
            submitBtn.disabled = true;
            
            window.callCentralAPI('user-management', 'register', data)
                .then(response => {
                    if (response.success) {
                        if (window.showAlert) {
                            window.showAlert('success', response.message);
                        } else {
                            showRegisterSuccess(response.message);
                        }
                        this.reset();
                    } else {
                        if (window.showAlert) {
                            window.showAlert('error', response.message);
                        } else {
                            showRegisterError(response.message);
                        }
                    }
                })
                .catch(error => {
                    if (window.showAlert) {
                        window.showAlert('error', 'خطا در ثبت‌نام: ' + error.message);
                    } else {
                        showRegisterError('خطا در ارتباط با سرور: ' + error.message);
                    }
                })
                .finally(() => {
                    submitBtn.textContent = originalText;
                    submitBtn.disabled = false;
                });
        } else {
            alert('تابع callCentralAPI موجود نیست');
        }
    }
});

function showRegisterError(message) {
    const resultDiv = document.getElementById('registerResult');
    if (resultDiv) {
        resultDiv.innerHTML = '<div class="alert alert-danger">' + message + '</div>';
    }
}

function showRegisterSuccess(message) {
    const resultDiv = document.getElementById('registerResult');
    if (resultDiv) {
        resultDiv.innerHTML = '<div class="alert alert-success">' + message + '</div>';
    }
}
</script>