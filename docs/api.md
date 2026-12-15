
# Τεκμηρίωση REST API — MuseumMysteries

Τεκμηρίωση διαθέσιμων JSON endpoints του έργου (**Issue #107 · ΚΟ-21**).

## 1. Λίστα Δημόσιων Σεναρίων (`#47`)

- **Μέθοδος & Διαδρομή:** `GET /MuseumMysteries/backend/api/scenarios.php`
- **Παράμετροι query:** Καμία.
- **Κωδικοί HTTP:** `200 OK`, `405 Method Not Allowed`, `500 Internal Server Error`.
- **Σημείωση πεδίου `rating`:** `string` με 2 δεκαδικά (π.χ. `"4.50"`) ή `null` αν δεν υπάρχουν αξιολογήσεις. Περιλαμβάνεται επίσης το `created_at`.

### Παράδειγμα αιτήματος (`curl`)

```bash
curl -s "http://localhost/MuseumMysteries/backend/api/scenarios.php" | python3 -m json.tool

```

### Παράδειγμα απόκρισης JSON

```json

{
  "ok": true,
  "count": 1,
  "scenarios": [
    {
      "id": 4,
      "title": "Το μυστήριο στο παλιό ατελιέ",
      "type": "mystery",
      "era": "19ος αιώνας",
      "difficulty": "medium",
      "rating": "4.50",
      "ratings_count": 2,
      "duration": 30,
      "place": "Αίθουσα Τέχνης",
      "short_description": "Σύντομη περιγραφή σεναρίου...",
      "cover_image": null,
      "created_at": "2026-12-01 18:30:00"
    }
  ]
}
```

## 2. Κατάταξη Δημόσιου Σεναρίου (`#88` · `ΚΟ-17`)

- **Μέθοδος & Διαδρομή:** `GET /MuseumMysteries/backend/api/scenario-leaderboard.php`

- **Παράμετροι query:**
  - `id` (integer `>= 1`, υποχρεωτική): ID δημοσιευμένου δημόσιου σεναρίου.
  - `limit` (integer `1..50`, προαιρετική, προεπιλογή `20`): Μέγιστος αριθμός εγγραφών.

- **Κωδικοί HTTP:** `200 OK`, `400 Bad Request`, `404 Not Found`, `405 Method Not Allowed`, `500 Internal Server Error`.

### Παράδειγμα αιτήματος (`curl`)

```bash
curl -s "http://localhost/MuseumMysteries/backend/api/scenario-leaderboard.php?id=4&limit=20" | python3 -m json.tool

```

### Παράδειγμα απόκρισης JSON

```json

{
  "ok": true,
  "scenarioId": 4,
  "title": "Το μυστήριο στο παλιό ατελιέ",
  "count": 3,
  "entries": [
    {
      "rank": 1,
      "playerDisplayName": "agatha99",
      "score": 850,
      "completionTimeSec": 290
    },
    {
      "rank": 2,
      "playerDisplayName": "sherlock_g",
      "score": 850,
      "completionTimeSec": 340
    },
    {
      "rank": 3,
      "playerDisplayName": "poirot_k",
      "score": 720,
      "completionTimeSec": 410
    }
  ]
}
```

