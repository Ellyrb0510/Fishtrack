import json
import logging
import math
import os
from dataclasses import dataclass
from pathlib import Path
from typing import Any

import cv2
from numpy import ndarray

from model_loader import ModelLoader
from video_processor import (
    IncompleteVideoError,
    InvalidProcessingPath,
    VideoProcessingCancelled,
    VideoProcessingError,
    VideoProcessor,
)


logger = logging.getLogger(__name__)
ROBOFLOW_COUNTING_METHOD_VERSION = 'roboflow-iou-v1'
TRACKING_IOU_THRESHOLD = 0.3
TRACKING_MAX_GAP_FRAMES = 30


@dataclass
class _Track:
    external_track_id: str
    class_label: str
    first_frame: int
    last_frame: int
    detection_count: int
    bounding_box: tuple[float, float, float, float]


class RoboflowVideoProcessor(VideoProcessor):
    def __init__(self, model_loader: ModelLoader, storage_root: Path) -> None:
        super().__init__(model_loader, storage_root)

        from inference_sdk import InferenceHTTPClient

        self.client = InferenceHTTPClient(
            api_url=os.getenv("ROBOFLOW_API_URL", "https://serverless.roboflow.com").strip(),
            api_key=os.environ["ROBOFLOW_API_KEY"].strip(),
        )
        self.workspace = os.environ["ROBOFLOW_WORKSPACE"].strip()
        self.workflow = os.environ["ROBOFLOW_WORKFLOW"].strip()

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
        if len(source_parts) < 2 or source_parts[0] != 'videos':
            raise InvalidProcessingPath("The source video must be under private videos.")

        if (
            len(output_parts) != 4
            or output_parts[:2] != ('processing', 'jobs')
            or not output_parts[2].isascii()
            or not output_parts[2].isdigit()
            or output_parts[3] not in ('annotated.webm', 'annotated.mp4')
            or detections_file_path != annotated_path.with_name('detections.jsonl')
        ):
            raise InvalidProcessingPath("Both outputs must belong to the same processing job.")

        if not source_path.is_file():
            raise VideoProcessingError("The stored source video could not be found.")

        with self._processing_lock:
            self._check_cancellation(annotated_path.parent)
            annotated_path.parent.mkdir(parents=True, exist_ok=True)
            self._clear_outputs(annotated_path, detections_file_path)

            try:
                return self._process_video_file(
                    source_path,
                    annotated_path,
                    detections_file_path,
                    video_path,
                    annotated_video_path,
                    detections_path,
                    effective_confidence_threshold,
                )
            except (VideoProcessingCancelled, IncompleteVideoError):
                raise
            except Exception:
                annotated_path.unlink(missing_ok=True)
                detections_file_path.unlink(missing_ok=True)
                raise

    def _process_video_file(
        self,
        source_path: Any,
        annotated_path: Any,
        detections_file_path: Any,
        video_path: str,
        annotated_video_path: str,
        detections_path: str,
        confidence_threshold: float,
    ) -> dict[str, object]:
        capture = cv2.VideoCapture(str(source_path))
        writer: cv2.VideoWriter | None = None
        frame_number = 0
        detection_count = 0
        tracks: dict[str, _Track] = {}
        class_ids_by_label: dict[str, int] = {}
        processing_completed = False
        previous_preview_frame = 0
        track_ids_by_species: dict[str, set[str]] = {}

        try:
            if not capture.isOpened():
                raise VideoProcessingError("OpenCV could not open the stored source video.")

            source_fps = capture.get(cv2.CAP_PROP_FPS)
            fps = source_fps if math.isfinite(source_fps) and source_fps > 0 else 30.0
            reported_frame_count = capture.get(cv2.CAP_PROP_FRAME_COUNT)
            source_frame_count = (
                int(reported_frame_count)
                if math.isfinite(reported_frame_count) and reported_frame_count > 0
                else 0
            )

            has_frame, frame = capture.read()
            if not has_frame:
                raise VideoProcessingError("The source video contains no readable frames.")

            frame_height, frame_width = frame.shape[:2]
            codec = 'VP80' if annotated_path.suffix == '.webm' else 'mp4v'
            writer = cv2.VideoWriter(
                str(annotated_path),
                cv2.CAP_FFMPEG,
                cv2.VideoWriter_fourcc(*codec),
                fps,
                (frame_width, frame_height),
            )
            if not writer.isOpened():
                raise VideoProcessingError("OpenCV could not create the annotated video.")

            timestamp = 0.0
            with detections_file_path.open('w', encoding='utf-8', newline='\n') as detections_file:
                while has_frame:
                    self._check_cancellation(annotated_path.parent)
                    frame_number += 1
                    if frame_number > 1:
                        timestamp = (frame_number - 1) / fps

                    predictions = self._infer_frame(frame)
                    frame_detections = []
                    annotated_frame = frame.copy()

                    for prediction in predictions:
                        confidence = prediction['confidence']
                        if confidence < confidence_threshold:
                            continue

                        class_label = prediction['class_label']
                        class_id = class_ids_by_label.setdefault(
                            class_label,
                            len(class_ids_by_label),
                        )
                        bounding_box = prediction['bounding_box']
                        external_track_id = self._assign_track(
                            tracks,
                            class_label,
                            bounding_box,
                            frame_number,
                        )
                        track = tracks[external_track_id]
                        track_ids_by_species.setdefault(class_label, set()).add(external_track_id)
                        detection = {
                            'external_track_id': external_track_id,
                            'class_id': class_id,
                            'class_label': class_label,
                            'frame_number': frame_number,
                            'timestamp_seconds': round(timestamp, 3),
                            'confidence': round(confidence, 5),
                            'bounding_box': [round(value, 2) for value in bounding_box],
                        }
                        detections_file.write(json.dumps(detection, allow_nan=False) + '\n')
                        frame_detections.append(detection)
                        detection_count += 1
                        self._draw_prediction(annotated_frame, detection)

                    writer.write(annotated_frame)
                    if frame_number == 1 or frame_number % max(1, round(fps)) == 0:
                        previous_preview_frame = self._publish_preview(
                            annotated_path.parent,
                            annotated_frame,
                            frame_number,
                            source_frame_count,
                            len(frame_detections),
                            previous_preview_frame,
                            track_ids_by_species,
                        )

                    has_frame, frame = capture.read()

            if source_frame_count and frame_number < source_frame_count:
                raise IncompleteVideoError(
                    f'Decoded {frame_number} of {source_frame_count} reported frames.'
                )

            if previous_preview_frame != frame_number:
                self._publish_preview(
                    annotated_path.parent,
                    annotated_frame,
                    frame_number,
                    source_frame_count,
                    len(frame_detections),
                    previous_preview_frame,
                    track_ids_by_species,
                )

            processing_completed = True
            class_names = [
                {'class_id': class_id, 'name': class_label}
                for class_label, class_id in sorted(class_ids_by_label.items(), key=lambda item: item[1])
            ]
            summarized_tracks = [
                {
                    'external_track_id': track.external_track_id,
                    'class_label': track.class_label,
                    'first_frame': track.first_frame,
                    'last_frame': track.last_frame,
                    'detection_count': track.detection_count,
                    'is_counted_as_unique': True,
                }
                for track in tracks.values()
            ]

            return {
                'video_path': video_path,
                'annotated_video_path': annotated_video_path,
                'detections_path': detections_path,
                'frames_processed': frame_number,
                'source_frame_count': source_frame_count or frame_number,
                'model_sha256': self.model_loader.model_sha256,
                "counting_method_version": ROBOFLOW_COUNTING_METHOD_VERSION,
                'fps': round(fps, 3),
                'confidence_threshold': confidence_threshold,
                "device": "roboflow-cloud",
                'detection_count': detection_count,
                'track_count': len(summarized_tracks),
                'class_names': class_names,
                'tracks': summarized_tracks,
            }
        finally:
            capture.release()
            if writer is not None:
                writer.release()
            if not processing_completed or self._stop_requested(annotated_path.parent):
                annotated_path.unlink(missing_ok=True)
                detections_file_path.unlink(missing_ok=True)
            for marker in ('cancel.requested', 'stop.requested'):
                (annotated_path.parent / marker).unlink(missing_ok=True)

    def _infer_frame(self, frame: ndarray) -> list[dict[str, object]]:
        result = self.client.run_workflow(
            workspace_name=self.workspace,
            workflow_id=self.workflow,
            images={'image': frame},
        )

        return self._extract_predictions(result, frame.shape[1], frame.shape[0])

    @classmethod
    def _extract_predictions(
        cls,
        payload: Any,
        frame_width: int,
        frame_height: int,
    ) -> list[dict[str, object]]:
        candidates: list[dict[str, object]] = []

        def visit(value: Any) -> None:
            if isinstance(value, dict):
                normalized = cls._normalize_prediction(value, frame_width, frame_height)
                if normalized is not None:
                    candidates.append(normalized)
                    return
                for child in value.values():
                    visit(child)
            elif isinstance(value, list):
                for child in value:
                    visit(child)

        visit(payload)
        return candidates

    @staticmethod
    def _normalize_prediction(
        prediction: dict[str, Any],
        frame_width: int,
        frame_height: int,
    ) -> dict[str, object] | None:
        class_label = prediction.get('class') or prediction.get('class_name') or prediction.get('label')
        confidence = prediction.get('confidence', prediction.get('score'))
        if not isinstance(class_label, str) or not class_label.strip() or not isinstance(confidence, (int, float)):
            return None

        confidence_value = float(confidence)
        if confidence_value > 1:
            confidence_value /= 100

        if all(key in prediction for key in ('x', 'y', 'width', 'height')):
            x = float(prediction['x'])
            y = float(prediction['y'])
            width = float(prediction['width'])
            height = float(prediction['height'])
            bounding_box = (x - width / 2, y - height / 2, x + width / 2, y + height / 2)
        elif isinstance(prediction.get('bbox'), (list, tuple)) and len(prediction['bbox']) == 4:
            bounding_box = tuple(float(value) for value in prediction['bbox'])
        else:
            return None

        x1, y1, x2, y2 = bounding_box
        x1 = max(0.0, min(float(frame_width), x1))
        y1 = max(0.0, min(float(frame_height), y1))
        x2 = max(0.0, min(float(frame_width), x2))
        y2 = max(0.0, min(float(frame_height), y2))
        if x2 <= x1 or y2 <= y1 or not math.isfinite(confidence_value):
            return None

        return {
            'class_label': class_label.strip(),
            'confidence': max(0.0, min(1.0, confidence_value)),
            'bounding_box': (x1, y1, x2, y2),
        }

    @staticmethod
    def _assign_track(
        tracks: dict[str, _Track],
        class_label: str,
        bounding_box: tuple[float, float, float, float],
        frame_number: int,
    ) -> str:
        best_track: _Track | None = None
        best_iou = TRACKING_IOU_THRESHOLD
        for track in tracks.values():
            if track.class_label != class_label or frame_number - track.last_frame > TRACKING_MAX_GAP_FRAMES:
                continue

            overlap = RoboflowVideoProcessor._intersection_over_union(track.bounding_box, bounding_box)
            if overlap > best_iou:
                best_iou = overlap
                best_track = track

        if best_track is None:
            external_track_id = str(len(tracks) + 1)
            tracks[external_track_id] = _Track(
                external_track_id=external_track_id,
                class_label=class_label,
                first_frame=frame_number,
                last_frame=frame_number,
                detection_count=1,
                bounding_box=bounding_box,
            )
            return external_track_id

        best_track.last_frame = frame_number
        best_track.detection_count += 1
        best_track.bounding_box = bounding_box
        return best_track.external_track_id

    @staticmethod
    def _intersection_over_union(
        first: tuple[float, float, float, float],
        second: tuple[float, float, float, float],
    ) -> float:
        x1 = max(first[0], second[0])
        y1 = max(first[1], second[1])
        x2 = min(first[2], second[2])
        y2 = min(first[3], second[3])
        intersection = max(0.0, x2 - x1) * max(0.0, y2 - y1)
        first_area = max(0.0, first[2] - first[0]) * max(0.0, first[3] - first[1])
        second_area = max(0.0, second[2] - second[0]) * max(0.0, second[3] - second[1])
        union = first_area + second_area - intersection

        return intersection / union if union > 0 else 0.0

    @staticmethod
    def _draw_prediction(frame: ndarray, detection: dict[str, object]) -> None:
        x1, y1, x2, y2 = (int(round(value)) for value in detection['bounding_box'])
        label = f"{detection['class_label']} {float(detection['confidence']):.2f}"
        cv2.rectangle(frame, (x1, y1), (x2, y2), (0, 220, 180), 2)
        cv2.putText(
            frame,
            label,
            (x1, max(20, y1 - 8)),
            cv2.FONT_HERSHEY_SIMPLEX,
            0.55,
            (0, 220, 180),
            2,
            cv2.LINE_AA,
        )
