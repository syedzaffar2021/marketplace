# 📦 **Point of Sale – CodeIgniter 4.6.3 Boilerplate (PHP 8.3), Vol Lite UI, Shield **

A modern, production-ready **CodeIgniter 4.6.3 starter kit** designed for building secure, scalable, enterprise-grade web applications.
Includes a robust authentication system powered by **CodeIgniter Shield**, a permission-aware sidebar menu system, a clean Bootstrap-based UI, reusable backend helpers, DataTables integration, and a developer-friendly structure ready for real business applications.

This project serves as a solid foundation for ERP systems, admin dashboards, internal business platforms, and modular multi-feature applications.

### POS roadmap (tenant notifications & public shop)

Implementation status and task checklist: [`docs/POS_ENHANCEMENTS_ROADMAP.md`](docs/POS_ENHANCEMENTS_ROADMAP.md).

**Commercialization (integrations priority, licensing, GTM):** [`docs/INTEGRATIONS_AND_LICENSING.md`](docs/INTEGRATIONS_AND_LICENSING.md).

**Cron (example):**

```bash
# Queue SMS jobs from tenant notification rules (daily)
0 7 * * * cd /var/www/constructionpos && php spark notifications:enqueue >> writable/logs/cron-notifications.log 2>&1
# Send pending outbox rows (every few minutes)
*/5 * * * * cd /var/www/constructionpos && php spark notifications:dispatch >> writable/logs/cron-notifications.log 2>&1
```

**Environment:**

- `POS_REQUIRE_AUTH=true` — require a logged-in session for `/pos/`* and `/api/pos/*` (recommended in production).
- `TWILIO_ACCOUNT_SID`, `TWILIO_AUTH_TOKEN`, `TWILIO_SMS_FROM` — optional; used by `notifications:dispatch` for SMS.
- `APP_LICENSE_KEY` — optional OEM / install-wide license string (empty = unrestricted; if set, minimum length enforced by `LicenseService`).

---

## **DEMO**

### **View the Demo here:**

[https://ci4starter.bitshout.net](https://ci4starter.bitshout.net)

```
Email: developer@mail.io
Password: 123456
```

---

## **Features**

### **Core Framework & Architecture**

- Built on **CodeIgniter 4.6.3** (latest stable version)
- PHP **8.3** compatible
- Clean and organized MVC structure
- Reusable `BaseModel`, traits, helpers, and service extensions
- Cache-buster helper for automatic asset versioning
- Environment-ready (`.env.example`, debug settings, development/production modes)
- Modular and scalable directory structure

---

### **Authentication & Authorization (Shield)**

- Integrated **CodeIgniter Shield 1.2.0**
- Secure login, logout, and session handling
- Role-based and permission-based access control
- Route protection using filters and aliases
- Developer-friendly: extendable identities, permissions, and user metadata
- Designed to support OAuth providers in the future (placeholder for expansion)

---

### **Dynamic Sidebar Menu System**

- Fully permission-aware dynamic menu
- Role-based menu visibility
- Organized into categories and sub-menus
- Icon support for visual clarity
- Easily extendable for modules, dashboards, or custom features
- Database-driven for long-term flexibility

---

### **UI / Frontend Features**

- Bootstrap-based layout (clean, professional, Volt-inspired styling)
- Font Awesome icon pack included
- Responsive multi-pane layout (top-nav + sidebar)
- Prebuilt UI patterns:
  - Modals
  - Confirmation dialogs
  - Alerts & notifications
- **SweetAlert2** integrated for toasts and confirmations
- Custom CSS structure under `/assets/` with cache-busting support

---

### **DataTables Integration**

- Server-side processing ready
- Expandable child rows (invoice lines, quote lines, etc.)
- Column sorting, filtering, pagination
- Clean JS utilities for:
  - CSRF token refresh
  - AJAX abstraction
  - Table teardown & reinitialization
- Page-specific scripts to avoid global pollution

---

### **Developer Experience**

- Clean project structure for fast onboarding
- `spark` commands ready for future expansion
- Supports PHPUnit (Feature & Unit tests)
- Page-specific JavaScript organization for clean separation of concerns
- Consistent naming conventions
- Designed for maintainability and long-term upgrades
- Modular backend patterns for controllers, models, filters, helpers

---

### **Backend Utilities**

- Centralized settings using **CodeIgniter Settings 2.2.0**
- Reusable custom helpers (`site()`, CSRF helpers, string utilities, etc.)
- Custom BaseModel with:
  - Automatic timestamps
  - Soft deletes
  - Dynamic validation rule structures
- Optional audit logging structure
- Preconfigured MySQL integration

---

### **Security**

- CSRF protection applied globally
- Hardened session handling
- Shield-based route protection
- Secure password hashing & user management
- Safe route grouping with explicit filters

---

### **Ideal Use Cases**

This starter is perfect for building:

- Admin dashboards
- Inventory or ERP systems
- Internal company portals
- Multi-module business apps
- Quote / invoice management systems
- CRUD-based enterprise platforms
- Any long-term CI4 project requiring structure and security

---

## **Directory Structure Overview**

```
app/
├── Config/            # App-level configuration
├── Controllers/       # HTTP controllers
├── Models/            # Database models
├── Views/             # Bootstrap-based UI views
├── Helpers/           # Custom helper functions
├── Filters/           # Shield filters, auth protection
├── Libraries/         # Extendable backend utilities
└── ...
public/
├── assets/            # CSS, JS, images (cache-busted)
└── index.php          # Entry point
writable/
├── cache/
├── logs/
└── uploads/
```

---

## **Requirements**

- **PHP 8.1+** (recommended PHP 8.3)
- **MySQL 5.7+ / MariaDB**
- Composer
- Apache/Nginx with mod_rewrite enabled

---

## **Installation**

```bash
git clone https://github.com/YOUR_USERNAME//CI4-Admin-Starter.git
cd CI4-Admin-Starter
composer install
php spark key:generate
php spark migrate
php spark db:seed
```

edit .env

```bash
database.default.hostname = localhost
database.default.database = ci4starter
database.default.username = root
database.default.password = root
database.default.DBDriver = MySQLi
```

Manually import SQL File in \app\Database  
Serve the app:

```bash
php spark serve
```

Open:
**[http://localhost:8080](http://localhost:8080)**

---

## **Default Login (Demo Seed)**

```
Email: developer@mail.io
Password: 123456
Role: Developer
```

---

## Screenshots

### **Authentication & Dashboard**


| Login        | Dashboard |
| ------------ | --------- |
| Login Screen | Dashboard |


---

### **Navigation & Data Management**


| Sidebar Menu | DataTables (Server-Side) |
| ------------ | ------------------------ |
| Sidebar Menu | DataTables               |


---

### **Forms & Modals**


| Modal Form |
| ---------- |
| Modal Form |


---

## **Roadmap**

- Complete OAuth provider integration
- Upgrade to Bootstrap 5.x
- Optional Tailwind/Flowbite/Alpine variant
- Expand Settings module
- Add demo modules (Users, Roles, Activity Logs, etc.)
- Add CLI generators
- Add PHPUnit feature tests

---

## **Contributing**

1. Fork the repo
2. Create a new feature branch
3. Commit changes
4. Submit a pull request

Issues and suggestions are welcome!

---

## **License**

Commercial Project  
For pricing and licensing, please contact the developer

---

## **Credits**

Built with ❤️ using **CodeIgniter 4**, **Shield**, **Bootstrap**, and developer-focused best practices.