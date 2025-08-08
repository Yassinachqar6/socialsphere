document.addEventListener('DOMContentLoaded', function() {
    // تهيئة التطبيق
    initApp();
});

async function initApp() {
    // التحقق من حالة تسجيل الدخول
    const token = localStorage.getItem('authToken');
    
    if (token) {
        try {
            const user = await verifyToken(token);
            setupLoggedInUI(user);
            loadFeedPosts();
            loadNotifications();
            loadRecentContacts();
        } catch (error) {
            console.error('Authentication error:', error);
            showLoginModal();
        }
    } else {
        showLoginModal();
    }
    
    // إعداد معالجات الأحداث
    setupEventListeners();
}

function setupEventListeners() {
    // معالج نشر منشور جديد
    document.querySelector('.post-button').addEventListener('click', createPost);
    
    // معالج تحميل المزيد من المنشورات عند التمرير
    window.addEventListener('scroll', handleInfiniteScroll);
    
    // معالجات أخرى...
}

async function verifyToken(token) {
    const response = await fetch('/api/auth/verify', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${token}`
        }
    });
    
    if (!response.ok) {
        throw new Error('Invalid token');
    }
    
    return await response.json();
}

function setupLoggedInUI(user) {
    // تحديث واجهة المستخدم مع بيانات المستخدم
    document.querySelectorAll('.user-profile img').forEach(img => {
        img.src = user.profile_pic || 'assets/images/default-profile.jpg';
    });
    
    document.querySelector('.username').textContent = user.username;
}

async function loadFeedPosts() {
    try {
        const response = await fetch('/api/posts/feed');
        const posts = await response.json();
        
        const postsContainer = document.querySelector('.posts-container');
        postsContainer.innerHTML = '';
        
        posts.forEach(post => {
            const postElement = createPostElement(post);
            postsContainer.appendChild(postElement);
        });
    } catch (error) {
        console.error('Error loading posts:', error);
    }
}

function createPostElement(post) {
    const postEl = document.createElement('div');
    postEl.className = 'post';
    postEl.innerHTML = `
        <div class="post-header">
            <img src="${post.profile_pic || 'assets/images/default-profile.jpg'}" alt="صورة الملف الشخصي">
            <div class="post-user-info">
                <span class="username">${post.username}</span>
                <span class="post-time">${formatTime(post.created_at)}</span>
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
        <div class="post-actions">
            <button class="like-button ${post.is_liked ? 'liked' : ''}" data-post-id="${post.id}">
                <i class="fas fa-thumbs-up"></i> أعجبني
            </button>
            <button class="comment-button" data-post-id="${post.id}">
                <i class="fas fa-comment"></i> تعليق
            </button>
            <button class="share-button" data-post-id="${post.id}">
                <i class="fas fa-share"></i> مشاركة
            </button>
        </div>
    `;
    
    return postEl;
}

function formatTime(timestamp) {
    // دالة لتهيئة الوقت بشكل جميل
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

async function createPost() {
    const content = document.querySelector('.post-input input').value;
    if (!content.trim()) return;
    
    try {
        const response = await fetch('/api/posts', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${localStorage.getItem('authToken')}`
            },
            body: JSON.stringify({ content })
        });
        
        if (response.ok) {
            document.querySelector('.post-input input').value = '';
            loadFeedPosts();
        }
    } catch (error) {
        console.error('Error creating post:', error);
    }
}

// باقي الدوال والوظائف...
async function loadNotifications() {
    try {
        const response = await fetch('/api/notifications', {
            headers: {
                'Authorization': `Bearer ${localStorage.getItem('authToken')}`
            }
        });
        
        const data = await response.json();
        
        if (data.success) {
            updateNotificationUI(data.notifications, data.unread_count);
        }
    } catch (error) {
        console.error('Error loading notifications:', error);
    }
}

