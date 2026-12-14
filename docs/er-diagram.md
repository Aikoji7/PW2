# Data model

```mermaid
erDiagram
    users ||--o{ orders : logs
    users ||--o{ costs : pays
    platforms ||--o{ orders : "paid by"
    cost_categories ||--o{ costs : groups

    users {
        int id PK
        varchar name
        varchar email UK
        varchar password_hash
        enum role
        tinyint is_active
        timestamp created_at
    }
    platforms {
        int id PK
        varchar name UK
        varchar bonus_label
    }
    orders {
        int id PK
        int user_id FK
        int platform_id FK
        datetime delivered_at
        smallint duration_min
        decimal distance_km
        varchar area
        decimal base_pay
        decimal bonus
        decimal tip
    }
    cost_categories {
        int id PK
        varchar name UK
    }
    costs {
        int id PK
        int user_id FK
        int category_id FK
        date spent_on
        decimal amount
        varchar note
    }
```

Deleting a courier cascades to their orders and costs. Platforms and cost categories that are in use cannot be deleted (RESTRICT).
