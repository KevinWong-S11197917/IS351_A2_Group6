// auth.js
const API_BASE = '/api';  // adjust if your PHP files are in a subfolder

class AuthSystem {
    constructor() {
        this.tempSession = null;
    }

    showAlert(message, type = 'danger') {
        const container = document.getElementById('alertContainer');
        if (!container) return;
        const alert = document.createElement('div');
        alert.className = `alert alert-${type} alert-dismissible fade show`;
        alert.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        container.appendChild(alert);
        setTimeout(() => alert.remove(), 5000);
    }

    async login(email, password, rememberMe) {
        try {
            const res = await fetch(`${API_BASE}/login.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email, password, rememberMe })
            });
            const data = await res.json();
            if (res.ok && data.requires_2fa) {
                // Store temp info and redirect to OTP page
                localStorage.setItem('temp_auth', JSON.stringify({ email }));
                window.location.href = '/otp-verification.html';
            } else if (!res.ok) {
                this.showAlert(data.message, 'danger');
            }
        } catch (err) {
            this.showAlert('Network error', 'danger');
        }
    }

    async verifyOTP(otp) {
        try {
            const res = await fetch(`${API_BASE}/verify-otp.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ otp })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                this.setUser(data.user);
                window.location.href = '/dashboard.php';
            } else {
                this.showAlert(data.message, 'danger');
            }
        } catch (err) {
            this.showAlert('Verification failed', 'danger');
        }
    }

    async googleLogin(id_token) {
        try {
            const res = await fetch(`${API_BASE}/google-login.php`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id_token })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                this.setUser(data.user);
                window.location.href = '/dashboard.php';
            } else {
                this.showAlert(data.message, 'danger');
            }
        } catch (err) {
            this.showAlert('Google login failed', 'danger');
        }
    }

    setUser(user) {
        localStorage.setItem('user', JSON.stringify(user));
    }

    getUser() {
        return JSON.parse(localStorage.getItem('user'));
    }

    logout() {
        fetch(`${API_BASE}/logout.php`, { method: 'POST' })
            .finally(() => {
                localStorage.clear();
                window.location.href = '/login.html';
            });
    }
}

window.authSystem = new AuthSystem();

// Attach event handlers after DOM loads
document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const email = document.getElementById('loginEmail').value;
            const password = document.getElementById('loginPassword').value;
            const rememberMe = document.getElementById('rememberMe')?.checked || false;
            window.authSystem.login(email, password, rememberMe);
        });
    }

    const otpForm = document.getElementById('otpForm');
    if (otpForm) {
        otpForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const otp = document.getElementById('otpCode').value;
            window.authSystem.verifyOTP(otp);
        });
    }

    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fullName = document.getElementById('fullName').value;
            const email = document.getElementById('registerEmail').value;
            const phone = document.getElementById('phone').value;
            const address = document.getElementById('address').value;
            const password = document.getElementById('registerPassword').value;
            const confirm = document.getElementById('confirmPassword').value;
            if (password !== confirm) {
                window.authSystem.showAlert('Passwords do not match', 'danger');
                return;
            }
            try {
                const res = await fetch(`${API_BASE}/register.php`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ fullName, email, phone, address, password })
                });
                const data = await res.json();
                if (res.ok) {
                    window.authSystem.showAlert('Registration successful! Please login.', 'success');
                    setTimeout(() => window.location.href = '/login.html', 2000);
                } else {
                    window.authSystem.showAlert(data.message, 'danger');
                }
            } catch (err) {
                window.authSystem.showAlert('Registration failed', 'danger');
            }
        });
    }

    // Google Sign-In button (assumes you have a button with id="googleLoginBtn")
    const googleBtn = document.getElementById('googleLoginBtn');
    if (googleBtn && typeof google !== 'undefined') {
        google.accounts.id.initialize({
            407281119523-44gukqhgcnsmqv1rahsb3el6jhm7nbi3.apps.googleusercontent.com
            callback: (response) => window.authSystem.googleLogin(response.credential)
        });
        googleBtn.addEventListener('click', () => {
            google.accounts.id.prompt();
        });
    }
});