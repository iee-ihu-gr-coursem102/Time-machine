# Frontend (React + Vite)

Εδώ μπαίνει ο κώδικας της React.

Για ανάπτυξη πάνω στο backend:

1. Στη ρίζα του repo: `php -S 127.0.0.1:8000 -t backend/public`
2. Εδώ: `npm install` και `npm run dev`, με proxy του `/api` στο `http://127.0.0.1:8000`

Για τον server: `npm run build` με `APP_BASE` τον φάκελο του site
(π.χ. `/~ΟΝΟΜΑ/Time-machine/`). Το `vite.config.js` διαβάζει το `APP_BASE` στη ρύθμιση `base`.
