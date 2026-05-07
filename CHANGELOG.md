# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-05-04

### Added

#### Core Framework
- **Kernel**: Application bootstrap system with service container integration
- **Container**: PSR-11 compliant Dependency Injection Container with auto-wiring
- **Router**: Advanced HTTP routing with middleware support, route groups, and parameter extraction
- **Request**: Full HTTP request abstraction (headers, input, method, URI)
- **Response**: HTTP response builder with JSON support and header management
- **Route Caching**: Production-ready route compilation and caching

#### Database Layer
- **Connection**: Secure PDO connection manager with transaction support
- **QueryBuilder**: Fluent query builder with SELECT, INSERT, UPDATE, DELETE, JOIN, GROUP BY, pagination

#### ORM System
- **Model**: Active Record pattern implementation
- **Relationships**: hasMany, belongsTo, manyToMany with pivot table support
- **CRUD**: Full Create, Read, Update, Delete operations
- **Pagination**: Built-in paginate() method
- **Cache Integration**: Automatic model caching with invalidation

#### Authentication & Security
- **Auth**: Complete authentication system (register, login, logout, session management)
- **Permission**: Role-Based Access Control (RBAC) with dynamic permissions
- **AuthMiddleware**: Route protection for authenticated users
- **CsrfMiddleware**: Cross-Site Request Forgery protection
- **ThrottleMiddleware**: Rate limiting for brute-force prevention

#### Caching
- **Cache**: Dual-driver caching (file-based + in-memory)
- **TTL Support**: Time-to-live expiration for cached items
- **Remember Pattern**: Cache-aside strategy with callback support

#### Event System
- **EventDispatcher**: Priority-based event system for decoupled communication

#### Ecommerce Modules
- **ProductController**: Full product CRUD with search and filtering
- **CartController**: Shopping cart management (add, update, remove, clear)
- **OrderController**: Order lifecycle management with status tracking
- **AuthController**: User registration, login, logout, profile

#### Services
- **ProductService**: Product business logic with caching
- **CartService**: Cart operations with stock validation
- **OrderService**: Transaction-safe order creation with stock management

#### Models
- **User**: User model with role support
- **Product**: Product model with pricing and stock
- **Category**: Hierarchical category model
- **Order**: Order model with status management
- **OrderItem**: Order line items with price snapshot
- **Cart**: Shopping cart item model

#### Infrastructure
- **Database Schema**: Complete MySQL schema with indexes and foreign keys
- **API Routes**: RESTful API route definitions
- **Configuration**: Environment-based app and database configuration

### Security
- PDO prepared statements (SQL injection prevention)
- Argon2ID password hashing
- Session fixation protection
- CSRF token validation
- Rate limiting
- Input sanitization (XSS prevention)
- Secure cookie flags (HttpOnly, Secure, SameSite)
- Role-based permission enforcement
