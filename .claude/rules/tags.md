---
paths:
  - 'app/**/Tag/**'
  - 'app/Enums/TagType.php'
  - 'app/Http/Controllers/TagController.php'
  - 'tests/Feature/TagApiTest.php'
---

# Tags

- One `tags` table for every tagged model, attached through the `taggables` morph pivot. `TagType` lists the types: its value is the tag's `type` and the model's morph alias (`Relation::morphMap`, not enforced, because Sanctum's tokens store full class names).
- Each type has its own names: unique per `type` ignoring case (`UniqueIgnoringCase` with `where`, plus a `(type, lower(name))` unique index). A tag never changes type.
- `/tags` is admin-only: `filter[type]`, `filter[search]`, `filter[name]`, and `taggables_count` on every tag.
- A model gets tags with the `HasTags` trait and a `TagType` case (`tests/Unit/ArchitectureTest.php` checks both). Requests check tag ids with `Rule::exists('tags', 'id')->where('type', …)`, so a website can't get a link tag. A link takes exactly one (`size:1`).
- `taggables` has no foreign key to the tagged model. Every action that deletes tagged models, also through a cascade (shows, entries, links), runs `DeleteOrphanTaggablesAction` afterwards. A tag delete removes its rows through the `tag_id` foreign key.
