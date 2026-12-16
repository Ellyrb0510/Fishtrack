from contextlib import asynccontextmanager
import logging
import os
from pathlib import Path
import secrets
import tempfile
from typing import AsyncIterator

from fastapi import Depends, FastAPI, Header, HTTPException
from pydantic import BaseModel, Field

from browser_preview import BrowserPreview
from model_loader import ModelLoader
from vast_transfer import RemoteTransferError, download_r2_object, upload_r2_object
from video_processor import IncompleteVideoError, InvalidProcessingPath, VideoProcessingCancelled, VideoProcessingError, VideoProcessor


logger = logging.getLogger(__name__)
PROJECT_DIRECTORY = Path(__file__).resolve().parents[1]
PRIVATE_STORAGE_DIRECTORY = Path(
    os.getenv("FISHTRACK_PRIVATE_STORAGE", str(PROJECT_DIRECTORY / "storage" / "app" / "private"))
)


model_loader = ModelLoader()
video_processor = VideoProcessor(model_loader, PRIVATE_STORAGE_DIRECTORY)
browser_preview = BrowserPreview(PRIVATE_STORAGE_DIRECTORY)


class ProcessVideoRequest(BaseModel):
    video_path: str = Field(min_length=1, max_length=1024)
    annotated_video_path: str = Field(min_length=1, max_length=1024)
    detections_path: str = Field(min_length=1, max_length=1024)
    confidence_threshold: float | None = Field(default=None, ge=0.0, le=1.0)


class BrowserPreviewRequest(BaseModel):
    video_path: str = Field(min_length=1, max_length=1024)


class ProcessRemoteVideoRequest(BaseModel):
    job_id: int = Field(ge=1)
    source_url: str = Field(min_length=1, max_length=8192)
    source_extension: str = Field(pattern=r"^\.(avi|mkv|mov|mp4|webm)$")
    annotated_video_path: str = Field(min_length=1, max_length=1024)
    annotated_upload_url: str = Field(min_length=1, max_length=8192)
    annotated_upload_headers: dict[str, str] = Field(default_factory=dict)
    detections_path: str = Field(min_length=1, max_length=1024)
    detections_upload_url: str = Field(min_length=1, max_length=8192)
    detections_upload_headers: dict[str, str] = Field(default_factory=dict)
    confidence_threshold: float | None = Field(default=None, ge=0.0, le=1.0)


@asynccontextmanager
async def lifespan(_: FastAPI) -> AsyncIterator[None]:
    model_loader.load()
    yield


app = FastAPI(
    title="FishTrack Processing Service",
    version="1.0.0",
    docs_url=None,
    redoc_url=None,
    lifespan=lifespan,
)


def require_vast_token(authorization: str | None = Header(default=None)) -> None:
    expected_token = os.getenv("FISHTRACK_VAST_TOKEN", "")
    expected_authorization = f"Bearer {expected_token}"
    if (
        not expected_token
        or not authorization
        or not secrets.compare_digest(authorization, expected_authorization)
    ):
        raise HTTPException(status_code=401, detail="Unauthorized.")


def require_service_access(authorization: str | None = Header(default=None)) -> None:
    if os.getenv("FISHTRACK_VAST_TOKEN"):
        require_vast_token(authorization)


@app.get("/health")
def health_check() -> dict[str, str]:
    return {
        "status": "ok",
        "service": "fishtrack-python",
        "api_version": "1",
    }


@app.get("/model/status", dependencies=[Depends(require_service_access)])
def model_status() -> dict[str, object]:
    return model_loader.status()


@app.post('/video-preview', dependencies=[Depends(require_service_access)])
def prepare_video_preview(request: BrowserPreviewRequest) -> dict[str, str]:
    try:
        return {'status': browser_preview.prepare(request.video_path)}
    except (ValueError, OSError) as exception:
        raise HTTPException(status_code=400, detail='The source video could not be opened.') from exception


@app.post("/process", dependencies=[Depends(require_service_access)])
def process_video(request: ProcessVideoRequest) -> dict[str, object]:
    if model_loader.model is None:
        raise HTTPException(
            status_code=503,
            detail="The configured model is not loaded.",
        )

    try:
        return video_processor.process(
            video_path=request.video_path,
            annotated_video_path=request.annotated_video_path,
            detections_path=request.detections_path,
            confidence_threshold=request.confidence_threshold,
        )
    except InvalidProcessingPath as exception:
        raise HTTPException(status_code=400, detail=str(exception)) from exception
    except VideoProcessingCancelled as exception:
        raise HTTPException(status_code=409, detail=str(exception)) from exception
    except IncompleteVideoError as exception:
        logger.warning("Incomplete source footage: %s", exception)
        raise HTTPException(status_code=422, detail={"code": "incomplete_video"}) from exception
    except Exception as exception:
        cause = exception.__cause__ or exception
        message = str(cause).lower()
        if isinstance(cause, MemoryError) or (
            isinstance(cause, RuntimeError)
            and ("out of memory" in message or "not enough memory" in message)
        ):
            logger.exception("Video analysis exhausted available memory.")
            raise HTTPException(
                status_code=503,
                detail={"code": "analysis_memory_exhausted"},
            ) from exception

        if isinstance(exception, VideoProcessingError):
            raise HTTPException(status_code=422, detail=str(exception)) from exception

        logger.exception("Video processing failed unexpectedly.")
        raise HTTPException(
            status_code=500,
            detail="Video processing failed. Check the Python service logs.",
        ) from exception


