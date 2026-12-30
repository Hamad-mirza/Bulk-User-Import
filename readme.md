# Bulk User Import

A simple, secure WordPress plugin to bulk import users as **WooCommerce Customers** from a CSV file.

## Features

- Upload a CSV and import many users in one go
- Assigns the **Customer** role (falls back to Subscriber if WooCommerce is not active)
- Supports: `username`, `email`, `password`, `first_name`, `last_name`
- Skips users where username or email already exists (no duplicates)
- Validates emails, required fields, and file type
- Detailed per-row import log (Created / Skipped / Error with reason)
- Optional: send new-user notification email to imported users
- Downloadable sample CSV
- Saves billing/shipping first & last name for WooCommerce
- Nonce-protected form + capability check (`create_users`)

## Installation

1. Copy the folder `alltech-bulk-user-import` into `/wp-content/plugins/` on your WordPress site.
2. In the WordPress admin, go to **Plugins** and activate **ALL.TECH Bulk User Import**.
3. Go to **Users → Bulk Import (CSV)** to use it.

### Alternative: zip install

1. Zip the `alltech-bulk-user-import` folder.
2. In WP admin, go to **Plugins → Add New → Upload Plugin**, upload the zip, then activate.

## CSV Format

Header row is required. Column order does not matter. Headers are case-insensitive.

| Column       | Required | Notes                              |
|--------------|----------|------------------------------------|
| `username`   | Yes      | Must be unique                     |
| `email`      | Yes      | Must be valid & unique             |
| `password`   | Yes      | Stored as the user's login password|
| `first_name` | No       |                                    |
| `last_name`  | No       |                                    |

Example:

```csv
username,email,password,first_name,last_name
johndoe,john@example.com,StrongPass!23,John,Doe
janedoe,jane@example.com,Secret!456,Jane,Doe
```

You can download a ready-to-edit sample CSV from the plugin's admin page.

## Notes

- Only users with the `create_users` capability (Administrators by default) can access the import page.
- Large CSVs are limited by your server's `upload_max_filesize`, `post_max_size`, and `max_execution_time` settings. For very large imports (10k+ rows), consider raising these in `php.ini` or splitting the file.
- Passwords are stored hashed via WordPress core (`wp_insert_user`) — the plugin never stores plain-text passwords anywhere.

## Changelog

**1.0.0** — Initial release.

**Muhammad Hamad** — [mrhammad.com](https://mrhammad.com) · Developed at [Innovatek Solutions](https://innovateksol.com)
