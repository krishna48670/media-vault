# 📚 MediaVault — Media Library Web Application

A complete, production-ready media library system built with Core PHP, MySQL, HTML, CSS, and JavaScript. No frameworks required.

---

## 📁 Project Structure

```
media-library/
├── config/
│   ├── config.php          ← Application configuration
│   └── db.php              ← PDO Database singleton
├── includes/
│   ├── functions.php       ← Shared helper functions
│   ├── auth.php            ← Authentication helpers
│   └── uploader.php        ← File upload handler class
├── admin/
│   ├── login.php           ← Admin login page
│   ├── logout.php          ← Session destroy
│   ├── dashboard.php       ← Admin dashboard
│   ├── folder.php          ← Folder detail + upload
│   ├── folders.php         ← All folders list
│   ├── files.php           ← All files list (paginated)
│   ├── settings.php        ← Admin profile & password
│   ├── api.php             ← AJAX API endpoint
│   └── partials/
│       ├── header.php      ← Admin layout header
│       └── footer.php      ← Admin layout footer
├── student/
│   └── partials/
│       ├── header.php      ← Student layout header
│       └── footer.php      ← Student layout footer
├── assets/
│   ├── css/
│   │   ├── admin.css       ← Dark dashboard styles
│   │   └── student.css     ← Public library styles
│   └── js/
│       ├── admin.js        ← Admin JS (modals, AJAX, upload)
│       └── student.js      ← Student JS (media modal, search)
├── uploads/
│   ├── .htaccess           ← Block PHP execution in uploads
│   └── folders/            ← Created automatically at runtime
├── index.php               ← Public home page
├── browse.php              ← Public folder browser
├── search.php              ← Public search results
├── download.php            ← Secure file download handler
├── setup.php               ← One-time installer (delete after use)
├── database.sql            ← Full database schema + seed data
├── .htaccess               ← Apache security & caching rules
└── README.md               ← This file
```

---

## ⚡ Quick Setup (2 Methods)

### Method 1: Automated (Recommended)
1. Upload files to your web server (e.g., `htdocs/media-library/`)
2. Visit `http://yourdomain.com/media-library/setup.php`
3. Follow the installer steps
4. **Delete `setup.php` after installation!**

### Method 2: Manual
1. **Clone / upload** the project to your web server
2. **Create the database** and import the schema:
   ```bash
   mysql -u root -p < database.sql
   ```
3. **Edit `config/config.php`** — update these values:
   ```php
   define('DB_HOST',  'localhost');
   define('DB_USER',  'your_db_user');
   define('DB_PASS',  'your_db_password');
   define('DB_NAME',  'media_library');
   define('APP_URL',  'http://localhost/media-library');
   ```
4. **Set folder permissions:**
   ```bash
   chmod 755 uploads/
   chmod -R 755 uploads/folders/
   ```
5. **Default admin credentials:**
   - URL: `http://localhost/media-library/admin/login.php`
   - Username: `admin`
   - Password: `Admin@1234`
   - ⚠ **Change this immediately after first login!**

---

## 🔧 Server Requirements

| Requirement | Version |
|---|---|
| PHP | 8.0+ |
| MySQL / MariaDB | 5.7+ / 10.3+ |
| Apache | 2.4+ with mod_rewrite |
| PHP Extensions | PDO, PDO_MySQL, fileinfo, mbstring |

### PHP Configuration (php.ini or .htaccess)
```ini
upload_max_filesize = 512M
post_max_size       = 512M
max_execution_time  = 300
memory_limit        = 256M
```

---

## 🔐 Admin Panel Features

| Feature | Location |
|---|---|
| Dashboard with stats | `/admin/dashboard.php` |
| Create root folders | Dashboard → New Folder |
| Create subfolders | `/admin/folder.php?id=X` → New Subfolder |
| Rename folders | Hover folder card → ✏ icon |
| Delete folders | Hover folder card → 🗑 icon |
| Upload files (drag & drop) | `/admin/folder.php?id=X` |
| Delete files | File row → 🗑 icon |
| View all files (paginated) | `/admin/files.php` |
| Filter files by type | `/admin/files.php?type=video` |
| Search folders & files | Top bar search |
| Change password | `/admin/settings.php` |
| Update profile | `/admin/settings.php` |

---

## 👩‍🎓 Student View Features

