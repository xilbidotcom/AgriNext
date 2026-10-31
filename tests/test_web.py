# Copyright 2026 Xilbi Sistemas de Informacion SL
# SPDX-License-Identifier: Apache-2.0
"""Exercise the local HTTP boundary without connecting to external services."""

import socket
import subprocess
import time
import unittest
from pathlib import Path
from urllib.error import HTTPError, URLError
from urllib.request import urlopen

ROOT = Path(__file__).resolve().parents[1]


class WebTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        with socket.socket() as listener:
            listener.bind(("127.0.0.1", 0))
            port = listener.getsockname()[1]
        cls.base = f"http://127.0.0.1:{port}"
        cls.process = subprocess.Popen(
            ["php", "-S", f"127.0.0.1:{port}", "-t", str(ROOT / "public")],
            stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
        )
        cls.addClassCleanup(cls.stop_server)
        for _ in range(50):
            if cls.process.poll() is not None:
                raise RuntimeError("The local PHP server could not start.")
            try:
                with urlopen(cls.base, timeout=1):
                    return
            except URLError:
                time.sleep(0.05)
        raise RuntimeError("The local PHP server did not become ready.")

    @classmethod
    def stop_server(cls):
        cls.process.terminate()
        try:
            cls.process.wait(timeout=5)
        except subprocess.TimeoutExpired:
            cls.process.kill()
            cls.process.wait()

    def test_all_pages_and_headers(self):
        for page in ("dashboard", "analytics", "tasks", "settings", "help"):
            with self.subTest(page=page), urlopen(self.base + "/?page=" + page) as response:
                text = response.read().decode()
                self.assertEqual(response.status, 200)
                self.assertIn("AgriNEXT 1.3-public.1", text)
                self.assertIn("script-src 'none'", response.headers["Content-Security-Policy"])
                self.assertEqual(response.headers["Cache-Control"], "no-store")
                self.assertNotIn("<script", text.lower())
                self.assertNotIn("Warning:", text)
                self.assertNotIn("Fatal error:", text)

    def test_private_paths_and_invalid_routes_return_404(self):
        for path in ("/src/release.php", "/var/recommendations.json", "/.git/config", "/README.md", "/?page=missing", "/?page%5B%5D=help", "/?page=..%2Fsrc%2Frelease"):
            with self.subTest(path=path), self.assertRaises(HTTPError) as error:
                urlopen(self.base + path)
            self.assertEqual(error.exception.code, 404)

    def test_local_assets_are_served(self):
        for name in ("app.css", "agrinext.png", "xilbi.png", "6g-path.png", "eu-funding.png", "sns-ju.png"):
            with self.subTest(asset=name), urlopen(self.base + "/assets/" + name) as response:
                self.assertEqual(response.status, 200)
                self.assertGreater(len(response.read()), 100)


if __name__ == "__main__":
    unittest.main()
