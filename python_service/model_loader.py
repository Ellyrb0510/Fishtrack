from copy import deepcopy
from hashlib import file_digest, sha256
import logging
import os
from pathlib import Path
from typing import Any


logger = logging.getLogger(__name__)
SERVICE_DIRECTORY = Path(__file__).resolve().parent
DEFAULT_MODEL_PATH = SERVICE_DIRECTORY / "models" / "best.pt"
DEFAULT_CONFIDENCE_THRESHOLD = 0.25


class ModelLoader:
    def __init__(
        self,
        model_path: str | Path | None = None,
        confidence_threshold: float | str | None = None,
    ) -> None:
        configured_model_path = (
            model_path
            if model_path is not None
            else os.getenv("FISHTRACK_MODEL_PATH", str(DEFAULT_MODEL_PATH))
        )
        configured_path = Path(configured_model_path).expanduser()
        if not configured_path.is_absolute():
            configured_path = SERVICE_DIRECTORY / configured_path

        self.model_path = configured_path.resolve()
        self.model: Any | None = None
        self.model_sha256: str | None = None
        self.device = "cpu"
        self.class_names: list[dict[str, int | str]] = []
        self.error: str | None = None
        self.configuration_error: str | None = None
        self.confidence_threshold = self._parse_confidence_threshold(
            confidence_threshold
            if confidence_threshold is not None
            else os.getenv(
                "FISHTRACK_CONFIDENCE_THRESHOLD",
                str(DEFAULT_CONFIDENCE_THRESHOLD),
            )
        )

    @property
    def roboflow_enabled(self) -> bool:
        return all(
            os.getenv(name, "").strip() != ""
            for name in ("ROBOFLOW_API_KEY", "ROBOFLOW_WORKSPACE", "ROBOFLOW_WORKFLOW")
        )

    def load(self) -> None:
        if self.roboflow_enabled:
            workflow_identity = "/".join(
                (
                    os.environ["ROBOFLOW_WORKSPACE"].strip(),
                    os.environ["ROBOFLOW_WORKFLOW"].strip(),
                )
            )
            self.model = object()
            self.model_sha256 = sha256(workflow_identity.encode("utf-8")).hexdigest()
            self.device = "roboflow-cloud"
            self.class_names = []
            self.error = self.configuration_error

            return

        self.model = None
        self.model_sha256 = None
        self.device = "cpu"
        self.class_names = []
        self.error = self.configuration_error

        if self.error is not None:
            return

        if not self.model_path.is_file():
            return

        try:
            import torch
            from ultralytics import YOLO
        except Exception:
            logger.exception("Could not import the Ultralytics model loader.")
            self.error = "YOLO dependencies could not be loaded. Check the Python service installation."
            return

        try:
            with self.model_path.open("rb") as checkpoint:
                before = os.fstat(checkpoint.fileno())
                model_sha256 = file_digest(checkpoint, "sha256").hexdigest()
                model = YOLO(str(self.model_path))
                after = self.model_path.stat()
                if (not os.path.samestat(before, after) or before.st_size != after.st_size
                        or before.st_mtime_ns != after.st_mtime_ns):
                    raise ValueError("The model checkpoint changed during loading.")
            class_names = self._normalize_class_names(model.names)
        except Exception:
            logger.exception("Could not load the configured YOLO model file.")
            self.error = "The model file could not be loaded as a supported YOLO checkpoint."
            return

        self.model = model
        self.model_sha256 = model_sha256
        self.class_names = class_names
        self.device = self._select_device(torch)
        logger.info("FishTrack selected %s for YOLO inference.", self.device)

    def create_tracking_model(self) -> Any:
        if self.model is None:
            raise RuntimeError("The configured YOLO model has not loaded.")

        return deepcopy(self.model)

    def status(self) -> dict[str, object]:
        if self.roboflow_enabled:
            return {
                "availability": "available",
                "load_status": "loaded" if self.error is None else "error",
                "model_file": os.environ["ROBOFLOW_WORKFLOW"].strip(),
                "model_sha256": self.model_sha256,
                "device": self.device,
                "confidence_threshold": self.confidence_threshold,
                "class_count": len(self.class_names),
                "class_names": self.class_names,
                "error": self.error,
            }

        is_available = self.model_path.is_file()

        if self.error is not None:
            load_status = "error"
        elif self.model is not None:
            load_status = "loaded"
        elif not is_available:
            load_status = "missing"
        else:
            load_status = "not_loaded"

        return {
            "availability": "available" if is_available else "missing",
            "load_status": load_status,
            "model_file": self.model_path.name,
            "model_sha256": self.model_sha256,
            "device": self.device if self.model is not None else None,
            "confidence_threshold": self.confidence_threshold,
            "class_count": len(self.class_names),
            "class_names": self.class_names,
            "error": self.error,
        }

    @staticmethod
    def _select_device(torch: Any) -> str:
        for device, backend in (
            ("cuda:0", torch.cuda),
            ("xpu:0", getattr(torch, "xpu", None)),
            ("mps", getattr(torch.backends, "mps", None)),
        ):
            if backend is None:
                continue

            try:
                if backend.is_available():
                    return device
            except (RuntimeError, OSError):
                logger.warning("Could not check availability for %s.", device, exc_info=True)

        return "cpu"

    def _parse_confidence_threshold(self, value: float | str) -> float | None:
        try:
            threshold = float(value)
        except (TypeError, ValueError):
            self.configuration_error = (
                "FISHTRACK_CONFIDENCE_THRESHOLD must be a number from 0 to 1."
            )
            return None

        if not 0.0 <= threshold <= 1.0:
            self.configuration_error = (
                "FISHTRACK_CONFIDENCE_THRESHOLD must be a number from 0 to 1."
            )
            return None

        return threshold

    @staticmethod
    def _normalize_class_names(names: Any) -> list[dict[str, int | str]]:
        if isinstance(names, dict):
            name_pairs = names.items()
        elif isinstance(names, (list, tuple)):
            name_pairs = enumerate(names)
        else:
            raise ValueError("The model class names must be a mapping or sequence.")

        normalized_names: list[dict[str, int | str]] = []
        for class_id, name in name_pairs:
            normalized_names.append({"class_id": int(class_id), "name": str(name)})

        normalized_names.sort(key=lambda item: item["class_id"])
        if not normalized_names:
            raise ValueError("The model did not define any class names.")

        return normalized_names
