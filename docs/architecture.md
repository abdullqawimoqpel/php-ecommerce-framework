# System Architecture

## High-Level Architecture Diagram

```mermaid
graph TB
    subgraph Client["🌐 Client Layer"]
        Browser["Browser / Mobile App"]
        Postman["API Client (Postman)"]
    end

    subgraph Entry["⚡ Entry Point"]
        Index["public/index.php"]
    end

    subgraph Core["🧠 Framework Core"]
        Kernel["Kernel<br/>(Bootstrap & Orchestrator)"]
        Container["DI Container<br/>(PSR-11)"]
        Router["Router<br/>(Route Matching & Dispatch)"]
        Request["Request<br/>(HTTP Abstraction)"]
        Response["Response<br/>(HTTP Response)"]
    end

    subgraph Middleware["🔒 Middleware Pipeline"]
        Auth_MW["AuthMiddleware"]
        CSRF_MW["CsrfMiddleware"]
        Throttle_MW["ThrottleMiddleware"]
    end

    subgraph Controllers["🎮 Controllers"]
        AuthCtrl["AuthController"]
        ProductCtrl["ProductController"]
        CartCtrl["CartController"]
        OrderCtrl["OrderController"]
    end

    subgraph Services["⚙️ Service Layer"]
        ProductSvc["ProductService"]
        CartSvc["CartService"]
        OrderSvc["OrderService"]
    end

    subgraph Models["📦 Models (ORM)"]
        UserModel["User"]
        ProductModel["Product"]
        OrderModel["Order"]
        CartModel["Cart"]
        CategoryModel["Category"]
    end

    subgraph Infrastructure["🏗️ Infrastructure"]
        DB["Database<br/>(Connection + QueryBuilder)"]
        Cache["Cache<br/>(File + Memory)"]
        Events["EventDispatcher"]
        AuthCore["Auth + Permission<br/>(RBAC)"]
    end

    subgraph Storage["💾 Storage"]
        MySQL["MySQL Database"]
        FileCache["File Cache"]
    end

    Browser --> Index
    Postman --> Index
    Index --> Kernel
    Kernel --> Container
    Kernel --> Router
    Router --> Request
    Router --> Middleware
    Auth_MW --> CSRF_MW
    CSRF_MW --> Throttle_MW
    Throttle_MW --> Controllers
    AuthCtrl --> AuthCore
    ProductCtrl --> ProductSvc
    CartCtrl --> CartSvc
    OrderCtrl --> OrderSvc
    ProductSvc --> ProductModel
    CartSvc --> CartModel
    OrderSvc --> OrderModel
    OrderSvc --> Events
    Models --> DB
    DB --> MySQL
    Cache --> FileCache
    ProductSvc --> Cache
    Controllers --> Response
```

## Request Lifecycle

```mermaid
sequenceDiagram
    participant C as Client
    participant K as Kernel
    participant R as Router
    participant MW as Middleware
    participant Ctrl as Controller
    participant Svc as Service
    participant DB as Database
    participant Cache as Cache

    C->>K: HTTP Request
    K->>K: Bootstrap (DI Container)
    K->>R: Dispatch Request
    R->>R: Match Route
    R->>MW: Execute Middleware Pipeline
    MW->>MW: Auth Check
    MW->>MW: CSRF Validation
    MW->>MW: Rate Limit Check
    MW->>Ctrl: Pass Request
    Ctrl->>Ctrl: Validate Input
    Ctrl->>Svc: Delegate Business Logic
    Svc->>Cache: Check Cache
    alt Cache Hit
        Cache-->>Svc: Return Cached Data
    else Cache Miss
        Svc->>DB: Query Database
        DB-->>Svc: Return Results
        Svc->>Cache: Store in Cache
    end
    Svc-->>Ctrl: Return Data
    Ctrl-->>K: Response
    K-->>C: HTTP Response (JSON)
```

## Database Schema (ER Diagram)

```mermaid
erDiagram
    USERS {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
        enum role
        timestamp created_at
    }
    
    CATEGORIES {
        bigint id PK
        varchar name
        varchar slug UK
        bigint parent_id FK
        boolean is_active
    }
    
    PRODUCTS {
        bigint id PK
        varchar name
        varchar slug UK
        decimal price
        decimal sale_price
        int stock
        varchar sku UK
        bigint category_id FK
        boolean is_active
    }
    
    CART_ITEMS {
        bigint id PK
        bigint user_id FK
        bigint product_id FK
        int quantity
    }
    
    ORDERS {
        bigint id PK
        bigint user_id FK
        enum status
        decimal total_amount
        text shipping_address
        varchar payment_method
        enum payment_status
    }
    
    ORDER_ITEMS {
        bigint id PK
        bigint order_id FK
        bigint product_id FK
        varchar product_name
        int quantity
        decimal unit_price
        decimal total_price
    }
    
    ROLE_PERMISSIONS {
        bigint id PK
        varchar role
        varchar permission
    }

    USERS ||--o{ ORDERS : "places"
    USERS ||--o{ CART_ITEMS : "has"
    PRODUCTS ||--o{ CART_ITEMS : "in"
    PRODUCTS ||--o{ ORDER_ITEMS : "ordered"
    ORDERS ||--o{ ORDER_ITEMS : "contains"
    CATEGORIES ||--o{ PRODUCTS : "has"
    CATEGORIES ||--o{ CATEGORIES : "parent"
```

## Module Dependency Graph

```mermaid
graph LR
    subgraph Core
        Kernel --> Container
        Kernel --> Router
        Kernel --> Request
        Kernel --> Response
        Router --> Route
        Router --> MiddlewareInterface
    end

    subgraph Database
        Connection --> PDO
        QueryBuilder --> Connection
    end

    subgraph ORM
        Model --> QueryBuilder
        Model --> Cache
    end

    subgraph Auth
        AuthModule["Auth"] --> Connection
        Permission --> Connection
    end

    subgraph Application
        Controllers --> Services
        Services --> Models
        Services --> Cache
        Services --> Events
        Models --> ORM_Model["Model (ORM)"]
    end
```

## Security Architecture

```mermaid
graph TB
    subgraph "Security Layers"
        L1["Layer 1: Rate Limiting<br/>(ThrottleMiddleware)"]
        L2["Layer 2: CSRF Protection<br/>(CsrfMiddleware)"]
        L3["Layer 3: Authentication<br/>(AuthMiddleware)"]
        L4["Layer 4: Authorization<br/>(Permission RBAC)"]
        L5["Layer 5: Input Validation<br/>(BaseController)"]
        L6["Layer 6: SQL Injection Prevention<br/>(Prepared Statements)"]
        L7["Layer 7: Output Escaping<br/>(htmlspecialchars)"]
    end

    L1 --> L2 --> L3 --> L4 --> L5 --> L6 --> L7

    style L1 fill:#ff6b6b
    style L2 fill:#ffa06b
    style L3 fill:#ffd06b
    style L4 fill:#a8e06b
    style L5 fill:#6be0ce
    style L6 fill:#6b9fe0
    style L7 fill:#a06be0
```
