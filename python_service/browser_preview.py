import logging
import math
from pathlib import Path
from threading import Lock, Thread
from time import monotonic

import cv2


logger = logging.getLogger(__name__)


class BrowserPreview:
    def __init__(self, storage_root: Path) -> None:
        self.storage_root = storage_root.resolve()
        self._lock = Lock()
        self._converting_source: Path | None = None
        self._failures: dict[Path, float] = {}

    def prepare(self, video_path: str) -> str:
        source = (self.storage_root / video_path).resolve()
        parts = source.relative_to(self.storage_root).parts
        if len(parts) < 2 or parts[0] != 'videos' or not source.is_file():
            raise ValueError('The stored source video is missing.')

        output = source.with_name(source.name + '.browser.webm')
        with self._lock:
            if output.is_file():
                return 'ready'

            now = monotonic()
            self._failures = {path: until for path, until in self._failures.items() if until > now}
            if source in self._failures:
                return 'failed'

            if self._converting_source is not None:
                return 'preparing' if source == self._converting_source else 'busy'

            Thread(target=self._convert, args=(source, output), daemon=True).start()
            self._converting_source = source

            return 'preparing'

    def _convert(self, source: Path, output: Path) -> None:
        temporary = source.with_name(source.name + '.converting.webm')
        try:
            self._write_preview(source, temporary)
            if temporary.stat().st_size == 0:
                raise ValueError('The browser preview file is empty.')
            if source.is_file():
                temporary.replace(output)
                if not source.is_file():
                    output.unlink(missing_ok=True)
        except Exception:
            logger.exception('Could not prepare a browser video preview.')
            with self._lock:
                self._failures[source] = monotonic() + 60
        finally:
            try:
                temporary.unlink(missing_ok=True)
            except OSError:
                logger.warning('Could not remove an incomplete browser preview.', exc_info=True)
            with self._lock:
                self._converting_source = None

    @staticmethod
    def _write_preview(source: Path, destination: Path) -> None:
        capture = cv2.VideoCapture(str(source))
        writer = None
        try:
            readable, frame = capture.read()
            if not readable:
                raise ValueError('The source has no readable video frames.')

            height, width = frame.shape[:2]
            scale = min(1.0, 960 / max(height, width))
            size = (max(2, round(width * scale) // 2 * 2), max(2, round(height * scale) // 2 * 2))
            source_fps = capture.get(cv2.CAP_PROP_FPS)
            fps = source_fps if math.isfinite(source_fps) and source_fps > 0 else 30.0
            reported_frames = capture.get(cv2.CAP_PROP_FRAME_COUNT)
            writer = cv2.VideoWriter(
                str(destination), cv2.CAP_FFMPEG, cv2.VideoWriter_fourcc(*'VP80'), fps, size
            )
            if not writer.isOpened():
                raise ValueError('The browser preview encoder could not be opened.')

            decoded_frames = 0
            while readable:
                if (frame.shape[1], frame.shape[0]) != size:
                    frame = cv2.resize(frame, size, interpolation=cv2.INTER_AREA)
                writer.write(frame)
                decoded_frames += 1
                readable, frame = capture.read()

            if math.isfinite(reported_frames) and decoded_frames < int(reported_frames):
                raise ValueError(f'Decoded {decoded_frames} of {int(reported_frames)} reported frames.')
        finally:
            capture.release()
            if writer is not None:
                writer.release()
