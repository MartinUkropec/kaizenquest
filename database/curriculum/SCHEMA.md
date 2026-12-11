# Curriculum YAML schema

One file per phase: `phase-1.yaml`, `phase-2.yaml`, `phase-3.yaml`.
The seeder (`CurriculumSeeder`) upserts by `slug`, so editing text and re-running
`php artisan db:seed --class=CurriculumSeeder` never wipes progress, notes or proofs.
Removing an item from YAML does NOT delete it from the database.

```yaml
phase:
    slug: phase-1-ai-integrations # unique, kebab-case, never change once seeded
    title: 'AI integrácie'
    description: 'Jedna-dve vety o cieli fázy.'
    month_from: 0
    month_to: 3

modules:
    - slug: llm-fundamentals # unique across ALL files
      code: '1' # display code, e.g. "1", "13.2"
      title: 'LLM základy'
      goal: 'Jedna veta: čo budem vedieť po module.'
      milestone: false # true = completing this module is a career milestone
      definition_of_done: |
          - merateľné kritérium 1
          - merateľné kritérium 2
      resources: # ONLY official documentation, see rules
          - title: 'Anthropic – dokumentácia'
            url: 'https://docs.claude.com'
      tasks:
          - slug: llm-fundamentals-token-cost-sheet # unique across ALL files, prefix = module slug
            title: 'Krátky imperatívny názov úlohy'
            type: learn # learn | practice | project
            difficulty: 2 # 1 easy, 2 medium, 3 hard
            hours: 3 # realistic estimate, may be decimal (1.5)
            description: |
                Konkrétne zadanie s merateľným výstupom.
```

Rules:

- `project` tasks cannot be completed in the app without a proof URL (repo/commit/demo),
  so use `project` only for tasks that produce a public artifact.
- Module hours are the sum of its task hours (no separate module estimate).
