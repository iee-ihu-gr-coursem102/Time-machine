# API της Χρονομηχανής

Όλες οι απαντήσεις είναι JSON. Τα σφάλματα έχουν τη μορφή `{"message": "..."}`.

| Μέθοδος | Διεύθυνση | Στέλνει | Απάντηση | Κατάσταση |
| ------- | --------- | ------- | -------- | --------- |
| GET | /api/ping | | `{"ok": true}` | έτοιμο |
| POST | /api/auth/register | `name, email, password` | 201 `{"user": {...}}` ή 422 | έτοιμο |
| POST | /api/auth/login | `email, password` | `{"user": {...}}` ή 422 | έτοιμο |
| GET | /api/auth/me | | `{"user": {...}}` ή `{"user": null}` | έτοιμο |
| POST | /api/auth/logout | | `{"ok": true}` ή 401 | έτοιμο |
| GET | /api/games/{code}/check | | `{"code": "ABC123", "valid": true}` ή 422 | έτοιμο |

Ο χρήστης (`user`) είναι πάντα: `{"id", "name", "email", "color", "role"}`. Ποτέ ο κωδικός.

Κάθε νέο endpoint ή αλλαγή σε πεδίο γράφεται ΠΡΩΤΑ εδώ και συμφωνείται
ανάμεσα σε backend και frontend.
