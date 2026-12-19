<div align="center">

# 💰 Personal Expense Tracker

**A full-stack web application to track income and expenses, monitor your balance and understand your spending habits through charts.**

![PHP](https://img.shields.io/badge/PHP-7.4+-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?logo=mysql&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6-F7DF1E?logo=javascript&logoColor=black)
![Chart.js](https://img.shields.io/badge/Chart.js-4-FF6384?logo=chartdotjs&logoColor=white)
![HTML5](https://img.shields.io/badge/HTML5-E34F26?logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-1572B6?logo=css3&logoColor=white)

</div>

---

## 📸 Screenshots

> Replace these placeholders with your own screenshots (see [Adding screenshots](#adding-screenshots)).

| Dashboard | Statistics |
|:---:|:---:|
| ![Dashboard](screenshots/dashboard.png) | ![Statistics](screenshots/statistics.png) |

| Transactions | Add transaction |
|:---:|:---:|
| ![Transactions](screenshots/transactions.png) | ![Add transaction](screenshots/add-transaction.png) |

---

## 📖 About the project

Personal Expense Tracker lets a user record every amount received and spent, then automatically computes the available balance and visualises where the money goes.

```
Balance = Total income − Total expenses
```

**Example:** 2 500 DH salary + 500 DH extra income − (500 DH food + 300 DH transport + 200 DH leisure) = **2 000 DH** available.

Each user has a private account and only ever sees their own data.

## ✨ Features

| | Feature | Description |
|---|---|---|
| 🔐 | **Authentication** | Registration, login and logout with hashed passwords and PHP sessions |
| 💵 | **Income management** | Add, edit, delete and browse income (salary, scholarship, family support…) |
| 🛒 | **Expense management** | Full CRUD on expenses with description, amount, category and date |
| 🧮 | **Automatic balance** | Totals and balance are recalculated by the server after every change |
| 🗂️ | **Categories** | Default categories created at sign-up, plus custom ones |
| 📊 | **Charts** | Pie chart (spending by category) and bar chart (income vs expenses over 6 months) |
| 🔎 | **Filters & search** | By text, type, category, month or date range — combinable |
| 📱 | **Responsive UI** | Works on desktop, tablet and mobile (collapsible sidebar) |

## 🛠️ Tech stack

| Layer | Technology | Role |
|---|---|---|
| Frontend | HTML5, CSS3, vanilla JavaScript | Structure, design, interactions |
| Charts | [Chart.js](https://www.chartjs.org/) | Pie and bar charts |
| Backend | PHP (PDO) | Business logic and JSON API |
| Database | MySQL / MariaDB | Users, categories, transactions |

The frontend talks to the backend through `fetch()` calls to a JSON API, so lists, filters and charts update without reloading the page.

## 🏗️ Project structure

```
personal-expense-tracker/
├── assets/
│   ├── css/            style.css · dashboard.css · responsive.css
│   ├── js/             main.js · transactions.js · charts.js · validation.js
│   └── images/
├── config/
│   └── database.php    PDO connection to MySQL
├── includes/
│   ├── header.php · sidebar.php · footer.php
│   ├── auth_check.php  protects private pages
│   └── helpers.php     CSRF, formatting, JSON helpers
├── pages/
│   ├── dashboard.php · transactions.php · add-transaction.php
│   └── categories.php · statistics.php
├── api/
│   ├── transactions.php · categories.php · statistics.php
├── auth/
│   └── login.php · register.php · logout.php
├── database/
│   └── expense_tracker.sql
├── index.php           entry point (redirects to login or dashboard)
└── README.md
```

## 🗄️ Database design

```mermaid
erDiagram
    USERS ||--o{ CATEGORIES : owns
    USERS ||--o{ TRANSACTIONS : records
    USERS ||--o{ BUDGETS : sets
    CATEGORIES ||--o{ TRANSACTIONS : classifies
    CATEGORIES ||--o{ BUDGETS : limits

    USERS {
        int id PK
        varchar name
        varchar email UK
        varchar password
    }
    CATEGORIES {
        int id PK
        int user_id FK
        varchar name
        enum type "income | expense"
    }
    TRANSACTIONS {
        int id PK
        int user_id FK
        int category_id FK
        decimal amount
        varchar description
        enum type "income | expense"
        date transaction_date
    }
    BUDGETS {
        int id PK
        int user_id FK
        int category_id FK
        decimal amount
        date budget_month
    }
```

Composite foreign keys `(category_id, user_id)` guarantee that a transaction can never reference another user's category.

## 🚀 Getting started

### Prerequisites

- PHP 7.4 or higher with the `pdo_mysql` extension
- MySQL 5.7+/8.0 or MariaDB 10.4+ (`CHECK` constraints are enforced from MySQL 8.0.16 / MariaDB 10.2)
- Apache (XAMPP, WAMP, MAMP or Laragon work out of the box)

### Installation

1. **Clone the repository** into your web server folder (`htdocs` for XAMPP, `www` for WAMP):
   ```bash
   git clone https://github.com/YOUR_USERNAME/personal-expense-tracker.git
   ```

2. **Start Apache and MySQL** from your XAMPP / WAMP control panel.

3. **Create the database**: open phpMyAdmin → *Import* → select `database/expense_tracker.sql` → *Go*.

4. **Check the connection settings** in `config/database.php`. Defaults: host `localhost`, database `expense_tracker`, user `root`, empty password. They can be overridden with the environment variables `DB_HOST`, `DB_NAME`, `DB_USER` and `DB_PASSWORD`.

5. **Open the app** at <http://localhost/personal-expense-tracker/> and create an account.

## 🔌 API reference

All endpoints return JSON, require an authenticated session, and (for non-GET requests) an `X-CSRF-Token` header.

| Endpoint | Method | Description |
|---|---|---|
| `api/transactions.php` | `GET` | List transactions with totals. Filters: `type`, `category_id`, `month` (`YYYY-MM`), `date_from`, `date_to`, `search` |
| | `POST` | Create a transaction |
| | `PUT` | Update a transaction |
| | `DELETE ?id=` | Delete a transaction |
| `api/categories.php` | `GET` | List categories with their transaction count |
| | `POST` / `PUT` / `DELETE` | Create, rename, delete (refused if the category is in use) |
| `api/statistics.php` | `GET` | Totals, breakdown by category and 6-month evolution (`month`, `type`, `months`) |

## 🔒 Security

- **SQL injection**: every query uses PDO prepared statements (emulation disabled).
- **Passwords**: stored with `password_hash()` and checked with `password_verify()`.
- **Session fixation**: session ID regenerated on login and registration.
- **CSRF**: token required on all forms and on every state-changing API call.
- **XSS**: all output is escaped (`htmlspecialchars` in PHP, escaping helper in JavaScript).
- **Data isolation**: every query is scoped to the logged-in `user_id`; category ownership is verified server-side.
- **Input validation**: validated on the client for comfort and always again on the server.

## 🗺️ Roadmap

- [ ] Monthly budgets per category (the `budgets` table is already in the schema)
- [ ] Export transactions to CSV / PDF
- [ ] Pagination of the transaction history
- [ ] Dark mode
- [ ] Recurring transactions

## 📷 Adding screenshots

1. Create a `screenshots/` folder at the root of the repository.
2. Save your captures as `dashboard.png`, `statistics.png`, `transactions.png` and `add-transaction.png`.
3. Commit and push — the images at the top of this README will appear automatically.

## 👩‍💻 Author

Asma Badreddine

- GitHub: https://github.com/asma-111
- Portfolio:  https://asma-111.github.io/asma_portfolio/


---

<div align="center">

⭐ If you find this project useful, feel free to give it a star!

</div>