| Feature | Location |
|---|---|
| Browse root folders | `/` (home page) |
| Browse subfolders | `/browse.php?id=X` |
| Video player (inline modal) | Click ▶ on any video |
| Image viewer (inline modal) | Click 🔍 on any image |
| PDF viewer (iframe) | Click 👁 on any PDF |
| Download any file | ⬇ Download button |
| Search everything | Header search bar |
| Breadcrumb navigation | Top of every folder page |

---

## 🛡️ Security Features

- **SQL Injection Prevention**: All DB queries use PDO prepared statements
- **CSRF Protection**: Token-based CSRF validation on all POST requests
- **XSS Prevention**: All output sanitized with `htmlspecialchars()`
- **File Type Validation**: MIME type validated server-side via `finfo`, not client headers
- **PHP Execution Blocked in Uploads**: `.htaccess` rule prevents script execution
- **Directory Listing Disabled**: `Options -Indexes` in `.htaccess`
- **Session Security**: `HttpOnly`, `SameSite`, session regeneration on login
- **Password Hashing**: bcrypt with cost factor 12
- **Stored Filenames**: Files renamed to UUID-based names on disk

---

## 🗄️ Database Schema

### `admin_users`
| Column | Type | Notes |
|---|---|---|
| id | INT PK | Auto increment |
| username | VARCHAR(100) | Unique |
| email | VARCHAR(255) | Unique |
| password | VARCHAR(255) | bcrypt hash |
| full_name | VARCHAR(255) | |
| role | ENUM | super_admin, admin |
| is_active | TINYINT | 1 = active |
| last_login | DATETIME | |

### `folders`
| Column | Type | Notes |
|---|---|---|
| id | INT PK | Auto increment |
| name | VARCHAR(255) | |
| slug | VARCHAR(255) | URL-friendly name |
| parent_id | INT | NULL = root folder |
| description | TEXT | Optional |
| sort_order | INT | For manual ordering |
| created_by | INT FK | → admin_users |

### `files`
| Column | Type | Notes |
|---|---|---|
| id | INT PK | Auto increment |
| folder_id | INT FK | → folders (CASCADE) |
| original_name | VARCHAR(500) | Original filename |
| stored_name | VARCHAR(500) | UUID name on disk |
| file_path | VARCHAR(1000) | Relative from uploads/ |
| file_type | ENUM | video,image,pdf,document,other |
| mime_type | VARCHAR(255) | |
| file_size | BIGINT | Bytes |
| title | VARCHAR(500) | Display title |
| download_count | INT | Auto-incremented |
| uploaded_by | INT FK | → admin_users |

### `activity_log`
Audit trail: tracks all admin actions with timestamps and IP.

---

## 🎨 Supported File Types

| Type | Extensions |
|---|---|
| Video | mp4, webm, ogg, avi, mkv, mov, wmv |
| Image | jpg, jpeg, png, gif, webp, svg |
| PDF | pdf |
| Document | doc, docx, xls, xlsx, ppt, pptx, txt |

**Max file size**: 500 MB (configurable in `config.php`)

---

## 🔌 AJAX API Reference (`admin/api.php`)

All requests require `X-Requested-With: XMLHttpRequest` header.

| Action | Method | Required Fields |
|---|---|---|
| `create_folder` | POST | name, parent_id (opt), csrf_token |
| `rename_folder` | POST | id, name, csrf_token |
| `delete_folder` | POST | id, csrf_token |
| `upload_file` | POST | folder_id, files[], csrf_token |
| `delete_file` | POST | id, csrf_token |
| `get_files` | GET | folder_id |
| `search` | GET | q (min 2 chars) |

---

## ⚙️ Configuration Reference (`config/config.php`)

```php
define('APP_URL',       'http://localhost/media-library'); // Change to your domain
define('APP_DEBUG',     false);         // Set false in production
define('MAX_FILE_SIZE', 524288000);     // 500MB in bytes
define('BCRYPT_COST',   12);            // Password hashing cost
define('SESSION_LIFETIME', 28800);      // 8 hours in seconds
```

---

## 🚀 Production Deployment Checklist

- [ ] Set `APP_DEBUG` to `false` in `config.php`
- [ ] Change `APP_URL` to your actual domain
- [ ] Delete `setup.php`
- [ ] Change default admin password
- [ ] Set proper file permissions (`755` for dirs, `644` for files)
- [ ] Configure PHP `upload_max_filesize` in `php.ini`
- [ ] Enable HTTPS (SSL certificate)
- [ ] Set up regular database backups
- [ ] Consider CDN for media serving at scale

---

## 📝 License

MIT License — free to use, modify, and distribute.

---

Built with ❤️ using Core PHP, MySQL, and vanilla HTML/CSS/JS.
