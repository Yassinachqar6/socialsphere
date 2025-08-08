// ملف: /public/assets/js/profile.js
document.addEventListener('DOMContentLoaded', function() {
    const profileManager = new ProfileManager();
    profileManager.init();
});

class ProfileManager {
    constructor() {
        this.userId = window.location.pathname.split('/').pop(); // الحصول على معرف المستخدم من URL
        this.currentUserId = localStorage.getItem('userId');
        this.currentTab = 'posts';
    }

    async init() {
        await this.loadProfileData();
        this.setupEventListeners();
        this.setupTabs();
        
        // تحميل المحتوى الأولي حسب التبويب النشط
        this.loadTabContent(this.currentTab);
    }

    async loadProfileData() {
        try {
            const response = await fetch(`/api/profile/${this.userId}`, {
                headers: {
                    'Authorization': `Bearer ${localStorage.getItem('authToken')}`
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.renderProfile(data.profile);
                
                // إظهار/إخفاء أزرار الصداقة حسب الحالة
                this.renderFriendshipStatus(data.friendship_status);
                
                // عرض الأصدقاء المشتركين
                if (data.mutual_friends && data.mutual_friends.length > 0) {
                    this.renderMutualFriends(data.mutual_friends);
                }
                
                // تحديث شريط اكتمال الملف الشخصي
                this.updateProfileCompleteness(data.profile_completeness);
            } else {
                this.showError(data.message);
            }
        } catch (error) {
            console.error('Error loading profile data:', error);
            this.showError('حدث خطأ أثناء تحميل بيانات الملف الشخصي');
        }
    }

    renderProfile(profile) {
        // عرض البيانات الأساسية
        document.querySelector('.profile-name').textContent = 
            `${profile.first_name || ''} ${profile.last_name || ''}`.trim() || profile.username;
        
        document.querySelector('.profile-bio').textContent = profile.bio || 'لا يوجد وصف شخصي';
        document.querySelector('.profile-pic').src = profile.profile_pic || 'assets/images/default-profile.jpg';
        
        // عرض الإحصائيات
        document.querySelectorAll('.friends-count').forEach(el => {
            el.textContent = profile.friends_count || 0;
        });
        
        document.querySelectorAll('.posts-count').forEach(el => {
            el.textContent = profile.posts_count || 0;
        });
        
        document.querySelectorAll('.stat-count').forEach(el => {
            el.textContent = el.classList.contains('friends-count') ? 
                profile.friends_count || 0 : profile.posts_count || 0;
        });
        
        // عرض تاريخ الانضمام
        const joinDate = new Date(profile.created_at);
        document.querySelectorAll('.join-date').forEach(el => {
            el.textContent = joinDate.toLocaleDateString('ar-EG');
        });
        
        // عرض معلومات "نبذة عني"
        document.querySelector('.about-bio').textContent = profile.bio || 'لا يوجد وصف شخصي';
        
        if (profile.birth_date) {
            const birthDate = new Date(profile.birth_date);
            document.querySelector('.about-birthdate').textContent = birthDate.toLocaleDateString('ar-EG');
        }
        
        if (profile.gender) {
            const genderMap = { male: 'ذكر', female: 'أنثى', other: 'آخر' };
            document.querySelector('.about-gender').textContent = genderMap[profile.gender] || profile.gender;
        }
    }

    renderFriendshipStatus(status) {
        const actionsContainer = document.querySelector('.profile-actions');
        
        // إخفاء جميع أزرار الصداقة
        document.querySelectorAll('.friend-action').forEach(btn => btn.remove());
        
        if (!status || this.userId === this.currentUserId) return;
        
        let actionButton;
        
        switch (status.status) {
            case 'pending':
                if (status.action_user_id == this.currentUserId) {
                    actionButton = `<button class="btn btn-outline friend-action cancel-request" data-user-id="${this.userId}">
                        <i class="fas fa-times"></i> إلغاء الطلب
                    </button>`;
                } else {
                    actionButton = `
                        <button class="btn btn-primary friend-action accept-request" data-user-id="${this.userId}">
                            <i class="fas fa-check"></i> قبول
                        </button>
                        <button class="btn btn-outline friend-action reject-request" data-user-id="${this.userId}">
                            <i class="fas fa-times"></i> رفض
                        </button>
                    `;
                }
                break;
                
            case 'accepted':
                actionButton = `<button class="btn btn-outline friend-action unfriend" data-user-id="${this.userId}">
                    <i class="fas fa-user-times"></i> إلغاء الصداقة
                </button>`;
                break;
                
            default:
                actionButton = `<button class="btn btn-primary friend-action add-friend" data-user-id="${this.userId}">
                    <i class="fas fa-user-plus"></i> إضافة صديق
                </button>`;
        }
        
        actionsContainer.insertAdjacentHTML('beforeend', actionButton);
    }

    renderMutualFriends(friends) {
        const container = document.querySelector('.mutual-friends');
        container.innerHTML = '';
        
        friends.slice(0, 6).forEach(friend => {
            const friendEl = document.createElement('div');
            friendEl.className = 'mutual-friend';
            friendEl.innerHTML = `
                <img src="${friend.profile_pic || 'assets/images/default-profile.jpg'}" alt="${friend.username}">
                <span>${friend.username}</span>
            `;
            container.appendChild(friendEl);
        });
    }

    updateProfileCompleteness(percentage) {
        const progressBar = document.querySelector('.completeness-progress');
        const progressText = document.querySelector('.completeness-text');
        
        progressBar.style.width = `${percentage}%`;
        progressText.textContent = `${percentage}% مكتمل`;
        
        // تغيير لون الشريط حسب النسبة
        if (percentage < 30) {
            progressBar.style.backgroundColor = '#ff4444';
        } else if (percentage < 70) {
            progressBar.style.backgroundColor = '#ffa64d';
        } else {
            progressBar.style.backgroundColor = '#28a745';
        }
    }

    setupEventListeners() {
        // معالجة أحداث التبويبات
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                this.currentTab = btn.dataset.tab;
                this.loadTabContent(this.currentTab);
            });
        });
        
        // معالجة أحداث الصداقة
        document.addEventListener('click', async (e) => {
            if (e.target.closest('.add-friend')) {
                await this.sendFriendRequest(this.userId);
            } else if (e.target.closest('.cancel-request')) {
                await this.cancelFriendRequest(this.userId);
            } else if (e.target.closest('.accept-request')) {
                await this.respondToFriendRequest(this.userId, 'accept');
            } else if (e.target.closest('.reject-request')) {
                await this.respondToFriendRequest(this.userId, 'reject');
            } else if (e.target.closest('.unfriend')) {
                await this.unfriend(this.userId);
            }
        });
        
        // فتح نافذة تعديل الملف الشخصي
        document.querySelector('.edit-profile-pic').addEventListener('click', () => {
            this.openEditProfileModal();
        });
    }

    setupTabs() {
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                // تحديث التبويبات النشطة
                document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                
                // تحديث المحتوى المرئي
                document.querySelectorAll('.tab-content').forEach(content => {
                    content.classList.remove('active');
                });
                document.getElementById(btn.dataset.tab).classList.add('active');
            });
        });
    }

    async loadTabContent(tab) {
        try {
            let endpoint, container;
            
            switch (tab) {
                case 'posts':
                    endpoint = `/api/profile/${this.userId}/posts`;
                    container = '.profile-posts';
                    break;
                    
                case 'friends':
                    endpoint = `/api/profile/${this.userId}/friends`;
                    container = '.friends-grid';
                    break;
                    
                case 'photos':
                    endpoint = `/api/profile/${this.userId}/photos`;
                    container = '.photos-grid';
                    break;
                    
                case 'activity':
                    endpoint = `/api/profile/${this.userId}/activity`;
                    container = '.activity-timeline';
                    break;
                    
                default:
                    return;
            }
            
            const response = await fetch(endpoint, {
                headers: {
                    'Authorization': `Bearer ${localStorage.getItem('authToken')}`
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.renderTabContent(tab, container, data);
            } else {
                this.showError(data.message);
            }
        } catch (error) {
            console.error(`Error loading ${tab} content:`, error);
            this.showError(`حدث خطأ أثناء تحميل ${tab}`);
        }
    }

    renderTabContent(tab, container, data) {
        const contentContainer = document.querySelector(container);
        contentContainer.innerHTML = '';
        
        switch (tab) {
            case 'posts':
                data.posts.forEach(post => {
                    const postEl = this.createPostElement(post);
                    contentContainer.appendChild(postEl);
                });
                break;
                
            case 'friends':
                data.friends.forEach(friend => {
                    const friendEl = this.createFriendElement(friend);
                    contentContainer.appendChild(friendEl);
                });
                break;
                
            case 'photos':
                data.photos.forEach(photo => {
                    const photoEl = this.createPhotoElement(photo);
                    contentContainer.appendChild(photoEl);
                });
                break;
                
            case 'activity':
                data.activity.forEach(activity => {
                    const activityEl = this.createActivityElement(activity);
                    contentContainer.appendChild(activityEl);
                });
                break;
        }
    }

    createPostElement(post) {
        const postEl = document.createElement('div');
        postEl.className = 'post';
        postEl.innerHTML = `
            <div class="post-header">
                <img src="${post.profile_pic || 'assets/images/default-profile.jpg'}" alt="صورة الملف الشخصي">
                <div class="post-user-info">
                    <span class="username">${post.username}</span>
                    <span class="post-time">${this.formatTime(post.created_at)}</span>
                </div>
            </div>
            <div class="post-content">
                <p>${post.content}</p>
                ${post.media_path ? `<div class="post-media">
                    ${post.media_type === 'image' ? 
                        `<img src="${post.media_path}" alt="صورة المنشور">` : 
                        `<video controls><source src="${post.media_path}" type="video/mp4"></video>`}
                </div>` : ''}
            </div>
            <div class="post-stats">
                <span class="likes-count">${post.like_count} إعجابات</span>
                <span class="comments-count">${post.comment_count} تعليقات</span>
            </div>
        `;
        return postEl;
    }

    createFriendElement(friend) {
        const friendEl = document.createElement('div');
        friendEl.className = 'friend-card';
        friendEl.innerHTML = `
            <img src="${friend.profile_pic || 'assets/images/default-profile.jpg'}" alt="${friend.username}">
            <div class="friend-info">
                <h4>${friend.username}</h4>
                <button class="btn btn-outline">إرسال رسالة</button>
            </div>
        `;
        return friendEl;
    }

    createPhotoElement(photo) {
        const photoEl = document.createElement('div');
        photoEl.className = 'photo-card';
        photoEl.innerHTML = `
            <img src="${photo.photo_url}" alt="صورة">
            <div class="photo-overlay">
                <span><i class="fas fa-heart"></i> ${photo.likes_count}</span>
                <span><i class="fas fa-comment"></i> ${photo.comments_count}</span>
            </div>
        `;
        return photoEl;
    }

    createActivityElement(activity) {
        const activityEl = document.createElement('div');
        activityEl.className = 'activity-item';
        
        let content = '';
        switch (activity.type) {
            case 'post':
                content = `
                    <i class="fas fa-pen activity-icon"></i>
                    <div class="activity-content">
                        <p>نشر منشور جديد</p>
                        <small>${this.formatTime(activity.created_at)}</small>
                    </div>
                `;
                break;
                
            case 'comment':
                content = `
                    <i class="fas fa-comment activity-icon"></i>
                    <div class="activity-content">
                        <p>أضاف تعليق على منشور</p>
                        <small>${this.formatTime(activity.created_at)}</small>
                    </div>
                `;
                break;
                
            case 'like':
                content = `
                    <i class="fas fa-thumbs-up activity-icon"></i>
                    <div class="activity-content">
                        <p>أعجب بمنشور</p>
                        <small>${this.formatTime(activity.created_at)}</small>
                    </div>
                `;
                break;
        }
        
        activityEl.innerHTML = content;
        return activityEl;
    }

    formatTime(timestamp) {
        const now = new Date();
        const postTime = new Date(timestamp);
        const diff = now - postTime;
        
        const minute = 60 * 1000;
        const hour = minute * 60;
        const day = hour * 24;
        
        if (diff < minute) {
            return 'الآن';
        } else if (diff < hour) {
            const minutes = Math.floor(diff / minute);
            return `منذ ${minutes} دقيقة`;
        } else if (diff < day) {
            const hours = Math.floor(diff / hour);
            return `منذ ${hours} ساعة`;
        } else {
            return postTime.toLocaleDateString('ar-EG');
        }
    }

    async sendFriendRequest(friendId) {
        try {
            const response = await fetch('/api/friends/request', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${localStorage.getItem('authToken')}`
                },
                body: JSON.stringify({ friend_id: friendId })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert('تم إرسال طلب الصداقة', 'success');
                this.loadProfileData(); // تحديث واجهة المستخدم
            } else {
                this.showAlert(data.message || 'فشل في إرسال طلب الصداقة', 'error');
            }
        } catch (error) {
            console.error('Error sending friend request:', error);
            this.showAlert('حدث خطأ أثناء إرسال طلب الصداقة', 'error');
        }
    }

    async cancelFriendRequest(friendId) {
        try {
            const response = await fetch('/api/friends/cancel', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${localStorage.getItem('authToken')}`
                },
                body: JSON.stringify({ friend_id: friendId })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert('تم إلغاء طلب الصداقة', 'success');
                this.loadProfileData(); // تحديث واجهة المستخدم
            } else {
                this.showAlert(data.message || 'فشل في إلغاء طلب الصداقة', 'error');
            }
        } catch (error) {
            console.error('Error canceling friend request:', error);
            this.showAlert('حدث خطأ أثناء إلغاء طلب الصداقة', 'error');
        }
    }

    async respondToFriendRequest(friendId, action) {
        try {
            const response = await fetch('/api/friends/respond', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${localStorage.getItem('authToken')}`
                },
                body: JSON.stringify({ 
                    friend_id: friendId,
                    action: action
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                const message = action === 'accept' ? 
                    'تم قبول طلب الصداقة' : 'تم رفض طلب الصداقة';
                this.showAlert(message, 'success');
                this.loadProfileData(); // تحديث واجهة المستخدم
            } else {
                this.showAlert(data.message || `فشل في ${action} طلب الصداقة`, 'error');
            }
        } catch (error) {
            console.error(`Error ${action} friend request:`, error);
            this.showAlert(`حدث خطأ أثناء ${action} طلب الصداقة`, 'error');
        }
    }

    async unfriend(friendId) {
        if (!confirm('هل أنت متأكد من أنك تريد إلغاء هذه الصداقة؟')) return;
        
        try {
            const response = await fetch('/api/friends/remove', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${localStorage.getItem('authToken')}`
                },
                body: JSON.stringify({ friend_id: friendId })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert('تم إلغاء الصداقة', 'success');
                this.loadProfileData(); // تحديث واجهة المستخدم
            } else {
                this.showAlert(data.message || 'فشل في إلغاء الصداقة', 'error');
            }
        } catch (error) {
            console.error('Error unfriending:', error);
            this.showAlert('حدث خطأ أثناء إلغاء الصداقة', 'error');
        }
    }

    openEditProfileModal() {
        const modal = document.getElementById('edit-profile-modal');
        modal.style.display = 'block';
        
        // تعبئة النموذج بالبيانات الحالية
        const profile = {
            first_name: document.querySelector('.profile-name').textContent.split(' ')[0] || '',
            last_name: document.querySelector('.profile-name').textContent.split(' ')[1] || '',
            bio: document.querySelector('.profile-bio').textContent,
            birth_date: document.querySelector('.about-birthdate').textContent,
            gender: document.querySelector('.about-gender').textContent,
            profile_pic: document.querySelector('.profile-pic').src
        };
        
        document.getElementById('first-name').value = profile.first_name;
        document.getElementById('last-name').value = profile.last_name;
        document.getElementById('bio').value = profile.bio === 'لا يوجد وصف شخصي' ? '' : profile.bio;
        document.getElementById('profile-pic-preview').src = profile.profile_pic;
        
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
        
        // معالجة تحميل صورة جديدة
        document.getElementById('profile-pic-upload').addEventListener('change', (e) => {
            if (e.target.files && e.target.files[0]) {
                const reader = new FileReader();
                reader.onload = (event) => {
                    document.getElementById('profile-pic-preview').src = event.target.result;
                };
                reader.readAsDataURL(e.target.files[0]);
            }
        });
        
        // معالجة إرسال النموذج
        document.getElementById('edit-profile-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            await this.updateProfile();
        });
    }

    async updateProfile() {
        const formData = new FormData();
        
        // إضافة البيانات النصية
        formData.append('first_name', document.getElementById('first-name').value);
        formData.append('last_name', document.getElementById('last-name').value);
        formData.append('bio', document.getElementById('bio').value);
        formData.append('birth_date', document.getElementById('birth-date').value);
        formData.append('gender', document.getElementById('gender').value);
        
        // إضافة ملف الصورة إذا تم تحميله
        const fileInput = document.getElementById('profile-pic-upload');
        if (fileInput.files[0]) {
            formData.append('profile_pic', fileInput.files[0]);
        }
        
        try {
            const response = await fetch('/api/profile/update', {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${localStorage.getItem('authToken')}`
                },
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.showAlert('تم تحديث الملف الشخصي بنجاح', 'success');
                document.getElementById('edit-profile-modal').style.display = 'none';
                this.loadProfileData(); // تحديث واجهة المستخدم
            } else {
                this.showAlert(data.message || 'فشل في تحديث الملف الشخصي', 'error');
            }
        } catch (error) {
            console.error('Error updating profile:', error);
            this.showAlert('حدث خطأ أثناء تحديث الملف الشخصي', 'error');
        }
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

    showError(message) {
        const errorEl = document.createElement('div');
        errorEl.className = 'profile-error';
        errorEl.textContent = message;
        
        document.querySelector('.profile-content').prepend(errorEl);
        
        setTimeout(() => {
            errorEl.remove();
        }, 5000);
    }
}