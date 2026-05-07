<p align="center">
  <h1 align="center">📦 PHP Ecommerce Backend Framework</h1>
  <p align="center">
    A production-grade, mini Laravel-like PHP backend framework for scalable ecommerce systems.
  </p>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.0+-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8+">
  <img src="https://img.shields.io/badge/Architecture-Clean-00C853?style=for-the-badge" alt="Clean Architecture">
  <img src="https://img.shields.io/badge/Pattern-MVC-2196F3?style=for-the-badge" alt="MVC">
  <img src="https://img.shields.io/badge/ORM-Active_Record-FF6F00?style=for-the-badge" alt="Active Record">
  <img src="https://img.shields.io/badge/Security-Hardened-D32F2F?style=for-the-badge&logo=shield&logoColor=white" alt="Security">
  <img src="https://img.shields.io/badge/API-RESTful-009688?style=for-the-badge" alt="REST API">
  <img src="https://img.shields.io/badge/License-MIT-yellow?style=for-the-badge" alt="MIT License">
</p>

---

## 🧠 Architecture Overview

This framework follows a **modular layered architecture** inspired by modern backend frameworks like Laravel and Symfony. Built using **Clean Architecture**, **SOLID Principles**, and **PHP 8+ Standards**.

> **Design Philosophy:** Every module is designed to be independent, testable, and replaceable. The framework promotes loose coupling through Dependency Injection and event-driven communication.

```
┌─────────────────────────────────────────────────────────────┐
│                      CLIENT (Browser/API)                     │
└─────────────────────────┬───────────────────────────────────┘
                          │
┌─────────────────────────▼───────────────────────────────────┐
│                    public/index.php                           │
└─────────────────────────┬───────────────────────────────────┘
                          │
┌─────────────────────────▼───────────────────────────────────┐
│                   KERNEL (Bootstrap)                          │
│              ┌──────────┼──────────┐                         │
│              │          │          │                          │
│         Container    Router    Error Handler                  │
└──────────────┬──────────┬──────────┬────────────────────────┘
               │          │          │
┌──────────────▼──────────▼──────────▼────────────────────────┐
│              MIDDLEWARE PIPELINE                              │
│     [Throttle] → [CSRF] → [Auth] → [Custom...]              │
└─────────────────────────┬───────────────────────────────────┘
                          │
┌─────────────────────────▼───────────────────────────────────┐
│                    CONTROLLERS                                │
│         Auth │ Product │ Cart │ Order                         │
└─────────────────────────┬───────────────────────────────────┘
                          │
┌─────────────────────────▼───────────────────────────────────┐
│                   SERVICE LAYER                               │
│      ProductService │ CartService │ OrderService              │
└─────────────────────────┬───────────────────────────────────┘
                          │
┌─────────────────────────▼───────────────────────────────────┐
│                   MODELS (ORM)                                │
│    User │ Product │ Order │ Cart │ Category                   │
└─────────────────────────┬───────────────────────────────────┘
                          │
┌─────────────────────────▼───────────────────────────────────┐
│              INFRASTRUCTURE                                   │
│     Database │ Cache │ Events │ Auth/Permission               │
└─────────────────────────┬───────────────────────────────────┘
                          │
┌─────────────────────────▼───────────────────────────────────┐
│                   MySQL / File Cache                          │
└─────────────────────────────────────────────────────────────┘
```

> 📐 **Full architecture diagrams available at:** [`docs/architecture.md`](docs/architecture.md)

---

## 🏗️ Project Structure

```
php-framework/
├── core/                          # Framework Core System
│   ├── Kernel.php                 # Application bootstrap & orchestrator
│   ├── Container.php              # PSR-11 Dependency Injection Container
│   ├── Request.php                # HTTP Request abstraction
│   ├── Response.php               # HTTP Response builder
│   ├── Routing/                   # Routing engine
│   │   ├── Router.php             # Route matching & dispatch
│   │   ├── Route.php              # Route definition
│   │   └── RouteCache.php         # Production route caching
│   ├── Database/                  # Database layer
│   │   ├── Connection.php         # PDO connection manager
│   │   └── QueryBuilder.php       # Fluent query builder
│   ├── ORM/                       # Object-Relational Mapping
│   │   └── Model.php              # Active Record with relationships
│   ├── Cache/                     # Caching system
│   │   └── Cache.php              # File + memory dual-driver cache
│   ├── Events/                    # Event system
│   │   └── EventDispatcher.php    # Priority-based event dispatcher
│   ├── Auth/                      # Authentication & Authorization
│   │   ├── Auth.php               # Login, register, sessions
│   │   └── Permission.php         # RBAC permission system
│   └── Exceptions/                # Framework exceptions
├── layers/                        # Application Layer
│   ├── Controllers/               # HTTP Controllers
│   ├── Services/                  # Business Logic
│   ├── Models/                    # Domain Models
│   └── Middleware/                # Request Pipeline
├── config/                        # Configuration
├── database/                      # Schema & Migrations
├── routes/                        # Route Definitions
├── docs/                          # Documentation & Diagrams
├── public/                        # Web Entry Point
└── storage/                       # Cache & Logs
```

---

## ⚙️ Core Features

