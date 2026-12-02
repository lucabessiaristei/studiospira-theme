# Content via REST API

How to create and edit interventi (projects), photos, servizi, articoli and
pubblicazioni on the Spira site through the WordPress REST API. Written for a
person or an AI agent doing content entry.

## Auth

Use a WordPress user with the "Redattore contenuti" role and an application
password (wp-admin → Users → Profile → Application passwords).
Every request uses HTTP Basic auth over HTTPS:

```
curl -u 'username:xxxx xxxx xxxx xxxx xxxx xxxx' https://studiospira.lucabessiaristei.it/wp-json/wp/v2/interventi
```

Base URL: `https://studiospira.lucabessiaristei.it/wp-json/wp/v2/`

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
curl -u ... -X POST https://studiospira.lucabessiaristei.it/wp-json/wp/v2/media \
  -H 'Content-Disposition: attachment; filename="facciata.jpg"' \
  -H 'Content-Type: image/jpeg' \
  --data-binary @facciata.jpg
```

The response `id` is the attachment ID used below. Then set title and alt
text (and optionally a caption) on it:

`POST /media/<id>`

```json
{
  "title": "Palazzo Rossi, facciata dopo il restauro",
  "alt_text": "Facciata in mattoni di Palazzo Rossi con le finestre restaurate",
  "caption": ""
}
```

Alt text describes what the image shows, in Italian. The same fields work on
existing images: `GET /media?search=...` to find them.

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
  "galleria": [124, 125, 126]
}
```

Fields:

| Field | Type | Notes |
|---|---|---|
| `copertina` | attachment ID | banner photo, 16:9 |
| `anno_inizio`, `anno_fine` | integer | 1900–2100 |
| `title` | string | max 100 characters, longer is rejected (400) |
| `posizione` | string | an Italian province name exactly as in `SP_PROVINCE_ITALIANE` (`inc/acf-interventi.php`), e.g. `Firenze`, `La Spezia`, `L'Aquila` |
| `committenza`, `budget` | string | |
| `team` | string | one name per line |
| `categoria` | string | code, e.g. `2.04` |
| `destinazione_uso` | array of term IDs | |
| `servizi` | array of servizi IDs | children only; phase is derived |
| `articoli` | array of articoli IDs | |
| `seo_title` | string | ~60 chars, per language |
| `seo_description` | string | ~155 chars, per language |
| `galleria` | array of attachment IDs | in display order |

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

- `GET /interventi/<id>?context=edit` returns `acf`, `galleria`, `lang`,
  `translation_of` and `translations` (`{"it": 456, "en": 457}`).
- `POST /interventi/<id>` with only the fields to change.
- To check an existing project before creating a duplicate:
  `GET /interventi?search=Rossi&status=any&context=edit`.

## 6. Servizi

Servizi are a two-level list: top-level posts are **phases**, their children
are **services**. Not translated as separate posts: English goes in `_en`
fields (empty means the Italian text is shown).

The list is final: servizi can be edited (texts, English, icon, order) but not
created or deleted. Don't change `parent`.

`POST /servizi/<id>`

```json
{
  "title": "Rilievo geometrico",
  "menu_order": 3,
  "acf": {
    "titolo_en": "Geometric survey",
    "descrizione": "…",
    "descrizione_en": "…",
    "icona": "ruler"
  }
}
```

- Send only the fields to change. Ignore `tipo` and `fase` in `acf`: they
  only drive the admin form.
- `menu_order`: position within its phase (phases are ordered the same way).
- `icona`: services only, a Phosphor icon name as on phosphoricons.com
  (e.g. `ruler`, `hammer`, `house-line`). Phases have no icon.

## 7. Articoli

Press articles and links shown on interventi. Only a title and a link, no
body text. Not translated as posts: English title in `titolo_en`.

`POST /articoli`

```json
{
  "title": "Il restauro di Palazzo Rossi",
  "status": "publish",
  "acf": {
    "titolo_en": "The restoration of Palazzo Rossi",
    "url": "https://www.giornale.it/…",
    "tipo_url": "esterno"
  }
}
```

- `tipo_url`: `esterno` (web page, set `url`) or `download` (set `file`).
- `url`: required for `esterno`.
- `file`: required for `download`. Attachment ID of a PDF or text document
  (pdf, doc, docx, odt, rtf, txt): upload it to `/media` first and use its `id`.

Link articles to an intervento with its `acf.articoli`.

## 8. Pubblicazioni

Books and publications. Not translated as posts: English in `_en` fields.

`POST /pubblicazioni`

```json
{
  "title": "Restauro e architettura",
  "status": "publish",
  "menu_order": 0,
  "acf": {
    "titolo_en": "Restoration and architecture",
    "sottotitolo": "…",
    "sottotitolo_en": "…",
    "copertina": 130,
    "a_cura_di": "Maurizio De Vita",
    "editore": "Electa",
    "anno": 2019,
    "isbn": "978-…",
    "pagine": 240,
    "info": "Saggio di …, pp. 45–60",
    "info_en": "Essay by …, pp. 45–60",
    "tipo_url": "link",
    "url": "https://…"
  }
}
```

- `copertina`: attachment ID, portrait (about 5:7).
- `tipo_url`: `link` (any web page, e.g. a shop or a publisher page: set
  `url`), `download` (set `file`: attachment ID of a PDF or text document
  uploaded to `/media`) or empty, with no link.
- `menu_order`: display order.

## Rules

- Check before creating: search the endpoint first to avoid duplicates.
- New interventi go in as `draft`; publish only after review.
- All existing content (interventi, articoli, pubblicazioni, servizi,
  destinazioni d'uso, media) is real: don't replace or delete anything unless
  you're explicitly asked to.

## Deleting

- `DELETE /interventi/<id>` moves to the trash; add `?force=true` to delete
  for good. Deleting the Italian intervento doesn't delete its English
  translation: delete both (`translations` gives the IDs).
- Same for `/articoli/<id>` and `/pubblicazioni/<id>`.
- Terms and media have no trash: `DELETE /destinazione_uso/<id>?force=true`,
  `DELETE /media/<id>?force=true`.
