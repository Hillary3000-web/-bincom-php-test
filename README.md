# Bincom PHP Test – Delta State 2011 Election Results

**Live demo:** https://bincom-chukwuma.infinityfreeapp.com

A small PHP + MySQL app for the Bincom junior developer test. Plain PHP (mysqli, procedural), no framework, Bootstrap 5 from a CDN.

| Page | Question | What it does |
|------|----------|--------------|
| `polling_unit.php` | Q1 | Choose LGA → Ward → Polling Unit (chained combo boxes) and see every party's score |
| `lga_result.php` | Q2 | Choose an LGA from a select box and see each party's total, **summed from the polling-unit results** (`announced_lga_results` is not used) |
| `add_result.php` | Q3 | Create a new polling unit in a chosen LGA/ward and save the score of **every** party for it |

## Files

```
index.php         Home page with links to the three questions
polling_unit.php  Question 1
lga_result.php    Question 2
add_result.php    Question 3
db.php            Shared database connection (included by every page)
functions.php     Small shared helpers (escaping output, loading LGAs/wards/polling units)
header.php        Shared page top (Bootstrap + navigation)
footer.php        Shared page bottom
database.sql      The test database, ready to import
```

## Run it locally (XAMPP)

1. Install XAMPP and start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Copy this folder to `C:\xampp\htdocs\bincom`.
3. Open http://localhost/phpmyadmin, click **New**, create a database called `bincomphptest`.
4. Select the new database, open the **Import** tab, choose `database.sql` and click **Import**.
   (Command line alternative: `C:\xampp\mysql\bin\mysql -u root bincomphptest < database.sql`)
5. Open http://localhost/bincom

The default XAMPP login (`root`, no password) is already set in `db.php`. Change the four values at the top of `db.php` if yours differ.

## Security

- IDs from the URL are cast to integers with `(int)` before they are used in a query.
- Everything the user types in Question 3 is saved with prepared statements.
- All output is escaped with `htmlspecialchars()` (the `e()` helper).
- Question 3 saves the polling unit and all its results in one transaction, so a failed save stores nothing.
- After a successful save the page redirects, so refreshing does not save twice.

## Notes on the data

- `ward_id` repeats across LGAs, so a ward is identified by **LGA + ward_id** (or `ward.uniqueid`), never `ward_id` alone. `ward_id = 0` is a real ward.
- Only 18 of the 272 polling units have results, so the dropdowns label which LGAs, wards and polling units have results, and Question 1 lists them as shortcuts.
- Some polling units with results (in Warri South and Warri South West) point to wards that are missing from the `ward` table. Question 1 builds its ward list from the polling units so these can still be found (shown as "Ward 3", etc.).
- 170 rows in `polling_unit` are empty (LGA 0, ward 0, no name). They belong to no LGA, so they are ignored.
- `party_abbreviation` holds at most 4 characters, so LABOUR is stored as `LABO`, matching the existing data.
