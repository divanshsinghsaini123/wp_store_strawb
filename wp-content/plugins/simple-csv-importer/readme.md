# Simple CSV Importer

**Contributors:** apsaraaruna
**Donate link:** https://profiles.wordpress.org/apsaraaruna/
**Tags:** custom posts, importer, csv, acf, cfs, scf
**Requires at least:** 5.4
**Requires PHP:** 7.4
**Tested up to:** 6.7
**Stable tag:** 1.0.2
**License:** GPLv2 or later
**License URI:** http://www.gnu.org/licenses/gpl-2.0.html

Alternative CSV Importer plugin. Simple and powerful, best for geeks.

## Description

Alternative CSV Importer plugin. Simple and powerful, best for geeks.

- Category support
- Tag support
- Custom field support
- [Smart Custom Fields](https://wordpress.org/plugins/smart-custom-fields/) support
- [Custom Field Suite](http://customfieldsuite.com/) support
- [Advanced Custom Fields](http://www.advancedcustomfields.com/) support
- Custom Taxonomy support
- Custom Post Type support
- Filter hook for dry-run-testing
- Filter hooks for customize csv data before importing to database
- Action hook for update post data after importing to database

You can get example CSV files in the `/wp-content/plugins/simple-csv-importer/sample` directory.

### Available column names and values

- `ID` or `post_id`: (int) post id. This value is not required. If the post ID already exists in your blog, the importer will update that post's data. If the ID does not exist, the importer will try to create a new post with the suggested ID.
- `post_author`: (login or ID) The user name or user ID number of the author.
- `post_date`: (string) The time of the publish date.
- `post_content`: (string) The full text of the post.
- `post_title`: (string) The title of the post.
- `post_excerpt`: (string) For all your post excerpt needs.
- `post_status`: (`draft`, `publish`, `pending`, `future`, `private`, or a custom registered status) The status of the post. `draft` is the default.
- `post_password`: (string) The password to protect the post. Limited to 20 characters.
- `post_name`: (string) The slug of the post.
- `post_parent`: (int) The post parent id. Used for pages or hierarchical post types.
- `menu_order`: (int)
- `post_type`: (`post`, `page`, or any other post type name) *(required)* The post type slug, not the label.
- `post_thumbnail`: (string) The URI or path of the post thumbnail, e.g. `http://example.com/example.jpg` or `/path/to/example.jpg`.
- `post_category`: (string, comma separated) Slugs of post categories.
- `post_tags`: (string, comma separated) Names of post tags.
- `tax_{taxonomy}`: (string, comma separated) Any field prefixed with `tax_` is used as a custom taxonomy. The taxonomy must already exist. Entries are names or slugs of terms.
- `{custom_field_key}`: (string) Any other column label is imported as a custom field.
- `cfs_{field_name}`: (string) To import data into a field set by Custom Field Suite, prefix the column header name with `cfs_`.
- `scf_{field_name}`: (string) To import data into a field set by Smart Custom Fields, prefix the column header name with `scf_`.
- `comment_status`: (`closed` or `open`) Defaults to the `default_comment_status` option, or `closed`.

> **Note:** Empty cells in the csv file mean "keep it", not "delete it".
> **Note:** To set the page template of a page, use the custom field key `_wp_page_template`.
> **Note:** If providing a `post_status` of `future`, you must specify `post_date` so WordPress knows when to publish the post.
> **Note:** If the `post_type` value is `attachment`, you can use the `post_thumbnail` field to define the media URL or path.

### Advanced Custom Fields plugin integration

If an Advanced Custom Fields field key exists, the importer will try to use [`update_field`](http://www.advancedcustomfields.com/resources/functions/update_field/) instead of the built-in `add_post_meta` function.
See [Finding the field key](http://www.advancedcustomfields.com/resources/functions/update_field/#finding-the%20field%20key) for how to find it.

## Installation

1. Upload all files to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Go to the Import page under the Tools menu.
4. Click the CSV link, read the notification, then upload and import.

## Frequently Asked Questions

**Should I fill in all columns of post data?**

No. Only the columns you want to update.

**Can I update existing post data?**

Yes. Use the `ID` field to specify the existing post.

**Can I insert a post with a specific post id?**

Yes. Use the `ID` field to specify the new post ID.

**Can I import custom fields / custom taxonomies of the post?**

Yes. You can use column names matching the `wp_posts` table, but if a column name doesn't match, it creates a custom field (post meta) instead. Importing a custom taxonomy is a bit more involved: `tax_{taxonomy}` means `tax_` is the prefix and `{taxonomy}` is the name of the custom taxonomy (not the label).

Example:

**csv file**
```
"post_title","singer","genre","released_date"
"Shape of You","Ed Sheeran","Pop","06-01-2017"
```

**imported post data**
```
Post Title: Shape of You
Custom field "singer": Ed Sheeran
Custom field "genre": Pop
Custom taxonomy "released_date": 06-01-2017
```

**Why should I quote text cells when I save the csv file?**

Because PHP cannot read multibyte text cells correctly in some cases.

> Locale setting is taken into account by this function. If LANG is e.g. `en_US.UTF-8`, files in one-byte encoding are read incorrectly by this function.

**Can I insert multiple values into CFS or ACF fields like Select or Checkbox?**

Yes. Create an additional plugin and use the `simple_csv_importer_save_meta` filter to build array data.

## Screenshots

_None yet._

## Changelog

### 1.0.2
- Fix: Fatal error on every CSV import caused by a class name mismatch (code referenced `RS_CSV_Helper` / `RSCSV_Import_Post_Helper`, which don't exist; the actual classes are `Simple_CSV_Helper` / `SCSV_Import_Post_Helper`).
- Fix: Removed premature/duplicate `load_plugin_textdomain()` calls to avoid the "translation loaded too early" notice introduced in WordPress 6.7. Translations for this plugin are loaded automatically by WordPress.org based on the Text Domain header, so no manual call is needed.
- Added `Requires PHP` header field.

### 1.0.0
- Fresh copy

## Upgrade Notice

### 1.0.2
Fixes a fatal error that broke CSV import entirely. Update is strongly recommended.

### 1.0.0
Almost not updating plugin and making with suitable for nowaday.
