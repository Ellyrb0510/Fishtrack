import json
from pathlib import Path
from tempfile import TemporaryDirectory
from unittest import TestCase
from unittest.mock import MagicMock, Mock, patch

import cv2
from numpy import zeros
from torch import tensor
from ultralytics.engine.results import Results

from model_loader import ModelLoader
from video_processor import IncompleteVideoError, VideoProcessor


class VideoProcessorPreviewTests(TestCase):
    def test_early_decode_failure_discards_partial_outputs(self) -> None:
        with TemporaryDirectory() as directory:
            storage = Path(directory)
            source = storage / "videos" / "source.avi"
            source.parent.mkdir()
            source.touch()
            frame = zeros((32, 32, 3), dtype="uint8")
            capture = Mock(
                isOpened=Mock(return_value=True),
                get=Mock(side_effect=lambda key: 24 if key == cv2.CAP_PROP_FRAME_COUNT else 10),
                read=Mock(side_effect=[(True, frame), (False, None)]),
            )
            prediction = Mock(boxes=None, plot=Mock(return_value=frame))
            prediction.cpu.return_value = prediction
            loader = ModelLoader()
            model = Mock(predict=Mock(return_value=[prediction]))
            processor = VideoProcessor(loader, storage)
            output = storage / "processing" / "jobs" / "1"

            with (
                patch.object(loader, "create_tracking_model", return_value=model),
                patch("video_processor.cv2.VideoCapture", return_value=capture),
                self.assertRaisesRegex(IncompleteVideoError, "1 of 24"),
            ):
                processor.process("videos/source.avi", "processing/jobs/1/annotated.mp4", "processing/jobs/1/detections.jsonl")

            self.assertTrue(source.exists())
            self.assertFalse((output / "annotated.mp4").exists())
            self.assertFalse((output / "detections.jsonl").exists())

    def test_live_species_counts_follow_unique_tracks_and_match_final_labels(self) -> None:
        with TemporaryDirectory() as directory:
            storage = Path(directory)
            source = storage / "videos" / "source.mp4"
            source.parent.mkdir()
            source.touch()
            progress_path = storage / "processing" / "jobs" / "1" / "progress.json"
            frame = zeros((32, 32, 3), dtype="uint8")
            frame_predictions = [
                ([0, 2], [10, 30]),
                ([0, 2, 1, 2, 2], [10, 20, 2, 40, 40]),
                ([1, 1], [10, 30]),
                ([1, 2], [10, 20]),
                ([1, 2], [10, 50]),
                ([0], None),
            ]
            snapshots = {}
            capture = Mock(
                isOpened=Mock(return_value=True),
                get=Mock(return_value=len(frame_predictions)),
                read=Mock(side_effect=[(True, frame) for _ in frame_predictions] + [(False, None)]),
            )
            model = Mock(device="cpu")

            def predict(*args, **kwargs):
                index = model.predict.call_count - 1
                if progress_path.exists():
                    progress = json.loads(progress_path.read_text(encoding="utf-8"))
                    snapshots[progress["frames_processed"]] = progress["species_counts"]

                class_ids, _ = frame_predictions[index]
                boxes = MagicMock()
                boxes.__len__.return_value = len(class_ids)
                boxes.xyxy.tolist.return_value = [[0, 0, 16, 16]] * len(class_ids)
                boxes.cls.int.return_value.tolist.return_value = class_ids
                boxes.conf.tolist.return_value = [0.95] * len(class_ids)
                result = Mock(boxes=boxes, plot=Mock(return_value=frame))
                result.cpu.return_value = result
                return [result]

            model.predict.side_effect = predict
            loader = ModelLoader()
            loader.class_names = [
                {"class_id": 0, "name": "Spiny Chromis"},
                {"class_id": 1, "name": "Peacock Grouper"},
                {"class_id": 2, "name": "Unclassified Fish"},
            ]
            processor = VideoProcessor(loader, storage)

            with (
                patch.object(loader, "create_tracking_model", return_value=model),
                patch("video_processor.cv2.VideoCapture", return_value=capture),
                patch("video_processor.cv2.VideoWriter", return_value=Mock(isOpened=Mock(return_value=True))),
                patch.object(processor, "_track_detections", side_effect=[
                    {index: (str(track_id), True) for index, track_id in enumerate(track_ids or [])}
                    for _, track_ids in frame_predictions
                ]),
                patch.object(processor, "_plot_frame", return_value=frame),
                patch("video_processor.monotonic", side_effect=[0.0, 1.0, 1.1, 2.0, 3.0, 3.1]),
            ):
                response = processor.process(
                    "videos/source.mp4",
                    "processing/jobs/1/annotated.mp4",
                    "processing/jobs/1/detections.jsonl",
                )

            self.assertEqual(snapshots[2], [
                {"class_label": "Peacock Grouper", "count": 1, "track_ids": ["2"]},
                {"class_label": "Spiny Chromis", "count": 1, "track_ids": ["10"]},
            ])
            self.assertEqual(snapshots[4], [
                {"class_label": "Peacock Grouper", "count": 2, "track_ids": ["2", "30"]},
                {"class_label": "Spiny Chromis", "count": 1, "track_ids": ["10"]},
                {"class_label": "Unclassified Fish", "count": 1, "track_ids": ["20"]},
            ])
            final_progress = json.loads(progress_path.read_text(encoding="utf-8"))
            self.assertEqual(final_progress["frames_processed"], 6)
            self.assertEqual(final_progress["frame_detections"], 1)
            self.assertEqual(final_progress["species_counts"], [
                {"class_label": "Peacock Grouper", "count": 3, "track_ids": ["2", "10", "30"]},
                {"class_label": "Unclassified Fish", "count": 1, "track_ids": ["20"]},
            ])
            self.assertEqual(
                {
                    track["external_track_id"]: (track["class_label"], track["is_counted_as_unique"])
                    for track in response["tracks"]
                },
                {
                    "2": ("Peacock Grouper", True),
                    "10": ("Peacock Grouper", True),
                    "20": ("Unclassified Fish", True),
                    "30": ("Peacock Grouper", True),
                    "40": ("Unclassified Fish", False),
                    "50": ("Unclassified Fish", False),
                },
            )

    def test_raw_detections_and_pending_track_observations_use_source_timestamps(self) -> None:
        with TemporaryDirectory() as directory:
            storage = Path(directory)
            source = storage / "videos" / "source.mp4"
            source.parent.mkdir()
            source.touch()
            frame = zeros((32, 32, 3), dtype="uint8")
            presentation_times = iter([0, 20, 160])
            capture = Mock(
                isOpened=Mock(return_value=True),
                get=Mock(side_effect=lambda key: {
                    cv2.CAP_PROP_FPS: lambda: 25,
                    cv2.CAP_PROP_FRAME_COUNT: lambda: 3,
                    cv2.CAP_PROP_POS_MSEC: lambda: next(presentation_times),
                }[key]()),
                read=Mock(side_effect=[(True, frame)] * 3 + [(False, None)]),
            )
            names = {0: "Peacock Grouper", 1: "Unclassified Fish"}
            predictions = [
                [Results(frame, "source.mp4", names, boxes=tensor([
                    [1, 1, 6, 6, 0.9, 0], [19, 19, 26, 26, score, 1],
                ]))]
                for score in (0.20, 0.90, 0.90)
            ]
            model = Mock(device="cpu", predict=Mock(side_effect=predictions))
            loader = ModelLoader()
            loader.class_names = [{"class_id": index, "name": name} for index, name in names.items()]
            processor = VideoProcessor(loader, storage)
            detections = "processing/jobs/1/detections.jsonl"
            writer = Mock(isOpened=Mock(return_value=True))

            with (
                patch.object(loader, "create_tracking_model", return_value=model),
                patch("video_processor.cv2.VideoCapture", return_value=capture),
                patch("video_processor.cv2.VideoWriter", return_value=writer),
            ):
                result = processor.process("videos/source.mp4", "processing/jobs/1/annotated.mp4", detections, 0.15)

            rows = map(json.loads, (storage / detections).read_text(encoding="utf-8").splitlines())
            observations = [row for row in rows if row["class_id"] == 1]
            self.assertEqual(result["detection_count"], 6)
            self.assertEqual([row["timestamp_seconds"] for row in observations], [0, 0.02, 0.16])
            self.assertEqual(result["frames_processed"], 3)
            self.assertEqual(writer.write.call_count, 5)
            self.assertEqual([row["external_track_id"] for row in observations], [None, "2", "2"])
            unclassified = next(track for track in result["tracks"] if track["class_label"] == "Unclassified Fish")
            self.assertEqual(unclassified["detection_count"], 2)
            self.assertTrue(unclassified["is_counted_as_unique"])

    def test_live_preview_bounds_track_id_samples_without_losing_counts(self) -> None:
        with TemporaryDirectory() as directory:
            storage = Path(directory)
            processor = VideoProcessor(ModelLoader(), storage)
            frame = zeros((32, 32, 3), dtype="uint8")

            processor._publish_preview(storage, frame, 50, 100, 1, 0, {"Peacock Grouper": {str(i) for i in range(100)}})

            counts = json.loads((storage / "progress.json").read_text(encoding="utf-8"))["species_counts"]
            self.assertEqual(counts[0]["count"], 100)
            self.assertEqual(len(counts[0]["track_ids"]), 12)
