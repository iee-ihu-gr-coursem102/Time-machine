# API της Χρονομηχανής

Όλες οι απαντήσεις είναι JSON. Τα σφάλματα έχουν τη μορφή `{"message": "..."}` (και `"errors"` ανά πεδίο στο 422).

| Μέθοδος | Διεύθυνση | Στέλνει | Απάντηση | Κατάσταση |
| ------- | --------- | ------- | -------- | --------- |
| GET | /api/csrf-cookie | | `{"ok": true}` + cookie `XSRF-TOKEN` | έτοιμο |
| GET | /api/ping | | `{"ok": true}` | έτοιμο |
| POST | /api/auth/register | `name, email, password, password_confirmation, color` (προαιρετικό) | 201 `{"user": {...}}` ή 422 με `errors` | έτοιμο |
| POST | /api/auth/login | `email, password` | `{"user": {...}}` ή 422 / 429 | έτοιμο |
| GET | /api/auth/me | | `{"user": {...}}` ή `{"user": null}` | έτοιμο |
| POST | /api/auth/logout | | `{"ok": true}` ή 401 | έτοιμο |
| GET | /api/categories | | `{"categories": [{"id", "slug", "name", "parentId"}]}` ή 401 | έτοιμο |
| GET | /api/games/{code}/check | | `{"code": "ABC123", "valid": true}` ή 422 | έτοιμο |

Ο χρήστης (`user`) είναι πάντα: `{"id", "name", "email", "color", "role"}`. Ποτέ ο κωδικός.

**CSRF:** κάθε POST, PUT, DELETE πρέπει να στέλνει το header `X-XSRF-TOKEN` με την τιμή
του cookie `XSRF-TOKEN` (το παίρνει με ένα `GET /api/csrf-cookie`). Αλλιώς: 419.

Κωδικοί σφάλματος: 401 όχι συνδεδεμένος, 403 χωρίς δικαίωμα, 404 δεν βρέθηκε,
409 δεν γίνεται τώρα, 419 CSRF, 422 λάθη φόρμας (με `errors` ανά πεδίο), 429 πολλές προσπάθειες.

Κάθε νέο endpoint ή αλλαγή σε πεδίο γράφεται ΠΡΩΤΑ εδώ και συμφωνείται
ανάμεσα σε backend και frontend.
