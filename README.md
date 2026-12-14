
# Courier Ledger

A web application for Wolt and Bolt couriers. Couriers can add their orders and costs and see how much they earn and how much profit they make. Managers can also see the results of all couriers.

Made for WWW Development Technologies, Practical Work II (2026).

## Team

Rasul Aliyev and Zohrab Yunus.

- **Rasul:** I mainly worked on the backend, database and security. I also set up Courier Ledger on my computer using XAMPP, imported the database and recorded the demonstration. I learned that the website login password is different from the database password in `config.php`, which is kept private. Next time I would start earlier and use version control from the beginning.

- **Zohrab:** I mainly worked on the requirements, frontend and documentation. I described the problem and main workflows, built the layout, checked accessibility and tested different browsers. I also prepared the report and presentation. I learned how important it is to check forms on both the client and server sides. Next time I would test on a real phone earlier and divide the tasks with my teammate from the beginning.

## Features

- Register and log in as a courier or manager
- Add, edit and delete orders and costs. Deleting requires confirmation.
- Search orders by platform, dates and area
- View earnings per week or month and income per hour
- Calculate profit after costs
- Print profit reports and import or export CSV files
- Managers can see all couriers and manage couriers and cost categories

## Built with

PHP 8.1 or newer, MariaDB 10.4 or newer or MySQL 8, HTML, CSS and JavaScript. No frameworks or extra packages are used. Tested with PHP 8.3 and MariaDB 10.11.

## How to run it (XAMPP)

1. Install XAMPP and start MySQL. Start Apache if you want to use phpMyAdmin.
2. Open phpMyAdmin at http://localhost/phpmyadmin and import `database/schema.sql`. This will delete and recreate the tables.
3. Open the SQL tab and run `database/create_db_user.sql`. Change the password in the file first.
4. Copy `config/config.example.php` to `config/config.php` and enter the same database password.
5. Open a terminal in the project folder and run:

   ```bash
   php database/seed.php
   php -S localhost:8000 -t public
   ```

   On Windows, if `php` is not recognised, use `C:\xampp\php\php.exe`.

6. Open http://localhost:8000 in your browser.

Only the `public/` folder should be accessible through the web server.

## Demo accounts

All demo accounts use the same password: `Demo1234!`

- manager@example.com (manager)
- anna@example.com (courier)
- ben@example.com (courier)

## Permissions

- Guests can only register and log in.
- Couriers can add, edit and delete their own orders and costs. They can only see their own data.
- Managers can see all couriers and manage couriers and cost categories. However, they cannot edit or delete orders and costs.

## Tests

To run the tests you need a fresh database and the server must be running.

```bash
python tests/run_tests.py
```

The tests change the database data. After testing, import the schema and run the seed script again to restore the demo data.

## Cookies

- `PHPSESSID` keeps the user logged in and ends when the browser session closes.
- `period` saves the preferred week or month view and lasts 90 days.

## Known limitations

- There is no limit on repeated login attempts.
- There is no password change or reset option.
- The application supports only one company and manager accounts are created through the seed script.
- Income per delivery hour does not include waiting time between orders.
- Order lists do not have pagination.

## Third-party material

No external libraries, themes or packages are used. Add any fonts or images here if they were used.
