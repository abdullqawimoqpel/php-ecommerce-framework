# Contributing to PHP Ecommerce Framework

Thank you for your interest in contributing! This document provides guidelines and information for contributors.

## Development Setup

1. Fork the repository
2. Clone your fork:
   ```bash
   git clone https://github.com/your-username/php-ecommerce-framework.git
   cd php-ecommerce-framework
   ```
3. Create a feature branch:
   ```bash
   git checkout -b feature/your-feature-name
   ```
4. Make your changes
5. Commit using Conventional Commits format
6. Push and create a Pull Request

## Commit Convention

We follow [Conventional Commits](https://www.conventionalcommits.org/) specification:

```
<type>(<scope>): <description>

[optional body]
[optional footer]
```

### Types

| Type       | Description                                      |
|------------|--------------------------------------------------|
| `feat`     | A new feature                                    |
| `fix`      | A bug fix                                        |
| `docs`     | Documentation changes                            |
| `style`    | Code style changes (formatting, semicolons, etc) |
| `refactor` | Code refactoring (no feature/fix)                |
| `perf`     | Performance improvements                         |
| `test`     | Adding or updating tests                         |
| `chore`    | Maintenance tasks                                |
| `security` | Security improvements                            |

### Examples

```
feat(auth): add password reset functionality
fix(cart): resolve duplicate item issue on add
docs(readme): update API endpoints section
refactor(orm): improve query builder performance
security(auth): upgrade to Argon2ID hashing
perf(cache): implement lazy loading for models
```

## Code Standards

- **PHP 8.0+** required
- Follow **PSR-12** coding standards
- Use **type hints** and **return types** everywhere
- Apply **SOLID principles**
- Every class and method must include:
  - Purpose
  - Problem it solves
  - Internal working explanation

## Branch Strategy

```
main          → Production-ready code
develop       → Integration branch
feature/*     → New features
fix/*         → Bug fixes
security/*    → Security patches
refactor/*    → Code improvements
```

## Pull Request Process

1. Ensure your code follows the coding standards
2. Update documentation if needed
3. Add comments explaining complex logic
4. Ensure no security vulnerabilities are introduced
5. Request review from maintainers

## Security

If you discover a security vulnerability, please do NOT open a public issue. Instead, contact the maintainers directly.

## License

By contributing, you agree that your contributions will be licensed under the MIT License.
