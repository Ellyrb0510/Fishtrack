import json
import logging
import math
from itertools import islice
from pathlib import Path
from threading import Lock
from time import monotonic
from typing import Any

import cv2
from numpy import ndarray

from model_loader import ModelLoader


logger = logging.getLogger(__name__)
PREVIEW_INTERVAL_SECONDS = 1.0
PREVIEW_MAX_SIDE = 960
PREVIEW_TRACK_ID_LIMIT = 12
UNCLASSIFIED_FISH_LABEL = "unclassified fish"
COUNTING_METHOD_VERSION = "bytetrack-observations-v2"


class InvalidProcessingPath(ValueError):
    pass


class VideoProcessingError(RuntimeError):
    pass


class VideoProcessingCancelled(VideoProcessingError):
    pass


class IncompleteVideoError(VideoProcessingError):
    pass


class AcceleratorTrackingError(RuntimeError):
    pass


class VideoProcessor:
    def __init__(self, model_loader: ModelLoader, storage_root: Path) -> None:
        self.model_loader = model_loader
        self.storage_root = storage_root.resolve()
        self._processing_lock = Lock()

    def process(
        self,
        video_path: str,
        annotated_video_path: str,
        detections_path: str,
        confidence_threshold: float | None = None,
    ) -> dict[str, object]:
        effective_confidence_threshold = (
            self.model_loader.confidence_threshold
            if confidence_threshold is None
            else confidence_threshold
        )

        if (
            effective_confidence_threshold is None
            or not math.isfinite(effective_confidence_threshold)
            or not 0.0 <= effective_confidence_threshold <= 1.0
        ):
            raise VideoProcessingError("The configured confidence threshold must be between 0 and 1.")

        source_path = self._resolve_storage_path(video_path)
        annotated_path = self._resolve_storage_path(annotated_video_path)
        detections_file_path = self._resolve_storage_path(detections_path)

        source_parts = source_path.relative_to(self.storage_root).parts
        output_parts = annotated_path.relative_to(self.storage_root).parts
        if len(source_parts) < 2 or source_parts[0] != "videos":
            raise InvalidProcessingPath("The source video must be under private videos.")

        if (
            len(output_parts) != 4
            or output_parts[:2] != ("processing", "jobs")
            or not output_parts[2].isascii()
            or not output_parts[2].isdigit()
            or output_parts[3] not in ("annotated.webm", "annotated.mp4")
            or detections_file_path != annotated_path.with_name("detections.jsonl")
        ):
            raise InvalidProcessingPath("Both outputs must belong to the same processing job.")

        if not source_path.is_file():
            raise VideoProcessingError("The stored source video could not be found.")

        with self._processing_lock:
            self._check_cancellation(annotated_path.parent)
            annotated_path.parent.mkdir(parents=True, exist_ok=True)
            processing_arguments = (
                source_path,
                annotated_path,
                detections_file_path,
                video_path,
                annotated_video_path,
                detections_path,
                effective_confidence_threshold,
            )
            self._clear_outputs(annotated_path, detections_file_path)
            device = self.model_loader.device

            try:
                return self._process_video_file(*processing_arguments, device=device)
            except AcceleratorTrackingError:
                logger.warning(
                    "YOLO tracking on %s failed. Restarting this video on the CPU.",
                    device,
                    exc_info=True,
                )

            self._check_cancellation(annotated_path.parent)
            self._clear_outputs(annotated_path, detections_file_path)
            return self._process_video_file(*processing_arguments, device="cpu")

    @staticmethod
    def _stop_requested(directory: Path) -> bool:
        return (
            (directory / "cancel.requested").is_file()
            or (directory / "stop.requested").is_file()
        )

    def _check_cancellation(self, directory: Path) -> None:
        if self._stop_requested(directory):
            raise VideoProcessingCancelled("Video analysis was stopped.")

    @staticmethod
    def _clear_outputs(annotated_path: Path, detections_file_path: Path) -> None:
        annotated_path.unlink(missing_ok=True)
        detections_file_path.unlink(missing_ok=True)
        for filename in ("preview.jpg", "progress.json", "preview.jpg.tmp", "progress.json.tmp"):
            annotated_path.with_name(filename).unlink(missing_ok=True)

    def _process_video_file(
        self,
        source_path: Path,
        annotated_path: Path,
        detections_file_path: Path,
        video_path: str,
        annotated_video_path: str,
        detections_path: str,
        confidence_threshold: float,
        *,
        device: str,
    ) -> dict[str, object]:
        capture = cv2.VideoCapture(str(source_path))
        writer: cv2.VideoWriter | None = None
        video_model: Any | None = None
        frame_number = 0
        detection_count = 0
        tracks_by_id: dict[str, dict[str, Any]] = {}
        track_ids_by_species: dict[str, set[str]] = {}
        class_names: list[dict[str, int | str]] = []
        processing_completed = False
        last_preview_at = -math.inf
        preview_frame = 0
        last_progress_frame = 0

        try:
            if not capture.isOpened():
                raise VideoProcessingError("OpenCV could not open the stored source video.")

            source_fps = capture.get(cv2.CAP_PROP_FPS)
            fps = source_fps if math.isfinite(source_fps) and source_fps > 0 else 30.0
            reported_frame_count = capture.get(cv2.CAP_PROP_FRAME_COUNT)
            source_frame_count = int(reported_frame_count) if math.isfinite(reported_frame_count) and reported_frame_count > 0 else 0
            has_frame, frame = capture.read()

            if not has_frame:
                raise VideoProcessingError("The source video contains no readable frames.")

            frame_height, frame_width = frame.shape[:2]
            codec = "VP80" if annotated_path.suffix == ".webm" else "mp4v"
            writer = cv2.VideoWriter(
                str(annotated_path),
                cv2.CAP_FFMPEG,
                cv2.VideoWriter_fourcc(*codec),
                fps,
                (frame_width, frame_height),
            )

            if not writer.isOpened():
                raise VideoProcessingError("OpenCV could not create the annotated video.")

            try:
                video_model = self.model_loader.create_tracking_model()
                tracker = self._create_tracker()
                class_names = self.model_loader.class_names
            except Exception as exception:
                logger.exception("Could not prepare the YOLO model for video tracking.")
                raise VideoProcessingError("The configured YOLO model could not be prepared for tracking.") from exception

            class_names_by_id = {
                int(class_name["class_id"]): str(class_name["name"])
                for class_name in class_names
            }
            unclassified_labels = {
                label for label in class_names_by_id.values()
                if label.strip().casefold() == UNCLASSIFIED_FISH_LABEL
            }

            first_timestamp = capture.get(cv2.CAP_PROP_POS_MSEC) / 1000
            if not math.isfinite(first_timestamp) or first_timestamp < 0:
                first_timestamp = 0.0
            timestamp = 0.0
            previous_annotation = None
            frames_written = 0

            with detections_file_path.open("w", encoding="utf-8", newline="\n") as detections_file:
                while has_frame:
                    self._check_cancellation(annotated_path.parent)
                    frame_number += 1
                    previous_timestamp = timestamp
                    if frame_number > 1:
                        source_timestamp = capture.get(cv2.CAP_PROP_POS_MSEC) / 1000 - first_timestamp
                        timestamp = (
                            source_timestamp if math.isfinite(source_timestamp) and source_timestamp > timestamp
                            else timestamp + 1 / fps
                        )
                    try:
                        results = video_model.predict(
                            frame,
                            conf=confidence_threshold,
                            device=device,
                            verbose=False,
                        )
                        result = results[0].cpu() if results else None
                        if result is None:
                            raise VideoProcessingError("The YOLO detector returned no frame result.")

                        boxes = result.boxes
                        matches = self._track_detections(tracker, boxes, frame)
                    except (RuntimeError, ValueError) as exception:
                        if device == "cpu" or isinstance(exception, VideoProcessingError):
                            raise
                        raise AcceleratorTrackingError("Accelerated YOLO inference failed.") from exception

                    frame_detections = 0 if boxes is None else len(boxes)
                    if frame_detections > 0:
                        coordinates = boxes.xyxy.tolist()
                        class_ids = boxes.cls.int().tolist()
                        confidences = boxes.conf.tolist()
                        for index, (coordinates_for_box, class_id, confidence) in enumerate(
                            zip(coordinates, class_ids, confidences, strict=True)
                        ):
                            class_label = class_names_by_id.get(
                                int(class_id),
                                f"Unknown class {class_id}",
                            )
                            external_track_id, confirmed = matches.get(index, (None, False))
                            detection = {
                                "external_track_id": external_track_id,
                                "class_id": int(class_id),
                                "class_label": class_label,
                                "frame_number": frame_number,
                                "timestamp_seconds": round(timestamp, 3),
                                "confidence": round(float(confidence), 5),
                                "bounding_box": [round(float(value), 2) for value in coordinates_for_box],
                            }
                            detections_file.write(json.dumps(detection, allow_nan=False) + "\n")
                            detection_count += 1

                            if external_track_id is not None:
                                track = tracks_by_id.setdefault(
                                    external_track_id,
                                    {
                                        "external_track_id": external_track_id,
                                        "first_frame": frame_number,
                                        "last_frame": frame_number,
                                        "detection_count": 0,
                                        "class_counts": {},
                                    },
                                )
                                track["last_frame"] = frame_number
                                track["detection_count"] += 1
                                if class_label in unclassified_labels:
                                    if track.get("last_unclassified_frame") == frame_number:
                                        continue
                                    track["last_unclassified_frame"] = frame_number

                                class_counts = track["class_counts"]
                                class_counts[class_label] = class_counts.get(class_label, 0) + 1
                                if not confirmed:
                                    continue

                                previous_label = track.get("counted_class_label")
                                tracked_label = max(
                                    (
                                        label for label, count in class_counts.items()
                                        if label not in unclassified_labels or count >= 2
                                    ),
                                    key=class_counts.get,
                                    default=None,
                                )
                                if tracked_label is not None and tracked_label != previous_label:
                                    if previous_label is not None:
                                        previous_ids = track_ids_by_species[previous_label]
                                        previous_ids.remove(external_track_id)
                                        if not previous_ids:
                                            del track_ids_by_species[previous_label]
                                    track_ids_by_species.setdefault(tracked_label, set()).add(external_track_id)
                                    track["counted_class_label"] = tracked_label

                    annotated_frame = self._plot_frame(result, matches)
                    if previous_annotation is not None:
                        midpoint = (previous_timestamp + timestamp) / 2
                        frames_written = self._write_until(
                            writer, previous_annotation, frames_written, math.ceil(midpoint * fps), annotated_path.parent,
                        )
                    previous_annotation = annotated_frame

                    current_time = monotonic()
                    if current_time - last_preview_at >= PREVIEW_INTERVAL_SECONDS:
                        preview_frame = self._publish_preview(
                            annotated_path.parent,
                            annotated_frame,
                            frame_number,
                            source_frame_count,
                            frame_detections,
                            preview_frame,
                            track_ids_by_species,
                        )
                        last_preview_at = current_time
                        last_progress_frame = frame_number

                    has_frame, frame = capture.read()

            self._check_cancellation(annotated_path.parent)
            if frame_number < source_frame_count:
                raise IncompleteVideoError(f"Decoded {frame_number} of {source_frame_count} reported frames.")

            self._write_until(writer, annotated_frame, frames_written, round(timestamp * fps) + 1, annotated_path.parent)

            if last_progress_frame != frame_number:
                self._publish_preview(
                    annotated_path.parent,
                    annotated_frame,
                    frame_number,
                    source_frame_count,
                    frame_detections,
                    preview_frame,
                    track_ids_by_species,
                )

            self._check_cancellation(annotated_path.parent)
            summarized_tracks = []
            for track in tracks_by_id.values():
                counted_label = track.get("counted_class_label")
                summarized_tracks.append(
                    {
                        "external_track_id": track["external_track_id"],
                        "class_label": counted_label or max(track["class_counts"], key=track["class_counts"].get),
                        "first_frame": track["first_frame"],
                        "last_frame": track["last_frame"],
                        "detection_count": track["detection_count"],
                        "is_counted_as_unique": counted_label is not None,
                    }
                )

            processing_completed = True

            return {
                "video_path": video_path,
                "annotated_video_path": annotated_video_path,
                "detections_path": detections_path,
                "frames_processed": frame_number,
                "source_frame_count": source_frame_count,
                "model_sha256": self.model_loader.model_sha256,
                "counting_method_version": COUNTING_METHOD_VERSION,
                "fps": round(fps, 3),
                "confidence_threshold": confidence_threshold,
                "device": str(video_model.device or device),
                "detection_count": detection_count,
                "track_count": len(summarized_tracks),
                "class_names": class_names,
                "tracks": summarized_tracks,
            }
        finally:
            capture.release()
            if writer is not None:
                writer.release()
            del video_model
            if not processing_completed or self._stop_requested(annotated_path.parent):
                annotated_path.unlink(missing_ok=True)
                detections_file_path.unlink(missing_ok=True)
            for marker in ("cancel.requested", "stop.requested"):
                (annotated_path.parent / marker).unlink(missing_ok=True)

    @staticmethod
    def _create_tracker() -> Any:
        from ultralytics.trackers.byte_tracker import BYTETracker
        from ultralytics.utils import IterableSimpleNamespace, YAML
        from ultralytics.utils.checks import check_yaml

        return BYTETracker(IterableSimpleNamespace(**YAML.load(check_yaml("bytetrack.yaml"))))

    @staticmethod
    def _track_detections(tracker: Any, boxes: Any, frame: ndarray) -> dict[int, tuple[str, bool]]:
        if boxes is None:
            return {}

        tracker.update(boxes.numpy(), frame)
        return {
            int(track.idx): (str(track.track_id), track.is_activated)
            for track in tracker.tracked_stracks
            if track.frame_id == tracker.frame_id
        }

    @staticmethod
    def _plot_frame(result: Any, matches: dict[int, tuple[str, bool]]) -> ndarray:
        if not matches:
            return result.plot()

        import torch

        untracked_indices = [index for index in range(len(result.boxes)) if index not in matches]
        annotated = result[untracked_indices].plot() if untracked_indices else result.orig_img
        tracked = result[list(matches)]
        boxes = tracked.boxes.data
        track_ids = boxes.new_tensor([[int(track_id)] for track_id, _ in matches.values()])
        tracked.update(boxes=torch.cat((boxes[:, :4], track_ids, boxes[:, 4:]), dim=1))

        return tracked.plot(img=annotated)

    def _write_until(
        self,
        writer: cv2.VideoWriter,
        frame: ndarray,
        frames_written: int,
        target: int,
        output_directory: Path,
    ) -> int:
        # OpenCV encodes at a fixed frame rate. Sample the closest source annotation on its timeline.
        for output_frame in range(frames_written, target):
            if output_frame % 30 == 0:
                self._check_cancellation(output_directory)
            writer.write(frame)

        return max(frames_written, target)

    def _publish_preview(
        self,
        directory: Path,
        frame: ndarray,
        frame_number: int,
        source_frame_count: int,
        frame_detections: int,
        previous_preview_frame: int,
        track_ids_by_species: dict[str, set[str]],
    ) -> int:
        preview_frame = previous_preview_frame
        try:
            height, width = frame.shape[:2]
            scale = PREVIEW_MAX_SIDE / max(height, width)
            if scale < 1:
                frame = cv2.resize(
                    frame,
                    (max(1, round(width * scale)), max(1, round(height * scale))),
                    interpolation=cv2.INTER_AREA,
                )

            encoded, jpeg = cv2.imencode(".jpg", frame, [cv2.IMWRITE_JPEG_QUALITY, 80])
            if encoded:
                self._replace_preview_file(directory / "preview.jpg", jpeg.tobytes())
                preview_frame = frame_number
        except (OSError, cv2.error):
            logger.debug("Could not update the processing preview image.", exc_info=True)

        try:
            self._replace_preview_file(
                directory / "progress.json",
                json.dumps({
                    "frames_processed": frame_number,
                    "source_frame_count": source_frame_count,
                    "frame_detections": frame_detections,
                    "preview_frame": preview_frame,
                    "species_counts": [
                        {
                            "class_label": label,
                            "count": len(track_ids),
                            "track_ids": sorted(islice(track_ids, PREVIEW_TRACK_ID_LIMIT), key=int),
                        }
                        for label, track_ids in sorted(track_ids_by_species.items())
                    ],
                }).encode("utf-8"),
            )
        except OSError:
            logger.debug("Could not update processing preview progress.", exc_info=True)

        return preview_frame

    @staticmethod
    def _replace_preview_file(path: Path, content: bytes) -> None:
        temporary = path.with_name(path.name + ".tmp")
        temporary.write_bytes(content)
        temporary.replace(path)

    def _resolve_storage_path(self, relative_path: str) -> Path:
        path = Path(relative_path)

        if path.is_absolute():
            raise InvalidProcessingPath("Video processing paths must be relative to private storage.")

        try:
            resolved_path = (self.storage_root / path).resolve()
            resolved_path.relative_to(self.storage_root)
        except (OSError, RuntimeError, ValueError) as exception:
            raise InvalidProcessingPath("Video processing paths must stay inside private storage.") from exception

        if resolved_path == self.storage_root:
            raise InvalidProcessingPath("A file path is required inside private storage.")

        return resolved_path
