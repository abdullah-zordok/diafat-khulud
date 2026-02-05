# 🐳 تشغيل المشروع باستخدام Docker

## المتطلبات
- Docker Desktop مثبت على جهازك
- Docker Compose (مضمن مع Docker Desktop)

---

## 🚀 التشغيل السريع

### 1. بناء وتشغيل جميع الخدمات
```powershell
docker-compose up --build
```

### 2. أو تشغيل في الخلفية (Detached Mode)
```powershell
docker-compose up -d --build
```

---

## 🌐 الوصول للخدمات

| الخدمة | الرابط | الوصف |
|--------|--------|-------|
| **Frontend** | http://localhost:3000 | واجهة المستخدم |
| **Backend API** | http://localhost:3001/api | الـ REST API |
| **phpMyAdmin** | http://localhost:8080 | إدارة قاعدة البيانات |
| **MySQL** | localhost:3306 | قاعدة البيانات |

---

## 📋 أوامر مفيدة

### إيقاف جميع الخدمات
```powershell
docker-compose down
```

### إيقاف مع حذف البيانات
```powershell
docker-compose down -v
```

### عرض السجلات (Logs)
```powershell
docker-compose logs -f
```

### عرض سجل خدمة معينة
```powershell
docker-compose logs -f frontend
docker-compose logs -f backend
docker-compose logs -f mysql
```

### إعادة بناء خدمة معينة
```powershell
docker-compose up -d --build frontend
docker-compose up -d --build backend
```

### الدخول لـ Container
```powershell
docker exec -it diafat-frontend sh
docker exec -it diafat-backend bash
docker exec -it diafat-mysql mysql -u diafat_user -p
```

---

## 🔐 بيانات الدخول

### قاعدة البيانات MySQL
- **Host:** mysql (داخل Docker) / localhost:3306 (خارج Docker)
- **Database:** diafat_db
- **User:** diafat_user
- **Password:** diafat_password_2026
- **Root Password:** root_password_2026

### phpMyAdmin
- **User:** diafat_user
- **Password:** diafat_password_2026

---

## ⚙️ التخصيص

### تغيير المتغيرات البيئية
عدّل الملف `docker-compose.yml` وغيّر القيم في قسم `environment`:

```yaml
environment:
  - DB_HOST=mysql
  - DB_NAME=diafat_db
  - DB_USER=your_username
  - DB_PASS=your_password
  - JWT_SECRET=your_secret_key
```

---

## 🔧 استكشاف الأخطاء

### إذا فشل الاتصال بقاعدة البيانات
```powershell
# انتظر حتى يكتمل تشغيل MySQL
docker-compose logs mysql

# أعد تشغيل الـ Backend
docker-compose restart backend
```

### إذا كان Port مستخدم
```powershell
# تحقق من البورتات المستخدمة
netstat -ano | findstr :3000
netstat -ano | findstr :3001

# غيّر البورت في docker-compose.yml
ports:
  - "3002:3000"  # Frontend على port 3002
```

---

## 📁 الملفات المُنشأة

| الملف | الوصف |
|-------|-------|
| `docker-compose.yml` | تكوين جميع الخدمات |
| `Dockerfile.frontend` | بناء Frontend |
| `Dockerfile.backend` | بناء Backend |
| `nginx.conf` | إعدادات Nginx |
| `apache.conf` | إعدادات Apache |
| `.dockerignore` | ملفات مستثناة |

---

> **ملاحظة:** أول مرة تشغل `docker-compose up --build` قد يستغرق وقتاً لتحميل الصور وبناء المشروع.