@app.post("/process-remote", dependencies=[Depends(require_vast_token)])
def process_remote_video(request: ProcessRemoteVideoRequest) -> dict[str, object]:
    if model_loader.model is None:
        raise HTTPException(status_code=503, detail="The configured model is not loaded.")

    expected_annotated_path = f"processing/jobs/{request.job_id}/annotated.webm"
    expected_detections_path = f"processing/jobs/{request.job_id}/detections.jsonl"
    if (
        request.annotated_video_path != expected_annotated_path
        or request.detections_path != expected_detections_path
    ):
        raise HTTPException(status_code=400, detail="The output paths are invalid.")

    source_directory = PRIVATE_STORAGE_DIRECTORY / "videos" / "vast"
    source_directory.mkdir(parents=True, exist_ok=True)

    try:
        with tempfile.TemporaryDirectory(prefix=f"job-{request.job_id}-", dir=source_directory) as temporary_directory:
            source_path = Path(temporary_directory) / f"source{request.source_extension}"
            source_relative_path = source_path.relative_to(PRIVATE_STORAGE_DIRECTORY).as_posix()
            download_r2_object(request.source_url, source_path)

            result = video_processor.process(
                video_path=source_relative_path,
                annotated_video_path=request.annotated_video_path,
                detections_path=request.detections_path,
                confidence_threshold=request.confidence_threshold,
            )
            annotated_path = PRIVATE_STORAGE_DIRECTORY / request.annotated_video_path
            detections_path = PRIVATE_STORAGE_DIRECTORY / request.detections_path
            upload_r2_object(request.annotated_upload_url, annotated_path, request.annotated_upload_headers)
            upload_r2_object(request.detections_upload_url, detections_path, request.detections_upload_headers)

            return result
    except RemoteTransferError as exception:
        logger.warning("Could not transfer a remote analysis file for job %s.", request.job_id)
        raise HTTPException(status_code=502, detail={"code": "remote_transfer_failed"}) from exception
    except InvalidProcessingPath as exception:
        raise HTTPException(status_code=400, detail="The analysis file paths are invalid.") from exception
    except VideoProcessingCancelled as exception:
        raise HTTPException(status_code=409, detail=str(exception)) from exception
    except IncompleteVideoError as exception:
        logger.warning("Incomplete source footage: %s", exception)
        raise HTTPException(status_code=422, detail={"code": "incomplete_video"}) from exception
    except Exception as exception:
        cause = exception.__cause__ or exception
        message = str(cause).lower()
        if isinstance(cause, MemoryError) or (
            isinstance(cause, RuntimeError)
            and ("out of memory" in message or "not enough memory" in message)
        ):
            logger.exception("Remote video analysis exhausted available memory.")
            raise HTTPException(status_code=503, detail={"code": "analysis_memory_exhausted"}) from exception

        if isinstance(exception, VideoProcessingError):
            raise HTTPException(status_code=422, detail=str(exception)) from exception

        logger.exception("Remote video processing failed unexpectedly.")
        raise HTTPException(status_code=500, detail="Remote video processing failed.") from exception
    finally:
        (PRIVATE_STORAGE_DIRECTORY / expected_annotated_path).unlink(missing_ok=True)
        (PRIVATE_STORAGE_DIRECTORY / expected_detections_path).unlink(missing_ok=True)
        (PRIVATE_STORAGE_DIRECTORY / "processing" / "jobs" / str(request.job_id) / "cancel.requested").unlink(missing_ok=True)


@app.post("/cancel/{job_id}", dependencies=[Depends(require_vast_token)])
def cancel_remote_video(job_id: int) -> dict[str, str]:
    if job_id < 1:
        raise HTTPException(status_code=400, detail="The job ID is invalid.")

    processing_directory = PRIVATE_STORAGE_DIRECTORY / "processing" / "jobs" / str(job_id)
    processing_directory.mkdir(parents=True, exist_ok=True)
    (processing_directory / "cancel.requested").touch()

    return {"status": "cancellation_requested"}
