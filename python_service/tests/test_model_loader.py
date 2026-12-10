from hashlib import sha256
from pathlib import Path
from tempfile import TemporaryDirectory
from types import SimpleNamespace
from unittest import TestCase
from unittest.mock import patch

from model_loader import ModelLoader


class ModelLoaderTests(TestCase):
    def test_reads_model_path_and_confidence_from_environment(self) -> None:
        with patch.dict(
            "os.environ",
            {
                "FISHTRACK_MODEL_PATH": "models/custom.pt",
                "FISHTRACK_CONFIDENCE_THRESHOLD": "0.65",
            },
        ):
            loader = ModelLoader()

        status = loader.status()
        self.assertEqual(status["model_file"], "custom.pt")
        self.assertEqual(status["confidence_threshold"], 0.65)

    def test_missing_model_reports_unavailable_without_loading_ultralytics(self) -> None:
        loader = ModelLoader(model_path="models/not-installed.pt")

        loader.load()

        status = loader.status()
        self.assertEqual(status["availability"], "missing")
        self.assertEqual(status["load_status"], "missing")
        self.assertIsNone(status["device"])
        self.assertIsNone(status["error"])

    def test_loads_actual_class_names_from_model(self) -> None:
        model_path = Path(__file__).resolve().parents[1] / "models" / ".gitkeep"

        class FakeYoloModel:
            names = {1: "Peacock Grouper", 0: "Spiny Chromis"}

        fake_ultralytics = SimpleNamespace(YOLO=lambda path: FakeYoloModel())
        fake_torch = SimpleNamespace(
            cuda=SimpleNamespace(is_available=lambda: False),
            backends=SimpleNamespace(),
        )
        loader = ModelLoader(model_path=model_path, confidence_threshold=0.4)

        with patch.dict("sys.modules", {"ultralytics": fake_ultralytics, "torch": fake_torch}):
            loader.load()

        status = loader.status()
        self.assertEqual(status["load_status"], "loaded")
        self.assertEqual(status["device"], "cpu")
        self.assertEqual(status["confidence_threshold"], 0.4)
        self.assertEqual(
            status["class_names"],
            [
                {"class_id": 0, "name": "Spiny Chromis"},
                {"class_id": 1, "name": "Peacock Grouper"},
            ],
        )

    def test_prefers_available_gpu_backends_over_the_cpu(self) -> None:
        for cuda, xpu, mps, expected in (
            (True, True, True, "cuda:0"),
            (False, True, False, "xpu:0"),
            (False, False, True, "mps"),
            (False, False, False, "cpu"),
        ):
            with self.subTest(device=expected):
                torch = SimpleNamespace(
                    cuda=SimpleNamespace(is_available=lambda: cuda),
                    xpu=SimpleNamespace(is_available=lambda: xpu),
                    backends=SimpleNamespace(mps=SimpleNamespace(is_available=lambda: mps)),
                )

                self.assertEqual(ModelLoader._select_device(torch), expected)

    def test_new_trackers_keep_the_startup_checkpoint_until_the_service_reloads(self) -> None:
        with TemporaryDirectory() as directory:
            checkpoint = Path(directory) / "best.pt"
            checkpoint.write_text("Spiny Chromis", encoding="utf-8")
            fake_ultralytics = SimpleNamespace(
                YOLO=lambda path: SimpleNamespace(names={0: Path(path).read_text(encoding="utf-8")}),
            )
            fake_torch = SimpleNamespace(
                cuda=SimpleNamespace(is_available=lambda: False),
                backends=SimpleNamespace(),
            )
            loader = ModelLoader(model_path=checkpoint, confidence_threshold=0.4)

            with patch.dict("sys.modules", {"ultralytics": fake_ultralytics, "torch": fake_torch}):
                loader.load()
                checkpoint.write_text("Peacock Grouper", encoding="utf-8")
                first_tracker = loader.create_tracking_model()
                self.assertEqual(loader.status()["model_sha256"], sha256(b"Spiny Chromis").hexdigest())
                self.assertEqual(first_tracker.names, {0: "Spiny Chromis"})
                first_tracker.names[0] = "Changed in this run"
                self.assertEqual(loader.create_tracking_model().names, {0: "Spiny Chromis"})

                loader.load()
                self.assertEqual(loader.status()["model_sha256"], sha256(b"Peacock Grouper").hexdigest())
                self.assertEqual(loader.create_tracking_model().names, {0: "Peacock Grouper"})

    def test_uses_cpu_if_the_only_gpu_probe_fails(self) -> None:
        def failed_probe() -> bool:
            raise RuntimeError("The GPU driver is unavailable")

        torch = SimpleNamespace(
            cuda=SimpleNamespace(is_available=failed_probe),
            backends=SimpleNamespace(),
        )

        with self.assertLogs("model_loader", level="WARNING"):
            self.assertEqual(ModelLoader._select_device(torch), "cpu")

    def test_invalid_confidence_threshold_is_reported_as_configuration_error(self) -> None:
        loader = ModelLoader(
            model_path="models/not-installed.pt",
            confidence_threshold=1.1,
        )

        loader.load()

        status = loader.status()
        self.assertIsNone(status["confidence_threshold"])
        self.assertEqual(status["load_status"], "error")
        self.assertIn("must be a number from 0 to 1", status["error"])