function updateNotificationUI(notifications, unreadCount) {
    const notificationIcon = document.querySelector('.main-nav a[href="#"] i.fa-bell');
    const notificationBadge = document.querySelector('.notification-badge');
    
    // تحديث العداد
    if (unreadCount > 0) {
        if (!notificationBadge) {
            const badge = document.createElement('span');
            badge.className = 'notification-badge';
            notificationIcon.parentNode.appendChild(badge);
        }
        document.querySelector('.notification-badge').textContent = unreadCount;
    } else if (notificationBadge) {
        notificationBadge.remove();
    }
    
    // تحديث قائمة الإشعارات (إذا كانت مفتوحة)
    if (document.querySelector('.notifications-dropdown')) {
        renderNotificationsDropdown(notifications);
    }
}

function renderNotificationsDropdown(notifications) {
    const dropdown = document.createElement('div');
    dropdown.className = 'notifications-dropdown';
    
    if (notifications.length === 0) {
        dropdown.innerHTML = '<p class="no-notifications">لا توجد إشعارات جديدة</p>';
    } else {
        dropdown.innerHTML = `
            <div class="notifications-header">
                <h4>الإشعارات</h4>
                <button class="mark-all-read">تحديد الكل كمقروء</button>
            </div>
            <div class="notifications-list"></div>
        `;
        
        const list = dropdown.querySelector('.notifications-list');
        notifications.forEach(notif => {
            const notifEl = document.createElement('div');
            notifEl.className = `notification-item ${notif.is_read ? '' : 'unread'}`;
            notifEl.innerHTML = `
                <img src="${notif.profile_pic || 'assets/images/default-profile.jpg'}" alt="صورة المستخدم">
                <div class="notification-content">
                    <p>${notif.message}</p>
                    <small>${formatTime(notif.created_at)}</small>
                </div>
            `;
            list.appendChild(notifEl);
        });
        
        dropdown.querySelector('.mark-all-read').addEventListener('click', markAllNotificationsAsRead);
    }
    
    // إظهار القائمة المنسدلة
    document.body.appendChild(dropdown);
    
    // إغلاق القائمة عند النقر خارجها
    setTimeout(() => {
        document.addEventListener('click', function closeDropdown(e) {
            if (!dropdown.contains(e.target)) {
                dropdown.remove();
                document.removeEventListener('click', closeDropdown);
            }
        });
    }, 100);
}

