# Advanced Licenses Manager

**English** · [Türkçe](README_TR.md)

> Assign different Creative Commons licenses and copyright holders to different publication years or issues in OJS — one at a time or all at once.

![OJS](https://img.shields.io/badge/OJS-3.3%20%7C%203.4%20%7C%203.5-brightgreen)
![License](https://img.shields.io/badge/license-GPL%20v3-orange)

OJS lets you set only one license and copyright policy for the whole journal, and its **Reset Article Permissions** tool applies that single setting to **every** article at once. But journals change their license or copyright policy over time — and **Advanced Licenses Manager** lets you set them **year by year, or even issue by issue**.

## When you need it
- Your journal used **different licenses or copyright holders in different years**, and you want each year to reflect what was actually agreed at the time.
- The **same year** had **different issues** under different licenses (e.g. a special issue).
- You **imported back issues** (older volumes) into OJS and they arrived without the correct license or copyright information.
- Some published articles have **wrong or missing** license / copyright data that you need to correct or **remove**.
- You want to fix **one row at a time**, or update **several at once** with a single click.

## What it does
- Adds a table to **Tools → Permissions** — list **by year** (all issues of a year) or **by issue** (a single issue).
- Used by the same people who can open **Tools → Permissions**: journal managers on OJS 3.3; journal managers and site administrators on OJS 3.4 and 3.5.
- For each row choose a **license** — a **Creative Commons** option, **your own custom URL**, or **Clear** to remove it — and a **copyright holder** — Author, Journal, a custom statement, or **Clear**.
- Apply **a single row**, or use **Apply All** to update every changed row at once. Rows left on *"(no change)"* are not touched.
- Sets each article's **copyright year** to the year of its issue automatically.
- Writes the updates in **all of your journal's languages** and in each article's own language, so the correct text appears whichever language a reader is viewing and in the article's metadata.
- Available in **English and Turkish**. In other interface languages, and for any text a translation is missing, the English text is shown.

## Versions and requirements
Works with **OJS 3.3, 3.4 and 3.5**. Download the package that matches your OJS version:

| OJS | Plugin version | Package | PHP |
|-----|----------------|---------|-----|
| 3.3.x | 1.2.2.0 | `advancedLicensesManager-ojs3.3-1.2.2.0.tar.gz` | 7.4 – 8.1 |
| 3.4.x and 3.5.x | 2.0.1.0 | `advancedLicensesManager-ojs3.4-3.5-2.0.1.0.tar.gz` | as required by OJS (3.4: 8.0+, 3.5: 8.2+) |

The plugin works with any database your OJS version supports.

## Installation
**A — Plugin gallery** (site administrator)
1. *Settings → Website → Plugins → Upload A New Plugin*.
2. Upload the package for your OJS version, then enable **Advanced Licenses Manager**.

**B — Manual**
1. Extract the package and copy the `advancedLicensesManager` folder into `plugins/generic/`.
2. *Settings → Website → Plugins* → enable **Advanced Licenses Manager**.

A package for the wrong OJS version does nothing and does not affect the site; it is listed as *Advanced Licenses Manager (wrong package)*. On OJS 3.3, delete it and upload the 3.3 package. On OJS 3.4 or 3.5, use **Upgrade** on it and upload the 3.4–3.5 package. This is also what you see after upgrading OJS from 3.3 to 3.4 or 3.5 with the plugin installed.

## Usage
1. Open **Tools → Permissions**.
2. Choose **By year** or **By issue**, then pick a license and/or copyright holder for a row.
3. Click **Apply** for that row, or **Apply All** for every row you changed.

> ⚠️ Do **not** click the global **Reset Article Permissions** afterwards — it overwrites these per-year / per-issue values with the journal's default.

## Screenshots
*OJS 3.5 — listing by year:*

![By year — OJS 3.5](screenshots/ALM-ojs3.5-en-year.png)

*OJS 3.5 — listing by issue (the same year can have a different license per issue):*

![By issue — OJS 3.5](screenshots/ALM-ojs3.5-en-issue.png)

*OJS 3.3:*

![Advanced Licenses Manager — OJS 3.3](screenshots/ALMplugin2.png)

## License
GNU General Public License v3 (or later) — same as OJS. See [LICENSE](LICENSE).

## Changelog
See [CHANGELOG.md](CHANGELOG.md).
