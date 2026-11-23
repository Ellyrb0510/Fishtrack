from unittest import TestCase
from unittest.mock import patch

from fastapi import HTTPException
from pydantic import ValidationError

from main import ProcessVideoRequest, process_video


class ProcessVideoRequestTests(TestCase):
    def test_accepts_a_confidence_threshold_for_the_processing_run(self) -> None:
        request = ProcessVideoRequest(
            video_path="videos/source.mp4",
            annotated_video_path="processing/jobs/1/annotated.mp4",
            detections_path="processing/jobs/1/detections.jsonl",
            confidence_threshold=0.375,
        )

        self.assertEqual(request.confidence_threshold, 0.375)

    def test_rejects_a_confidence_threshold_outside_the_supported_range(self) -> None:
        with self.assertRaises(ValidationError):
            ProcessVideoRequest(
                video_path="videos/source.mp4",
                annotated_video_path="processing/jobs/1/annotated.mp4",
                detections_path="processing/jobs/1/detections.jsonl",
                confidence_threshold=1.5,
            )

    def test_memory_exhaustion_has_a_specific_service_error(self) -> None:
        request = ProcessVideoRequest(
            video_path="videos/source.mp4",
            annotated_video_path="processing/jobs/1/annotated.webm",
            detections_path="processing/jobs/1/detections.jsonl",
        )

        with (
            patch("main.model_loader.model", object()),
            patch("main.video_processor.process", side_effect=RuntimeError("DefaultCPUAllocator: not enough memory")),
            self.assertLogs("main", level="ERROR"),
            self.assertRaises(HTTPException) as failure,
        ):
            process_video(request)

        self.assertEqual(failure.exception.status_code, 503)
        self.assertEqual(failure.exception.detail, {"code": "analysis_memory_exhausted"})