async function markAllNotificationsAsRead() {
    try {
        const response = await fetch('/api/notifications/mark-as-read', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${localStorage.getItem('authToken')}`
            },
            body: JSON.stringify({ notification_ids: 'all' })
        });
        
        if (response.ok) {
            loadNotifications();
        }
    } catch (error) {
        console.error('Error marking notifications as read:', error);
    }
}
// إضافة إلى main.js
class ChatUI {
    constructor() {
        this.currentChat = null;
        this.socket = null;
        this.setupChatSocket();
        this.initChatUI();
    }

    initChatUI() {
        // معالجات الأحداث للدردشة
        document.querySelectorAll('.contact-item').forEach(item => {
            item.addEventListener('click', () => this.openChat(item.dataset.userId));
        });

        document.querySelector('.chat-send-button').addEventListener('click', () => this.sendMessage());
        document.querySelector('.chat-input').addEventListener('keypress', (e) => {
            if (e.key === 'Enter') this.sendMessage();
        });

        document.querySelector('.chat-close').addEventListener('click', () => this.closeChat());
    }

    async openChat(userId) {
        this.currentChat = userId;
        
        // جلب معلومات المستخدم
        const userResponse = await fetch(`/api/users/${userId}`);
        const userData = await userResponse.json();
        
        if (!userData.success) return;
        
        // تحديث واجهة الدردشة
        document.querySelector('.chat-header .username').textContent = userData.user.username;
        document.querySelector('.chat-header img').src = userData.user.profile_pic || 'assets/images/default-profile.jpg';
        
        // جلب المحادثة
        const messagesResponse = await fetch(`/api/messages/conversation/${userId}`);
        const messagesData = await messagesResponse.json();
        
        if (messagesData.success) {
            this.renderMessages(messagesData.messages);
        }
        
        // إظهار نافذة الدردشة
        document.querySelector('.chat-container').classList.add('active');
    }

    closeChat() {
        this.currentChat = null;
        document.querySelector('.chat-container').classList.remove('active');
    }

    renderMessages(messages) {
        const container = document.querySelector('.chat-messages');
        container.innerHTML = '';
        
        messages.forEach(msg => {
            const msgEl = document.createElement('div');
            msgEl.className = `message ${msg.sender_id == this.currentUserId ? 'sent' : 'received'}`;
            
            let contentHTML = `<p>${msg.content}</p>`;
            if (msg.media_path) {
                contentHTML = msg.media_type === 'image' ? 
                    `<img src="${msg.media_path}" alt="صورة مرسلة">` :
                    `<video controls><source src="${msg.media_path}" type="video/mp4"></video>`;
            }
            
            msgEl.innerHTML = `
                <div class="message-content">
                    ${contentHTML}
                    <span class="message-time">${formatTime(msg.created_at)}</span>
                </div>
            `;
            
            container.appendChild(msgEl);
        });
        
        // التمرير إلى الأسفل
        container.scrollTop = container.scrollHeight;
    }

    async sendMessage() {
        const input = document.querySelector('.chat-input');
        const content = input.value.trim();
        const fileInput = document.querySelector('.chat-file-input');
        
        if (!content && !fileInput.files[0]) return;
        
        const formData = new FormData();
        if (content) formData.append('content', content);
        if (fileInput.files[0]) formData.append('file', fileInput.files[0]);
        
        try {
            const response = await fetch(`/api/messages/send/${this.currentChat}`, {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${localStorage.getItem('authToken')}`
                },
                body: formData
            });
            
            const data = await response.json();
            
            if (data.success) {
                input.value = '';
                fileInput.value = '';
                this.loadConversation();
                
                // إرسال الرسالة عبر WebSocket للتواصل الفوري
                if (this.socket && this.socket.readyState === WebSocket.OPEN) {
                    this.socket.send(JSON.stringify({
                        type: 'message',
                        to: this.currentChat,
                        message: data.message
                    }));
                }
            }
        } catch (error) {
            console.error('Error sending message:', error);
        }
    }

    setupChatSocket() {
        this.socket = new WebSocket(`wss://yourdomain.com/chat?token=${localStorage.getItem('authToken')}`);
        
        this.socket.onmessage = (event) => {
            const data = JSON.parse(event.data);
            
            if (data.type === 'message') {
                if (this.currentChat === data.from) {
                    // إضافة الرسالة إلى الدردشة المفتوحة
                    this.renderMessages([data.message]);
                } else {
                    // عرض إشعار بوجود رسالة جديدة
                    this.showMessageNotification(data.from, data.message);
                }
            }
        };
        
        this.socket.onclose = () => {
            setTimeout(() => this.setupChatSocket(), 5000);
        };
    }

    showMessageNotification(userId, message) {
        // يمكنك تخصيص هذا الجزء حسب احتياجاتك
        const notification = document.createElement('div');
        notification.className = 'message-notification';
        notification.innerHTML = `
            <p>رسالة جديدة من ${message.sender_username}</p>
            <button class="view-message" data-user-id="${userId}">عرض</button>
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.classList.add('show');
        }, 100);
        
        // إغلاق الإشعار بعد 5 ثواني
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => notification.remove(), 300);
        }, 5000);
        
        // معالج حدث لعرض الرسالة عند النقر
        notification.querySelector('.view-message').addEventListener('click', () => {
            this.openChat(userId);
            notification.remove();
        });
    }
}

// تهيئة واجهة الدردشة عند تحميل الصفحة
document.addEventListener('DOMContentLoaded', () => {
    window.chatUI = new ChatUI();
});
// إضافة إلى main.js
class PostInteractions {
    constructor() {
        this.setupEventListeners();
    }

    setupEventListeners() {
        // معالجات أحداث الإعجاب
        document.addEventListener('click', async (e) => {
            if (e.target.closest('.like-button')) {
                const button = e.target.closest('.like-button');
                const postId = button.dataset.postId;
                await this.toggleLike(postId, button);
            }
            
            // معالجات أحداث التعليقات
            if (e.target.closest('.comment-button')) {
                const button = e.target.closest('.comment-button');
                const postId = button.dataset.postId;
                this.toggleCommentSection(postId);
            }
            
            if (e.target.closest('.comment-submit')) {
                const button = e.target.closest('.comment-submit');
                const postId = button.dataset.postId;
                await this.submitComment(postId);
            }
        });
    }

    async toggleLike(postId, button) {
        try {
            const response = await fetch(`/api/posts/${postId}/like`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${localStorage.getItem('authToken')}`
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                // تحديث واجهة المستخدم
                button.classList.toggle('liked');
                button.innerHTML = data.action === 'like' ? 
                    `<i class="fas fa-thumbs-up"></i> أعجبني` : 
                    `<i class="far fa-thumbs-up"></i> أعجبني`;
                
                // تحديث عداد الإعجابات
                const likesCount = document.querySelector(`.post[data-post-id="${postId}"] .likes-count`);
                if (likesCount) {
                    likesCount.textContent = `${data.likes_count} إعجابات`;
                }
            }
        } catch (error) {
            console.error('Error toggling like:', error);
        }
    }

    toggleCommentSection(postId) {
        const postElement = document.querySelector(`.post[data-post-id="${postId}"]`);
        const commentsSection = postElement.querySelector('.comments-section');
        
        if (commentsSection.classList.contains('active')) {
            commentsSection.classList.remove('active');
            return;
        }
        
        // تحميل التعليقات إذا لم تكن محملة مسبقاً
        if (!commentsSection.hasAttribute('data-loaded')) {
            this.loadComments(postId, commentsSection);
        }
        
        commentsSection.classList.add('active');
    }

    async loadComments(postId, container) {
        try {
            const response = await fetch(`/api/posts/${postId}/comments`);
            const data = await response.json();
            
            if (data.success) {
                container.innerHTML = this.renderComments(data.comments);
                container.setAttribute('data-loaded', 'true');
            }
        } catch (error) {
            console.error('Error loading comments:', error);
            container.innerHTML = '<p class="error">فشل تحميل التعليقات</p>';
        }
    }

    renderComments(comments) {
        if (comments.length === 0) {
            return '<p class="no-comments">لا توجد تعليقات بعد</p>';
        }
        
        return `
            <div class="comments-list">
                ${comments.map(comment => `
                    <div class="comment" data-comment-id="${comment.id}">
                        <img src="${comment.profile_pic || 'assets/images/default-profile.jpg'}" alt="صورة الملف الشخصي">
                        <div class="comment-content">
                            <div class="comment-header">
                                <span class="username">${comment.username}</span>
                                <span class="comment-time">${formatTime(comment.created_at)}</span>
                            </div>
                            <p>${comment.content}</p>
                            ${comment.user_id === currentUserId ? `
                                <div class="comment-actions">
                                    <button class="edit-comment">تعديل</button>
                                    <button class="delete-comment">حذف</button>
                                </div>
                            ` : ''}
                        </div>
                    </div>
                `).join('')}
            </div>
            <div class="comment-form">
                <input type="text" class="comment-input" placeholder="اكتب تعليق...">
                <button class="comment-submit" data-post-id="${postId}">إرسال</button>
            </div>
        `;
    }

    async submitComment(postId) {
        const postElement = document.querySelector(`.post[data-post-id="${postId}"]`);
        const input = postElement.querySelector('.comment-input');
        const content = input.value.trim();
        
        if (!content) return;
        
        try {
            const response = await fetch(`/api/posts/${postId}/comments`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${localStorage.getItem('authToken')}`
                },
                body: JSON.stringify({ content })
            });
            
            const data = await response.json();
            
            if (data.success) {
                input.value = '';
                this.loadComments(postId, postElement.querySelector('.comments-section'));
                
                // تحديث عداد التعليقات
                const commentsCount = postElement.querySelector('.comments-count');
                if (commentsCount) {
                    const currentCount = parseInt(commentsCount.textContent) || 0;
                    commentsCount.textContent = `${currentCount + 1} تعليقات`;
                }
            }
        } catch (error) {
            console.error('Error submitting comment:', error);
        }
    }
}

// تهيئة نظام التفاعلات عند تحميل الصفحة
document.addEventListener('DOMContentLoaded', () => {
    window.postInteractions = new PostInteractions();
});