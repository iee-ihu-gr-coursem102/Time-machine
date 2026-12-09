# Ανέβασμα στο users.iee.ihu.gr

Ο server έχει την ίδια δομή με το GitHub. Το .htaccess της ρίζας
στέλνει το /api/ στο backend και όλα τα άλλα στο React, και κλειδώνει τα υπόλοιπα.

## Πρώτη φορά

1. `cd ~/public_html` και `git clone https://github.com/iee-ihu-gr-coursem102/Time-machine.git`
   (ή ανέβασμα όλου του φακέλου με WinSCP)
2. Στο `.htaccess` της ρίζας: βγάλε το # από το RewriteBase και βάλε `/~ΟΝΟΜΑ/Time-machine/`
   και τρέξε μία φορά: `git update-index --skip-worktree .htaccess`
3. Ανέβασε το `frontend/dist/` (build με `APP_BASE=/~ΟΝΟΜΑ/Time-machine/`)
4. Φτιάξε το `backend/.env` από το `backend/.env.example`
5. Δικαιώματα 775 στο `backend/storage/`
6. Βάση: phpMyAdmin → η βάση σου → Import → `backend/database/schema.sql`

## Ενημέρωση

`git pull` στον server, και ξανανέβασμα του `frontend/dist/` αν άλλαξε το React.

## Έλεγχοι μετά από κάθε αλλαγή

- `.../api/ping` → `{"ok":true}`
- `.../backend/.env` → 403
- `.../backend/src/start.php` → 403
- `.../.git/config` → 403
