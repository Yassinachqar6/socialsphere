// ملف: /public/assets/js/settings.js
document.addEventListener('DOMContentLoaded', function() {
    const settingsManager = new SettingsManager();
    settingsManager.init();
});

class SettingsManager {
    constructor() {
        this.currentSettings = {};
    }

    async init() {
        await this.loadSettings();
        this.setupEventListeners();
        this.setupNavigation();
    }

    async loadSettings() {
        try {
            const response = await fetch('/api/settings', {
                headers: {
                    'Authorization': `Bearer ${localStorage.getItem('authToken')}`
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.currentSettings = data.settings;
                this.applySettingsToUI();
            }
        } catch (error) {
            console.error('Error loading settings:', error);
        }
    }

    applySettingsToUI() {
        // تطبيق إعدادات الخصوصية
        document.querySelector('[data-setting="privacy_profile"]').value = this.currentSettings.privacy_profile || 'public';
        document.querySelector('[data-setting="privacy_posts"]').value = this.currentSettings.privacy_posts || 'friends';
        
        // تطبيق إعدادات الإشعارات
        document.querySelector('[data-setting="notification_email"]').checked = this.currentSettings.notification_email !== false;
        document.querySelector('[data-setting="notification_push"]').checked = this.currentSettings.notification_push !== false;
        
        // تطبيق إعدادات المظهر
        document.querySelector('[data-setting="theme"]').checked = this.currentSettings.theme === 'dark';
        document.querySelector('[data-setting="language"]').value = this.currentSettings.language || 'ar';
        
        // تطبيق الوضع المظلم إذا كان مفعلاً
        if (this.currentSettings.theme === 'dark') {
            document.body.classList.add('dark-theme');
        }
    }

    setupEventListeners() {
        // حفظ الإعدادات
        document.querySelectorAll('.save-settings').forEach(button => {
            button.addEventListener('click', () => this.saveSettings(button.dataset.section));
        });
        
        // تغيير الوضع المظلم مباشرة
        document.querySelector('[data-setting="theme"]').addEventListener('change', (e) => {
            document.body.classList.toggle('dark-theme', e.target.checked);
        });
        
        // تغيير اللغة مباشرة
        document.querySelector('[data-setting="language"]').addEventListener('change', (e) => {
            this.changeLanguage(e.target.value);
        });
        
        // فتح نافذة تغيير كلمة المرور
        document.getElementById('change-password').addEventListener('click', () => {
            this.openPasswordModal();
        });
        
        // إدارة الجلسات
        document.getElementById('manage-sessions').addEventListener('click', () => {
            this.manageSessions();
        });
    }

    setupNavigation() {
        // التنقل بين أقسام الإعدادات
        document.querySelectorAll('.settings-nav a').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const target = link.getAttribute('href');
                
                // تحديث الروابط النشطة
                document.querySelectorAll('.settings-nav a').forEach(navLink => {
                    navLink.classList.remove('active');
                });
                link.classList.add('active');
                
                // إظهار القسم المحدد
                document.querySelectorAll('.settings-section').forEach(section => {
                    section.classList.remove('active');
                });
                document.querySelector(target).classList.add('active');
            });
        });
    }

    async saveSettings(section) {
        const settings = {};
        
        switch (section) {
            case 'privacy':
                settings.privacy_profile = document.querySelector('[data-setting="privacy_profile"]').value;
                settings.privacy_posts = document.querySelector('[data-setting="privacy_posts"]').value;
                break;
                
            case 'notifications':
                settings.notification_email = document.querySelector('[data-setting="notification_email"]').checked;
                settings.notification_push = document.querySelector('[data-setting="notification_push"]').checked;
                break;
                
            case 'appearance':
                settings.theme = document.querySelector('[data-setting="theme"]').checked ? 'dark' : 'light';
                settings.language = document.querySelector('[data-setting="language"]').value;
                break;
        }
        
        try {
            const response = await fetch('/api/settings', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${localStorage.getItem('authToken')}`
                },
                body: JSON.stringify(settings)
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert('تم حفظ الإعدادات بنجاح', 'success');
                this.currentSettings = {...this.currentSettings, ...settings};
                
                // إذا كانت إعدادات المظهر قد تغيرت، نقوم بتحديث الصفحة
                if (section === 'appearance' && (settings.theme || settings.language)) {
                    setTimeout(() => location.reload(), 1000);
                }
            } else {
                this.showAlert('فشل في حفظ الإعدادات', 'error');
            }
        } catch (error) {
            console.error('Error saving settings:', error);
            this.showAlert('حدث خطأ أثناء حفظ الإعدادات', 'error');
        }
    }

    changeLanguage(lang) {
        // يمكنك إما تغيير اللغة عبر AJAX أو إعادة تحميل الصفحة
        // هذا مثال باستخدام AJAX:
        fetch('/api/settings/language', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${localStorage.getItem('authToken')}`
            },
            body: JSON.stringify({ language: lang })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                setTimeout(() => location.reload(), 500);
            }
        });
    }

    openPasswordModal() {
        const modal = document.getElementById('password-modal');
        modal.style.display = 'block';
        
        // إغلاق النافذة عند النقر على ×
        modal.querySelector('.modal-close').addEventListener('click', () => {
            modal.style.display = 'none';
        });
        
        // إغلاق النافذة عند النقر خارجها
        window.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.style.display = 'none';
            }
        });
        
        // معالجة تغيير كلمة المرور
        document.getElementById('password-form').addEventListener('submit', (e) => {
            e.preventDefault();
            this.changePassword();
        });
        
        // متابعة قوة كلمة المرور
        document.getElementById('new-password').addEventListener('input', (e) => {
            this.checkPasswordStrength(e.target.value);
        });
    }

    async changePassword() {
        const currentPassword = document.getElementById('current-password').value;
        const newPassword = document.getElementById('new-password').value;
        const confirmPassword = document.getElementById('confirm-password').value;
        
        if (newPassword !== confirmPassword) {
            this.showAlert('كلمة المرور الجديدة غير متطابقة', 'error');
            return;
        }
        
        try {
            const response = await fetch('/api/settings/change-password', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${localStorage.getItem('authToken')}`
                },
                body: JSON.stringify({
                    current_password: currentPassword,
                    new_password: newPassword
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert('تم تغيير كلمة المرور بنجاح', 'success');
                document.getElementById('password-modal').style.display = 'none';
            } else {
                this.showAlert(data.message || 'فشل في تغيير كلمة المرور', 'error');
            }
        } catch (error) {
            console.error('Error changing password:', error);
            this.showAlert('حدث خطأ أثناء تغيير كلمة المرور', 'error');
        }
    }

    checkPasswordStrength(password) {
        const strengthBars = document.querySelectorAll('.strength-bar');
        const strengthText = document.querySelector('.strength-text');
        
        // إعادة تعليمات التقدم
        strengthBars.forEach(bar => bar.style.backgroundColor = '#ddd');
        strengthText.textContent = '';
        
        if (!password) return;
        
        // حساب قوة كلمة المرور
        let strength = 0;
        
        // طول كلمة المرور
        if (password.length > 8) strength += 1;
        if (password.length > 12) strength += 1;
        
        // تنوع الأحرف
        if (/[A-Z]/.test(password)) strength += 1;
        if (/[0-9]/.test(password)) strength += 1;
        if (/[^A-Za-z0-9]/.test(password)) strength += 1;
        
        // تحديث واجهة المستخدم
        const colors = ['#ff4d4d', '#ffa64d', '#66cc66', '#339933'];
        const texts = ['ضعيفة', 'متوسطة', 'قوية', 'قوية جداً'];
        
        for (let i = 0; i < strength && i < strengthBars.length; i++) {
            strengthBars[i].style.backgroundColor = colors[Math.min(strength, colors.length) - 1];
        }
        
        if (strength > 0) {
            strengthText.textContent = texts[Math.min(strength, texts.length) - 1];
            strengthText.style.color = colors[Math.min(strength, colors.length) - 1];
        }
    }

    async manageSessions() {
        try {
            const response = await fetch('/api/settings/sessions', {
                headers: {
                    'Authorization': `Bearer ${localStorage.getItem('authToken')}`
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showSessionsModal(data.sessions);
            }
        } catch (error) {
            console.error('Error fetching sessions:', error);
            this.showAlert('حدث خطأ أثناء جلب جلسات التسجيل', 'error');
        }
    }

    showSessionsModal(sessions) {
        // تنفيذ واجهة عرض الجلسات
        // يمكنك إنشاء نافذة مشابهة لنافذة تغيير كلمة المرور
    }

    showAlert(message, type) {
        const alert = document.createElement('div');
        alert.className = `alert alert-${type}`;
        alert.textContent = message;
        
        document.body.appendChild(alert);
        
        setTimeout(() => {
            alert.classList.add('show');
        }, 10);
        
        setTimeout(() => {
            alert.classList.remove('show');
            setTimeout(() => alert.remove(), 300);
        }, 3000);
    }
}