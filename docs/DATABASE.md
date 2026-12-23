# Database design

Engine: InnoDB, charset `utf8mb4`. 20 tables. The full definition is in [`database/schema.sql`](../database/schema.sql).

## Entity relationships

```mermaid
erDiagram
    roles ||--o{ users : "has"
    users ||--o{ issues : "borrows"
    users ||--o{ reservations : "reserves"
    users ||--o{ borrow_requests : "requests"
    users ||--o{ favourites : "saves"
    users ||--o{ notifications : "receives"
    categories ||--o{ books : "groups"
    books ||--|{ book_copies : "has physical copies"
    book_copies ||--o{ issues : "is loaned in"
    books ||--o{ reservations : "is reserved"
    books ||--o{ borrow_requests : "is requested"
    books ||--o{ favourites : "is saved"
```

## Tables

| Table | Purpose |
|---|---|
| `roles`, `users` | Accounts and roles (`admin`, `librarian`, `student`, `faculty`); passwords stored with `password_hash()` |
| `registration_requests` | Self-registration queue awaiting admin approval |
| `categories`, `books` | Catalogue records (title, author, ISBN, tags) |
| `book_copies` | **Inventory:** one row per physical copy, with a unique `accession_no`, shelf and `status` (`available`, `issued`, `reserved`, `lost`, `damaged`) |
| `issues` | **Loans:** issue/due/return dates, `fine_amount`, `renewal_count`, `status` (`issued`, `returned`) |
| `reservations`, `borrow_requests`, `book_requests` | Student requests: reserve a book, ask to borrow it, suggest a new title |
| `favourites` | Saved books (unique per user and book) |
| `notifications`, `announcements` | Per-user alerts and library-wide announcements |
| `contact_messages`, `feedback_messages` | Messages sent to the library staff |
| `digital_resources` | Metadata for uploaded study material (the files live in `uploads/resources/`) |
| `chatbot_history` | Conversation log for the assistant |
| `login_attempts` | Failed logins (username + IP + time) used for brute-force throttling; rows older than a day are purged automatically |
| `settings` | Single row (`id = 1`): `fine_per_day`, `borrow_limit_student`, `borrow_limit_faculty`, `default_loan_days` |
| `user_preferences` | Theme and dashboard preferences per user |

## Issue and return flow

```text
ISSUE   BEGIN
        count active loans for the student  ->  reject if >= borrow limit
        copy must have status = 'available' ->  reject otherwise
        INSERT issues (status 'issued'); UPDATE book_copies SET status = 'issued'
        INSERT notifications
        COMMIT

RETURN  BEGIN
        fine = max(0, days past due_date) * settings.fine_per_day
        UPDATE issues SET return_date, fine_amount, status = 'returned'
        UPDATE book_copies SET status = 'available'
        INSERT notifications
        COMMIT
```

## Resetting the database

`schema.sql` drops and recreates every table, so re-running it **erases all data**. Re-import `seed.sql` afterwards for demo data.
