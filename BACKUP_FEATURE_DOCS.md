# Automated Weekly Backup Feature - Betty Threads

## Overview
This feature automatically generates CSV backups of your database records every **Saturday at 7:00 PM (Philippine Time)**.

### Backup Coverage
Every weekly backup generates three separate CSV files:
1. **Sales (`backup_sales_YYYY-MM-DD_HHmmss.csv`)**:
   - Includes: Sale ID, Sale Code, Customer ID, Product ID, Product Name, Color, Size, Category, Quantity, Unit Price, Total Amount, Payment Method, Status, Sale Date, Staff / Creator.
2. **Transactions (`backup_transactions_YYYY-MM-DD_HHmmss.csv`)**:
   - Includes: Transaction ID, Transaction Code, Sale ID, Sale Code, User ID, Customer Name, Phone, Delivery Address, Total Amount, Status, Payment Method, Notes, Created At, Updated At.
3. **Inventory (`backup_inventory_YYYY-MM-DD_HHmmss.csv`)**:
   - Includes: Product ID, SKU / Barcode, Item Name, Category, Color, Size, Cost Price, Selling Price, Stock Quantity, Max Stock, Stock Status (In Stock / Low / Critical / Out of Stock), Archived, Created At, Updated At.

All backups are saved in UTF-8 format with Excel BOM in:
`c:\Users\ACER\OneDrive\xammp\htdocs\betty-threads\backups\`

---

## How Automated Backups Run When Logged Out

### 1. Windows Task Scheduler (Recommended on Localhost / Windows Server)
Run `setup_weekly_backup_task.bat` as Administrator, or open PowerShell/Command Prompt and run:
```cmd
schtasks /create /tn "BettyThreadsWeeklyBackup" /tr "\"C:\xampp\php\php.exe\" \"c:\Users\ACER\OneDrive\xammp\htdocs\betty-threads\cron\weekly_backup.php\"" /sc weekly /d SAT /st 19:00 /f /ru "SYSTEM"
```
- Runs under `SYSTEM` or your local account in the background.
- Runs every Saturday at 12:00 AM even when the browser is closed and the admin is logged out.

### 2. Linux / cPanel Crontab (When Deployed to Web Hosting)
Add this line to your server crontab:
```bash
0 0 * * 6 php /path/to/betty-threads/cron/weekly_backup.php > /dev/null 2>&1
```

### 3. Server Webhook / Cloud Cron Trigger
If you use an external uptime monitor or cloud cron service (e.g. Cron-job.org, EasyCron):
- **URL**: `http://localhost/betty-threads/cron/weekly_backup.php?token=betty_threads_backup_key_2026`
- **Schedule**: Every Saturday at 00:00 UTC+8 (Asia/Manila)

### 4. Background Fallback Check
In `dashboard.php`, `check_and_run_weekly_schedule($pdo)` ensures that if a Saturday passed while the computer was off, the very next time any admin visits the dashboard on Saturday, it executes the weekly backup without creating duplicates.

---

## Admin Dashboard Features
- **Backup History Table**:
  - Displays Backup Date, Category (Sales, Transactions, Inventory), Filename, Total Rows, File Size, and Status (Completed/Failed).
  - Each completed file has a **Download CSV** button that prompts an instant browser download.
- **Manual "Backup Now" Button**:
  - Located on the Admin Dashboard above the history table.
  - Allows the administrator to instantly generate on-demand backups at any time with a single click.

