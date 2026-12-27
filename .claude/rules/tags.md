---
paths:
  - 'app/**/Tag/**'
  - 'app/Enums/TagType.php'
  - 'app/Http/Controllers/Tag*Controller.php'
  - 'tests/Feature/TagApiTest.php'
---

# Tags

- One `tags` table for every tagged model, attached through the `taggables` morph pivot. `TagType` lists the types: its value is the tag's `type` and the model's morph alias (`Relation::morphMap`, not enforced, because Sanctum's tokens store full class names). A type is named after the model its tags go on.
- Every tag can have an `icon`, an optional mdi icon name.
- Each type has its own names: unique per `type` ignoring case (`UniqueIgnoringCase` with `where`, plus a `(type, lower(name))` unique index). A tag never changes type.
- `TagPolicy` decides who reads `/tags`. Every signed-in user reads the `show` tags, because the show search and Home use them. Other types go on websites and links, which only an admin sees, so only an admin reads them. A list without `filter[type]=show` is admin-only too. `IndexTagRequest` checks the type first, so an unknown type gets 422. Only an admin writes tags. Filters: `filter[type]`, `filter[search]`, `filter[name]`, and `taggables_count` on every tag.
- A model gets tags with the `HasTags` trait and a `TagType` case (`tests/Unit/ArchitectureTest.php` checks both). Requests check tag ids with `Rule::exists('tags', 'id')->where('type', …)`, so a website can't get a link tag. A link takes exactly one (`size:1`).
- Every model saves its tags the same way: `tag_ids` in its own store and update requests, which replace its tags (`tags()->sync()`). It sends them back as `tags`, and its list filters by `filter[tags.id]` and `filter[exclude_tags]`.
- `taggables` has no foreign key to the tagged model. Every action that deletes tagged models, also through a cascade (shows, entries, links), runs `DeleteOrphanTaggablesAction` afterwards. A tag delete removes its rows through the `tag_id` foreign key.
- Home sections point at one show tag with `tag_id`.
- `POST /tags/{tag}/merge` (`MergeTagsAction`) gives `into_tag_id`, of the same type, everything with the tag and its Home section, and deletes the tag. Anything new that points at a tag moves there too.
