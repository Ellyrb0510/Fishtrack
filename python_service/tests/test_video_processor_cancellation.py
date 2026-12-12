from pathlib import Path
from tempfile import TemporaryDirectory
from unittest import TestCase
from unittest.mock import Mock, patch

from fastapi import HTTPException
from numpy import zeros

from main import ProcessVideoRequest, process_video
from model_loader import ModelLoader
from video_processor import VideoProcessor


class VideoProcessorCancellationTests(TestCase):
    def test_cancellation_stops_before_the_next_frame_and_cleans_partial_outputs(self) -> None:
        self._assert_stops_before_next_frame("cancel.requested")

    def test_failed_run_signal_stops_before_the_next_frame_and_cleans_partial_outputs(self) -> None:
        self._assert_stops_before_next_frame("stop.requested")

    def _assert_stops_before_next_frame(self, marker: str) -> None:
        with TemporaryDirectory() as directory:
            storage = Path(directory)
            source = storage / "videos" / "source.mp4"
            source.parent.mkdir()
            source.write_bytes(b"original video")
            output = storage / "processing" / "jobs" / "1"
            annotated = output / "annotated.mp4"
            detections = output / "detections.jsonl"
            frame = zeros((32, 32, 3), dtype="uint8")
            capture = Mock(
                isOpened=Mock(return_value=True),
                get=Mock(return_value=2),
                read=Mock(side_effect=[(True, frame), (True, frame)]),
            )
            result = Mock(boxes=None, plot=Mock(return_value=frame))
            result.cpu.return_value = result

            def request_cancellation(*args, **kwargs):
                (output / marker).touch()
                return [result]

            model = Mock(device="cpu", predict=Mock(side_effect=request_cancellation))
            writer = Mock(isOpened=Mock(return_value=True))

            def open_writer(*args):
                annotated.write_bytes(b"partial analysis")
                return writer

            loader = ModelLoader()
            processor = VideoProcessor(loader, storage)
            request = ProcessVideoRequest(
                video_path="videos/source.mp4",
                annotated_video_path="processing/jobs/1/annotated.mp4",
                detections_path="processing/jobs/1/detections.jsonl",
            )

            with (
                patch("main.video_processor", processor),
                patch("main.model_loader.model", model),
                patch.object(loader, "create_tracking_model", return_value=model),
                patch("video_processor.cv2.VideoCapture", return_value=capture),
                patch("video_processor.cv2.VideoWriter", side_effect=open_writer),
                self.assertRaises(HTTPException) as cancelled,
            ):
                process_video(request)

            self.assertEqual(cancelled.exception.status_code, 409)
            self.assertEqual(model.predict.call_count, 1)
            capture.release.assert_called_once()
            writer.release.assert_called_once()
            self.assertFalse(annotated.exists())
            self.assertFalse(detections.exists())
            self.assertFalse((output / marker).exists())
            self.assertEqual(source.read_bytes(), b"original video")
