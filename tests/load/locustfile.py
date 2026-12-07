"""
Skrip Locust untuk Stress / Concurrent Test Landing Page PEMIRA UNIMED 2026.

Cara menjalankan (Web UI):
    pip install locust
    locust -f tests/load/locustfile.py --host=http://127.0.0.1:8000
    Lalu buka http://localhost:8089 di browser.

Cara menjalankan (Headless CLI, contoh 500 concurrent users selama 2 menit):
    locust -f tests/load/locustfile.py --host=https://pemira.unimed.ac.id --headless -u 500 -r 50 -t 2m
"""

from locust import FastHttpUser, between, task


class PemiraLandingUser(FastHttpUser):
    """Simulasi mahasiswa yang mengakses halaman utama (Landing Page) PEMIRA."""

    # Jeda realistis antar aksi mahasiswa (1 - 3 detik)
    wait_time = between(1, 3)

    default_headers = {
        "Accept": "text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8",
        "Accept-Language": "id-ID,id;q=0.9,en-US;q=0.8",
        "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) LocustLoadTest/1.0",
    }

    @task(8)
    def visit_landing_page(self) -> None:
        """Akses halaman utama (GET /) dan verifikasi konten PEMIRA tampil."""
        with self.client.get(
            "/",
            headers=self.default_headers,
            name="GET / (Landing Page)",
            catch_response=True,
        ) as response:
            if response.status_code != 200:
                response.failure(f"Status HTTP tidak sesuai: {response.status_code}")
            elif "PEMIRA UNIMED" not in response.text:
                response.failure("Konten 'PEMIRA UNIMED' tidak ditemukan di halaman")
            else:
                response.success()

    @task(2)
    def fetch_custom_stylesheet(self) -> None:
        """Simulasi pengambilan file CSS lokal (/css/pemira.css)."""
        with self.client.get(
            "/css/pemira.css",
            name="GET /css/pemira.css",
            catch_response=True,
        ) as response:
            if response.status_code != 200:
                response.failure(f"Gagal memuat CSS: HTTP {response.status_code}")
            else:
                response.success()
