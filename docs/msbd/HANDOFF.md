# HANDOFF — baca ini DULU sebelum kerja (agent/akun apa pun)
- Branch aktif: feat/ui-msbd (main sudah berisi C1–C18).
- Status: C1–C18 SELESAI & ter-commit; RUN_ALL.sh exit 0; tes 63; bookings=559; semantik utuh.
- Guidance WAJIB: .agents/skills/modern-web-guidance + pointer AGENTS/CLAUDE/GEMINI/copilot.
- Kerjaan berikutnya: BRIEF_FASE_D.md (D0→D5). D6 merge main = tugas manusia.
- Cek keadaan objektif (jangan percaya chat): bash docs/msbd/verifikasi/RUN_ALL.sh;
  php artisan test; git log --oneline -20.
- Rules: DILARANG migrate:fresh/db:wipe di roomify; tes pakai roomify_test;
  jangan sentuh semantic/; fail-fast 2 percobaan; commit per task; guard bookings=559.
- Kalau konteks chat hilang: JANGAN tanya ulang dari nol; baca file ini + brief + output RUN_ALL.
