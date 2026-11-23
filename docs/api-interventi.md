# Interventi via REST API

How to create and edit interventi (projects) on the Spira site through the
WordPress REST API. Written for a person or an AI agent doing content entry.

## Auth

Use a WordPress user ("Redattore contenuti" role is enough) and an application
password (wp-admin → Users → Profile → Application passwords). Every request
uses HTTP Basic auth over HTTPS:

```
curl -u 'username:xxxx xxxx xxxx xxxx xxxx xxxx' https://SITE/wp-json/wp/v2/interventi
```

Base URL: `https://SITE/wp-json/wp/v2/`

## Model

Each intervento exists in Italian and, optionally, English. They are two posts
linked by Polylang.

- **Italian post** holds everything: title, text, slug, all fields, gallery,
  destinazione d'uso, SEO.
- **English post** holds only title, text, slug and SEO. Every other field is
  read from the Italian post automatically: don't set it on the English one.

Create the Italian post first, then the English one with `translation_of`.

## 1. Upload images

```
curl -u ... -X POST https://SITE/wp-json/wp/v2/media \
  -H 'Content-Disposition: attachment; filename="facciata.jpg"' \
  -H 'Content-Type: image/jpeg' \
  --data-binary @facciata.jpg
```

The response `id` is the attachment ID used below. Optionally set `alt_text`
with a follow-up `POST /media/<id>`.

## 2. Look up IDs

- Services: `GET /servizi?per_page=100&context=edit`. Phases are the top-level
  ones (`parent: 0`); only their children (`parent` ≠ 0) go into `servizi`.
- Destinazioni d'uso: `GET /destinazione_uso?per_page=100`. Create a new one
  with `POST /destinazione_uso` `{"name": "Residenziale", "acf": {"nome_en": "Residential"}}`.
- Related articles: `GET /articoli?per_page=100&search=...`.

## 3. Create the Italian intervento

`POST /interventi`

```json
{
  "title": "Palazzo Rossi",
  "slug": "palazzo-rossi",
  "content": "<p>Testo del progetto…</p>",
  "status": "draft",
  "lang": "it",
  "acf": {
    "copertina": 123,
    "anno_inizio": 2021,
    "anno_fine": 2023,
    "posizione": "Torino",
    "destinazione_uso": [7],
    "committenza": "Privato",
    "team": "Mario Rossi\nGiulia Bianchi",
    "budget": "€ 1.200.000",
    "categoria": "2.04",
    "servizi": [41, 44],
    "articoli": [],
    "seo_title": "Palazzo Rossi, restauro a Torino",
    "seo_description": "…"
  },
  "meta": {
    "galleria": [124, 125, 126]
  }
}
```

Fields:

| Field | Type | Notes |
|---|---|---|
| `copertina` | attachment ID | banner photo, 16:9 |
| `anno_inizio`, `anno_fine` | integer | 1900–2100 |
| `posizione`, `committenza`, `budget` | string | |
| `team` | string | one name per line |
| `categoria` | string | code, e.g. `2.04` |
| `destinazione_uso` | array of term IDs | |
| `servizi` | array of servizi IDs | children only; phase is derived |
| `articoli` | array of articoli IDs | |
| `seo_title` | string | ~60 chars, per language |
| `seo_description` | string | ~155 chars, per language |
| `meta.galleria` | array of attachment IDs | in display order |

`content` is HTML (paragraphs, bold, italic, links, lists). Use
`"status": "draft"` until the content has been reviewed, then
`"status": "publish"`.

## 4. Create the English translation

`POST /interventi`

```json
{
  "title": "Palazzo Rossi",
  "slug": "palazzo-rossi-en",
  "content": "<p>Project text…</p>",
  "status": "draft",
  "lang": "en",
  "translation_of": 456,
  "acf": {
    "seo_title": "Palazzo Rossi, restoration in Turin",
    "seo_description": "…"
  }
}
```

`translation_of` is the Italian post ID. Slugs must be unique across languages,
so give the English one its own slug.

Errors: `400` if `lang` is unknown or `translation_of` isn't an Italian
intervento, `409` if that intervento already has a translation in that
language (the message gives its ID: update that one instead).

## 5. Read and update

- `GET /interventi/<id>?context=edit` returns `acf`, `meta.galleria`, `lang`,
  `translation_of` and `translations` (`{"it": 456, "en": 457}`).
- `POST /interventi/<id>` with only the fields to change.
- To check an existing project before creating a duplicate:
  `GET /interventi?search=Rossi&status=any&context=edit`.

Don't delete posts or media through the API: ask the site owner.