| Module | Description | Key Capabilities |
|--------|-------------|-----------------|
| **Kernel** | Application orchestrator | Bootstrap, DI, error handling |
| **Container** | Dependency Injection | PSR-11, auto-wiring, singletons |
| **Router** | HTTP routing | Middleware, groups, parameters, caching |
| **QueryBuilder** | SQL abstraction | Fluent API, JOIN, GROUP BY, pagination |
| **ORM** | Active Record | Relationships, CRUD, caching |
| **Cache** | Dual-driver cache | File + memory, TTL, remember pattern |
| **Events** | Event dispatcher | Priority listeners, propagation control |
| **Auth** | Authentication | Argon2ID, session security, roles |
| **Permission** | Authorization | RBAC, dynamic permissions, gates |

---

## 🛒 Ecommerce Features

| Feature | Description |
|---------|-------------|
| **Product Catalog** | CRUD, search, filtering, pagination, categories |
| **Shopping Cart** | Add/remove/update items, stock validation |
| **Order System** | Transaction-safe creation, status tracking |
| **Stock Management** | Auto-reduce on order, restore on cancel |
| **User Roles** | Admin, Manager, Customer with RBAC |

---

## 🔌 API Endpoints

### Authentication
| Method | Endpoint | Description | Auth |
|--------|----------|-------------|------|
| POST | `/api/auth/register` | Register new user | ❌ |
| POST | `/api/auth/login` | Login | ❌ |
| POST | `/api/auth/logout` | Logout | ✅ |
| GET | `/api/auth/profile` | Get profile | ✅ |

### Products
| Method | Endpoint | Description | Auth |
|--------|----------|-------------|------|
| GET | `/api/products` | List products | ❌ |
| GET | `/api/products/{id}` | Show product | ❌ |
| POST | `/api/admin/products` | Create product | ✅ Admin |
| PUT | `/api/admin/products/{id}` | Update product | ✅ Admin |
| DELETE | `/api/admin/products/{id}` | Delete product | ✅ Admin |

### Cart
| Method | Endpoint | Description | Auth |
|--------|----------|-------------|------|
| GET | `/api/cart` | View cart | ✅ |
| POST | `/api/cart/add` | Add to cart | ✅ |
| PUT | `/api/cart/update` | Update quantity | ✅ |
| DELETE | `/api/cart/remove` | Remove item | ✅ |
| DELETE | `/api/cart/clear` | Clear cart | ✅ |

### Orders
| Method | Endpoint | Description | Auth |
|--------|----------|-------------|------|
| GET | `/api/orders` | List orders | ✅ |
| GET | `/api/orders/{id}` | Show order | ✅ |
| POST | `/api/orders` | Place order | ✅ |
| POST | `/api/orders/{id}/cancel` | Cancel order | ✅ |
| PUT | `/api/admin/orders/{id}/status` | Update status | ✅ Admin |

> 📬 **Postman Collection available at:** [`docs/postman_collection.json`](docs/postman_collection.json)

---

## 🔐 Security Architecture

This framework implements **7 layers of security**:

| Layer | Protection | Implementation |
|-------|-----------|----------------|
| 1 | Rate Limiting | ThrottleMiddleware (60 req/min) |
| 2 | CSRF Protection | CsrfMiddleware (token validation) |
| 3 | Authentication | Session-based with regeneration |
| 4 | Authorization | RBAC Permission system |
| 5 | Input Validation | BaseController validator |
| 6 | SQL Injection | PDO prepared statements |
| 7 | XSS Prevention | htmlspecialchars output escaping |

**Additional Security Measures:**
- Argon2ID password hashing (memory-hard)
- Secure cookie flags (HttpOnly, Secure, SameSite=Strict)
- Session fixation protection (regeneration on login)
- Least privilege database access principle

---

## ⚡ Performance Optimizations

| Optimization | Description |
|-------------|-------------|
| Route Caching | Compiled routes for production |
| Query Builder | Efficient parameterized SQL |
| Model Caching | Automatic cache with invalidation |
| Batch Operations | Multi-row INSERT support |
| Lazy Loading | On-demand service instantiation |
| Cache-Aside | `remember()` pattern for expensive queries |
| Pagination | Efficient LIMIT/OFFSET for large datasets |

---

## 🚀 Quick Start

```bash
# Clone the repository
git clone https://github.com/abdullqawimoqpel/php-ecommerce-framework.git
cd php-ecommerce-framework

# Configure environment
cp .env.example .env
# Edit .env with your database credentials

# Install dependencies
composer install

# Setup database
mysql -u root -p < database/schema.sql

# Start development server
php -S localhost:8000 -t public/
```

---

## 📦 Requirements

| Requirement | Version |
|-------------|---------|
| PHP | 8.0+ |
| MySQL | 8.0+ / MariaDB 10.5+ |
| PDO Extension | Required |
| Composer | 2.0+ |

---

## 🤝 Contributing

Contributions are welcome! Please read our [Contributing Guide](CONTRIBUTING.md) for details on our code of conduct, commit conventions, and the process for submitting pull requests.

---

## 📋 Changelog

See [CHANGELOG.md](CHANGELOG.md) for a detailed history of changes.

---

## 📄 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

---

<p align="center">
  <b>Built with ❤️ using Clean Architecture & SOLID Principles</b>
</p>
