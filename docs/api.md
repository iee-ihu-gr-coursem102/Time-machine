# API της Χρονομηχανής

Όλες οι απαντήσεις είναι JSON (εκτός από τις εικόνες). Τα σφάλματα έχουν τη μορφή
`{"message": "..."}` (και `"errors"` ανά πεδίο στο 422).

| Μέθοδος | Διεύθυνση | Στέλνει | Απάντηση |
| ------- | --------- | ------- | -------- |
| GET | /api/ping | | `{"ok": true}` |
| GET | /api/csrf-cookie | | `{"ok": true}` + cookie `XSRF-TOKEN` |
| POST | /api/auth/register | `name, email, password, password_confirmation, color` | 201 `{"user"}` |
| POST | /api/auth/login | `email, password` | `{"user"}` ή 422 / 429 |
| GET | /api/auth/me | | `{"user"}` ή `{"user": null}` |
| POST | /api/auth/logout | | `{"ok": true}` |
| GET | /api/categories | | `{"categories": [...], "totalPhotos"}` |
| GET | /api/photos/{photo}/image | | η εικόνα (μόνο αν την έχεις παίξει) |
| GET | /api/games/{code}/rounds/{number}/image | | η εικόνα του γύρου |
| GET | /api/games/{code}/check | | `{"code", "valid"}` ή 422 |
| POST | /api/games | `mode, source, total_rounds, category_id, pack_id` | 201 `{"code"}` |
| POST | /api/games/{code}/join | | `{"code"}` |
| GET | /api/games/{code}/state | | η κατάσταση (poll κάθε 1 δευτ.) |
| POST | /api/games/{code}/start | | η κατάσταση (μόνο ο host) |
| POST | /api/games/{code}/next | | η κατάσταση (μόνο ο host) |
| POST | /api/games/{code}/guesses | `year` | η κατάσταση |
| POST | /api/games/{code}/leave | | `{"ok": true}` |
| GET | /api/me/favorites |  | `{"favorites": [...]}` | έτοιμο |
| PUT | /api/photos/{photo}/favorite |  | `{"isFavorite": true}` ή 403 | έτοιμο |
| DELETE | /api/photos/{photo}/favorite |  | `{"isFavorite": false}` | έτοιμο |
| POST | /api/photos/{photo}/reports | `reason, comment` | 201 `{"reported", "excluded"}`, 403, 409, 422 | έτοιμο |
| PUT | /api/me/profile | `name, color` | `{"user"}` ή 422 | έτοιμο |
| PUT | /api/me/password | `current_password, password, password_confirmation` | `{"ok": true}` ή 422 | έτοιμο |
| GET | /api/packs/mine |  | `{"packs": [...]}` | έτοιμο |
| POST | /api/packs | `title, description, is_public` | 201 `{"pack"}` | έτοιμο |
| GET | /api/packs/{pack} |  | `{"pack"}` ή 404 | έτοιμο |
| PUT | /api/packs/{pack} | `title, description, is_public` | `{"pack"}`, 403, 404 | έτοιμο |
| DELETE | /api/packs/{pack} |  | `{"deleted": true}` | έτοιμο |
| GET | /api/packs/{pack}/photos |  | `{"photos", "minPhotos"}` | έτοιμο |
| POST | /api/packs/{pack}/photos | `europeana_id` | 201 `{"photos", "minPhotos"}`, 409, 422, 502 | έτοιμο |
| DELETE | /api/packs/{pack}/photos/{photo} |  | `{"photos", "minPhotos"}` | έτοιμο |
| POST | /api/packs/{pack}/photos/{photo}/move | `direction` (`up`/`down`) | `{"photos", "minPhotos"}` | έτοιμο |
| GET | /api/europeana/search | φίλτρα μετά το `?` (`q`, `category`, `decade`, `country`) | μία σελίδα αποτελεσμάτων, ή 502 | έτοιμο |
| GET | /api/europeana/thumbnail | `?uri=...` | μικρή εικόνα | έτοιμο |
| GET | /api/me/stats |  | στατιστικά ανά δεκαετία, ρεκόρ, σύγκριση με τον μέσο όρο | έτοιμο |
| GET | /api/me/games |  | `{"games": [...]}` τα 30 τελευταία | έτοιμο |
| GET | /api/admin/users | `?search=...` | `{"users": [...]}` με `isBanned`, ή 403 | έτοιμο |
| PUT | /api/admin/users/{user}/role | `role` (`player`/`admin`) | `{"user"}`, 403, 409 | έτοιμο |
| PUT | /api/admin/users/{user}/ban | `banned` (`true`/`false`) | `{"user"}`, 403, 409, 422 | έτοιμο |

Ο χρήστης (`user`) είναι πάντα: `{"id", "name", "email", "color", "role"}`. Ποτέ ο κωδικός.
Εκτός από τα `/api/ping`, `/api/csrf-cookie`, `/api/auth/*`, όλα θέλουν σύνδεση (αλλιώς 401).

**CSRF:** κάθε POST, PUT, DELETE στέλνει το header `X-XSRF-TOKEN` με την τιμή του cookie
`XSRF-TOKEN` (από ένα `GET /api/csrf-cookie`). Αλλιώς: 419.

Κωδικοί σφάλματος: 401 όχι συνδεδεμένος, 403 χωρίς δικαίωμα, 404 δεν βρέθηκε,
409 δεν γίνεται τώρα, 419 CSRF, 422 λάθη φόρμας (με `errors`), 429 πολλές προσπάθειες.

Κάθε νέο endpoint ή αλλαγή σε πεδίο γράφεται ΠΡΩΤΑ εδώ και συμφωνείται
ανάμεσα σε backend και frontend.
