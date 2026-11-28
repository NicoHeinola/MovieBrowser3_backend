---
paths:
  - 'app/**/Website/**'
  - 'app/Http/Controllers/Website*Controller.php'
  - 'tests/Feature/Website*ApiTest.php'
---

# Websites

- Every route is admin-only. Website tags are tags of type `website`.
- Websites take `tag_ids`: omitted on PATCH keeps them, an array syncs them. They nest `tags: [{id, name}]`. `is_favorite` marks the websites the admin dashboard lists.
- Filters: `filter[is_favorite]=1`, `filter[search]` (every word in title, url, description or a tag name, ignoring case), `filter[tags.name]`, `filter[tags.id]` (all listed, `withTags`) and `filter[exclude_tags]` (none listed, `withoutTags`).
