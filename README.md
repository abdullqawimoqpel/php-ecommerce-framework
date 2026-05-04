# PHP Ecommerce Backend Framework

A production-grade, mini Laravel-like PHP backend framework designed for ecommerce systems.

## Architecture

This framework follows a multi-agent software engineering approach with:
- **Architect Design** - System architecture decisions
- **Security Review** - Vulnerability detection and mitigation
- **Performance Review** - Optimization and bottleneck detection
- **QA Review** - Code quality and production readiness

## Project Structure

```
php-framework/
├── core/
│   ├── Kernel.php              # Application bootstrap & orchestrator
│   ├── Container.php           # Dependency Injection Container (PSR-11)
│   ├── Request.php             # HTTP Request abstraction
│   ├── Response.php            # HTTP Response abstraction
│   ├── Exceptions/
│   │   ├── ContainerException.php
│   │   ├── NotFoundException.php
│   │   ├── RouteNotFoundException.php
│   │   └── MethodNotAllowedException.php
│   ├── Routing/
│   │   ├── Router.php          # HTTP Router with middleware support
│   │   ├── Route.php           # Route definition class
│   │   └── RouteCache.php      # Route caching for production
│   ├── Database/
│   │   ├── Connection.php      # PDO Connection Manager
│   │   └── QueryBuilder.php    # Fluent Query Builder
│   ├── ORM/
│   │   └── Model.php           # Active Record ORM with relationships
│   └── Cache/
│       └── Cache.php           # File-based & in-memory caching
├── layers/
│   ├── Middleware/
│   │   └── MiddlewareInterface.php
│   ├── Services/
│   ├── Controllers/
│   └── Models/
├── public/
│   └── index.php               # Application entry point
└── README.md
```

## Features

### Core Modules
- **Kernel** - Application bootstrap, service container, dependency injection
- **Router** - HTTP routing with middleware support, route groups, parameter extraction
- **Database** - PDO connection manager, fluent query builder
- **ORM** - Active Record pattern with hasMany, belongsTo, manyToMany relationships
- **Cache** - File-based and in-memory caching layer

### Code Standards
- PHP 8+
- PDO prepared statements (SQL injection prevention)
- SOLID principles
- Clean architecture
- Modular design
- Comprehensive documentation

### Security
- No SQL injection risks (prepared statements)
- Safe session handling
- Permission enforcement
- Input sanitization
- CSRF protection ready

### Performance
- N+1 query detection
- Route caching
- Query optimization
- Lazy loading support

## Requirements

- PHP 8.0+
- PDO extension
- MySQL/PostgreSQL

## License

MIT
