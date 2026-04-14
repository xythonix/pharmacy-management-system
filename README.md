# Pharmacy CMS
## Complete Pharmacy Management System

---

## 📋 FEATURES

### Admin Panel
- ✅ Dashboard with real-time stats & charts
- ✅ Medicines management (add/edit/delete/adjust stock)
- ✅ Categories management
- ✅ Suppliers management
- ✅ Purchase entry (updates stock automatically)
- ✅ Point of Sale (POS) with live search
- ✅ Sales history with filters
- ✅ Customer management with credit tracking
- ✅ Expense tracking
- ✅ Reports (Daily, Monthly, Medicine, Profit/Loss, Salesman, Stock Valuation)
- ✅ Low Stock Alerts
- ✅ User management (add/edit salesmen)
- ✅ System settings (pharmacy name, invoice prefix, tax, etc.)
- ✅ Activity log
- ✅ Print invoice (thermal printer compatible - 80mm)

### Salesman Panel
- ✅ Personal dashboard
- ✅ Point of Sale (POS)
- ✅ My sales history
- ✅ Medicine browsing (read-only)
- ✅ Customer browsing
- ✅ Print invoices

---

## 🚀 INSTALLATION

### Requirements
- PHP 7.4+ (PHP 8.x recommended)
- MySQL 5.7+ or MariaDB 10.3+
- Apache/Nginx with mod_rewrite
- XAMPP / WAMP / LAMP for local

### Steps
1. Copy the `pharmacy` folder to your web server (e.g., `C:/xampp/htdocs/pharmacy`)
2. Start Apache + MySQL
3. Open browser → `http://localhost/pharmacy/install.php`
4. Enter database credentials and click **Install**
5. Login at `http://localhost/pharmacy/`

### Default Login Credentials
| Role | Username | Password |
|------|----------|----------|
| Admin | `admin` | `password` |
| Salesman | `salesman1` | `password` |

⚠️ **Change passwords immediately after first login!**

---

## 🗂️ FILE STRUCTURE

```
pharmacy/
├── index.php              # Login page
├── install.php            # Database setup wizard
├── database.sql           # Database schema
├── includes/
│   ├── config.php         # Database config + helpers (Pakistan timezone)
│   └── layout.php         # Shared sidebar/header layout
├── admin/
│   ├── dashboard.php      # Admin dashboard
│   ├── medicines.php      # Medicine management
│   ├── categories.php     # Categories
│   ├── suppliers.php      # Suppliers
│   ├── purchases.php      # Stock purchase entry
│   ├── pos.php            # Point of Sale
│   ├── sales.php          # Sales history
│   ├── customers.php      # Customer management
│   ├── expenses.php       # Expense tracking
│   ├── reports.php        # All reports
│   ├── low_stock.php      # Low stock alerts
│   ├── users.php          # User management
│   ├── settings.php       # System settings
│   ├── activity_log.php   # Activity log
│   └── print_invoice.php  # Invoice printer
├── salesman/
│   ├── dashboard.php      # Salesman dashboard
│   ├── pos.php            # POS
│   ├── sales.php          # My sales
│   ├── medicines.php      # Browse medicines
│   ├── customers.php      # Browse customers
│   └── print_invoice.php  # Print invoices
└── ajax/
    ├── auth.php           # Login/logout
    ├── medicines.php      # Medicine CRUD + stock
    ├── sales.php          # Sale processing
    ├── customers.php      # Customer/supplier/category CRUD
    ├── purchases.php      # Purchase entry
    ├── expenses.php       # Expense CRUD
    ├── users.php          # User management
    └── reports.php        # Report data
```

---

## ⚙️ CONFIGURATION

Edit `includes/config.php` to change:
- Database credentials
- Timezone (default: `Asia/Karachi` PKT)

Or use the **Settings** page in the admin panel to configure:
- Pharmacy name, address, phone, owner
- Invoice prefix (e.g., INV, RX)
- Tax percentage
- Low stock alert threshold
- Invoice footer text
- Currency symbol (default: Rs.)

---

## 🖨️ INVOICE PRINTING

- Designed for **80mm thermal printers**
- Open invoice → Click **Print** button
- Set paper size to 80mm in printer settings
- Or use "Print to PDF" for digital copies

---

## 🇵🇰 PAKISTAN-SPECIFIC

- Timezone: Asia/Karachi (PKT, UTC+5:00)
- Currency: Rs. (Pakistani Rupee)
- Date format: DD/MM/YYYY
- No barcode scanning (not needed)
- No online payment integration
- Udhar (credit) sales system
- Salesman performance tracking
- Works offline on local network

---

## 🔒 SECURITY

- Password hashing with PHP password_hash (bcrypt)
- Session-based authentication
- Role-based access control (Admin vs Salesman)
- SQL injection prevention (PDO prepared statements)
- Activity logging for all actions

---

## 📱 BROWSER SUPPORT

- Chrome, Firefox, Edge (recommended)
- Works on tablets for POS use
- Responsive design for smaller screens

---

*Pharmacy CMS v1.0 — Made for Pakistan 🇵🇰*
