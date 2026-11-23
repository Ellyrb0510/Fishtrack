from pathlib import Path
from tempfile import TemporaryDirectory
from time import monotonic, sleep
from unittest import TestCase

import cv2
import numpy as np

from browser_preview import BrowserPreview


class BrowserPreviewTests(TestCase):
    def test_avi_preview_preserves_frames_and_original_file(self) -> None:
        with TemporaryDirectory() as directory:
            root = Path(directory)
            source = root / 'videos' / 'sample.avi'
            source.parent.mkdir()
            writer = cv2.VideoWriter(str(source), cv2.VideoWriter_fourcc(*'MJPG'), 5, (64, 48))
            self.assertTrue(writer.isOpened())
            for number in range(5):
                writer.write(np.full((48, 64, 3), number * 20, dtype=np.uint8))
            writer.release()
            size = source.stat().st_size
            preview = BrowserPreview(root)

            self.assertEqual('preparing', preview.prepare('videos/sample.avi'))
            deadline = monotonic() + 5
            status = preview.prepare('videos/sample.avi')
            while status == 'preparing' and monotonic() < deadline:
                sleep(0.02)
                status = preview.prepare('videos/sample.avi')

            self.assertEqual('ready', status)
            self.assertEqual(size, source.stat().st_size)
            capture = cv2.VideoCapture(str(source.with_name(source.name + '.browser.webm')))
            try:
                self.assertEqual(5, int(capture.get(cv2.CAP_PROP_FRAME_COUNT)))
                self.assertTrue(capture.read()[0])
            finally:
                capture.release()
