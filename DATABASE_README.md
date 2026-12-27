# Card Database Setup

This setup creates a MySQL database to store card information from the cards folder.

## Database Structure

- **Table Name:** cards
- **Columns:**
  - `id` - Auto-incrementing primary key
  - `card_id` - Unique card identifier (extracted from filename)
  - `date` - Date when card was added (today: 2026-05-18)
  - `obtainable` - Boolean flag indicating if card is obtainable (default: TRUE)

## Setup Instructions

### Step 1: Create the Database
Run the SQL script to create the database and table:

```bash
mysql -u root -p < database.sql
```

Or manually execute the `database.sql` file in your MySQL client.

### Step 2: Configure Environment Variables
Copy `.env.example` to `.env` and update your credentials:

```bash
cp .env.example .env
```

Edit `.env` and update:
- `DB_HOST` - MySQL host (default: localhost)
- `DB_USER` - Your MySQL username (default: root)
- `DB_PASSWORD` - Your MySQL password
- `DB_NAME` - Database name (default: cards_db)

**Important:** `.env` is in `.gitignore` and will NOT be uploaded to git for security.

### Step 3: Run the Insertion Script
Run the PHP script to insert all cards from the cards folder:

```bash
php insert_cards.php
```

This script will:
- Scan all PNG files in the cards folder
- Extract card IDs from filenames (number before any space or #)
- Insert each card with today's date and obtainable=true
- Skip duplicate entries
- Display a summary of inserted/skipped cards

## File Naming Convention

The script expects filenames like:
- `10000.png` → card_id = 10000
- `10001 #300707.png` → card_id = 10001
- `10002.png` → card_id = 10002

The script extracts the leading number from each filename as the card_id.

## Example Usage

After setup, you can query the database:

```sql
-- Get all obtainable cards
SELECT * FROM cards WHERE obtainable = TRUE;

-- Get specific card
SELECT * FROM cards WHERE card_id = 10000;

-- Count total cards
SELECT COUNT(*) FROM cards;

-- Get cards added on a specific date
SELECT * FROM cards WHERE date = '2026-05-18';
```

## Notes

- Each card_id can only be inserted once (unique constraint)
- The date field is automatically set to today (2026-05-18)
- The obtainable field can be updated later if needed
- Duplicate inserts will be skipped with a summary
- **SECURITY:** The `.env` file contains sensitive credentials and is excluded from git. Never commit it!
- `.env.example` can be committed to show the required environment variables

## Playmat Admin

Open `edit_playmats.php` to edit playmat names and gallery dates, as well as unlock requirement messages and finder credit. Choose Discord (optional name/avatar) or provide an HTTPS X.com post link. For X.com, the admin looks up the post through the public VXTwitter API and previews the account name and avatar; save the playmat to publish those details in the gallery. The public post ID is sent to that service, so automatic detection depends on its availability. Playmat names and dates are stored in MySQL; `uploaded_at` remains the original upload timestamp. Unlock requirement and finder-credit data remains in `playmat_unlock_requirements.json`. The panel uses a local username/password; no Discord account is required. Only the server-side password hash is stored.

1. Choose an admin username and generate a password hash on the PHP server:

  ```bash
  php -r "echo password_hash('replace-this-with-your-password', PASSWORD_DEFAULT), PHP_EOL;"
  ```

2. Put the username in `ADMIN_USERNAME` and the generated hash in `ADMIN_PASSWORD_HASH` in `.env`. Keep `.env` private and never commit it.
3. Use HTTPS on the deployed site. The session cookie is HTTP-only and secure when HTTPS is active.
4. Ensure the PHP process can write `playmat_unlock_requirements.json`; the admin panel saves requirement edits to that file.
5. Add the gallery date column to an existing database before deploying this editor:

  ```sql
  ALTER TABLE playmats ADD COLUMN playmat_date DATE DEFAULT NULL;
  ```

  Existing playmats use the date portion of `uploaded_at` until a gallery date is explicitly saved. New databases created from `database.sql` already include this column.
6. Track custom display names on an existing database:

  ```sql
  ALTER TABLE playmats ADD COLUMN playmat_name_customized TINYINT(1) NOT NULL DEFAULT 0;
  ```

  A name is marked customized when it is changed in the admin editor. The gallery displays customized names as “Name Playmat”; other playmats retain the “Playmat ID” title.
  Existing rows default to not customized because earlier name edits have no history to distinguish them from imported names. To mark a previously edited name, set `playmat_name_customized` to `1` for that playmat ID.

Use the database as the source of truth for editable playmat metadata. It supports validation, prepared updates, and reliable concurrent writes without making the web server rewrite a public JSON file. Keep JSON for the small unlock-requirement dataset until that data needs concurrent editing, querying, or stronger audit/history requirements.

The panel rotates the session ID after login, limits repeated failed attempts per session, checks CSRF tokens on edits and logout, and accepts only HTTPS avatar URLs. The included `.htaccess` blocks `.env` files on Apache. For Nginx, add an equivalent deny rule or store `.env` outside the public web root.

