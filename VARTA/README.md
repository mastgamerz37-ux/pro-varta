# VARTA - Premium Messaging Platform

## Overview
VARTA is a secure, production-ready messaging platform with room-based chat, stories, calls, and admin panel.

## Features
- 🔐 JWT Authentication with bcrypt
- 📧 Email OTP Verification via PHPMailer
- 💬 Room-based Chat System
- 📸 Stories (24h auto-delete)
- 📞 Voice/Video Call Logs
- 👑 Admin Dashboard
- ✅ Blue Tick Verification
- 📱 PWA Support
- 🌙 Dark/Light Mode

## Tech Stack
- Frontend: HTML5, CSS3, Vanilla JS
- Backend: PHP 8+
- Database: JSON Files
- Auth: JWT + bcrypt
- Email: PHPMailer + Gmail SMTP

## Installation for InfinityFree

### 1. Upload Files via FTP
Upload all files to your domain root (`/htdocs` or `/www`)

### 2. Set Permissions
```bash
chmod 777 backend/data/
chmod 666 backend/data/*.json