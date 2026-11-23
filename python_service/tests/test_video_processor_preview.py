import json
from pathlib import Path
from tempfile import TemporaryDirectory
from unittest import TestCase
from unittest.mock import MagicMock, Mock, patch

from numpy import zeros

from model_loader import ModelLoader
from video_processor import VideoProcessor


class VideoProcessorPreviewTests(TestCase):
    def test_live_species_counts_follow_unique_tracks_and_match_final_labels(self) -> None:
        with TemporaryDirectory() as directory:
            storage = Path(directory)
            source = storage / "videos" / "source.mp4"
            source.parent.mkdir()
            source.touch()
            progress_path = storage / "processing" / "jobs" / "1" / "progress.json"
            frame = zeros((32, 32, 3), dtype="uint8")
            frame_predictions = [
                ([0], [10]),
                ([0, 2, 1], [10, 20, 2]),
                ([1], [10]),
                ([1], [10]),
                ([1], [10]),
                ([0], None),
            ]
            snapshots = {}
            capture = Mock(
                isOpened=Mock(return_value=True),
                get=Mock(return_value=len(frame_predictions)),
                read=Mock(side_effect=[(True, frame) for _ in frame_predictions] + [(False, None)]),
            )
            model = Mock(device="cpu")

            def track(*args, **kwargs):
                index = model.track.call_count - 1
                if progress_path.exists():
                    progress = json.loads(progress_path.read_text(encoding="utf-8"))
                    snapshots[progress["frames_processed"]] = progress["species_counts"]

                class_ids, track_ids = frame_predictions[index]
                boxes = MagicMock()
                boxes.__len__.return_value = len(class_ids)
                boxes.xyxy.tolist.return_value = [[0, 0, 16, 16]] * len(class_ids)
                boxes.cls.int.return_value.tolist.return_value = class_ids
                boxes.conf.tolist.return_value = [0.95] * len(class_ids)
                if track_ids is None:
                    boxes.id = None
                else:
                    boxes.id.int.return_value.tolist.return_value = track_ids
                result = Mock(boxes=boxes, plot=Mock(return_value=frame))
                result.cpu.return_value = result
                return [result]

            model.track.side_effect = track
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
                {"class_label": "Unclassified Fish", "count": 1, "track_ids": ["20"]},
            ])
            self.assertEqual(snapshots[4], snapshots[2])
            final_progress = json.loads(progress_path.read_text(encoding="utf-8"))
            self.assertEqual(final_progress["frames_processed"], 6)
            self.assertEqual(final_progress["frame_detections"], 1)
            self.assertEqual(final_progress["species_counts"], [
                {"class_label": "Peacock Grouper", "count": 2, "track_ids": ["2", "10"]},
                {"class_label": "Unclassified Fish", "count": 1, "track_ids": ["20"]},
            ])
            self.assertEqual(
                {track["external_track_id"]: track["class_label"] for track in response["tracks"]},
                {"10": "Peacock Grouper", "20": "Unclassified Fish", "2": "Peacock Grouper"},
            )
