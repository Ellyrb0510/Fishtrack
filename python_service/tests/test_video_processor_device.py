from pathlib import Path
from tempfile import TemporaryDirectory
from unittest import TestCase
from unittest.mock import Mock, patch

from numpy import zeros

from model_loader import ModelLoader
from video_processor import VideoProcessor


class VideoProcessorDeviceTests(TestCase):
    def test_gpu_failure_restarts_the_video_with_a_fresh_cpu_tracker(self) -> None:
        with TemporaryDirectory() as directory:
            storage = Path(directory)
            source = storage / "videos" / "source.mp4"
            source.parent.mkdir()
            source.touch()
            output = storage / "processing" / "jobs" / "1"
            progress_path = output / "progress.json"
            frame = zeros((32, 32, 3), dtype="uint8")

            def open_video(_: str) -> Mock:
                return Mock(
                    isOpened=Mock(return_value=True),
                    get=Mock(return_value=2),
                    read=Mock(side_effect=[(True, frame), (True, frame), (False, None)]),
                )

            result = Mock(boxes=None, plot=Mock(return_value=frame))
            result.cpu.return_value = result
            gpu_model = Mock(device="cuda:0")

            def predict_on_gpu(*args, **kwargs):
                if gpu_model.predict.call_count == 2:
                    self.assertTrue(progress_path.exists())
                    raise RuntimeError("GPU out of memory")
                return [result]

            gpu_model.predict.side_effect = predict_on_gpu
            cpu_model = Mock(device="cpu")

            def predict_on_cpu(*args, **kwargs):
                if cpu_model.predict.call_count == 1:
                    self.assertFalse(progress_path.exists())
                return [result]

            cpu_model.predict.side_effect = predict_on_cpu
            loader = ModelLoader()
            loader.device = "cuda:0"
            processor = VideoProcessor(loader, storage)

            with (
                patch.object(loader, "create_tracking_model", side_effect=[gpu_model, cpu_model]) as create_model,
                patch("video_processor.cv2.VideoCapture", side_effect=open_video) as capture,
                patch("video_processor.cv2.VideoWriter", return_value=Mock(isOpened=Mock(return_value=True))),
                self.assertLogs("video_processor", level="WARNING"),
            ):
                response = processor.process(
                    "videos/source.mp4",
                    "processing/jobs/1/annotated.mp4",
                    "processing/jobs/1/detections.jsonl",
                )

            self.assertEqual(create_model.call_count, 2)
            self.assertEqual(capture.call_count, 2)
            self.assertEqual([call.kwargs["device"] for call in gpu_model.predict.call_args_list], ["cuda:0"] * 2)
            self.assertEqual([call.kwargs["device"] for call in cpu_model.predict.call_args_list], ["cpu"] * 2)
            self.assertEqual(response["device"], "cpu")
            self.assertEqual(response["frames_processed"], 2)
