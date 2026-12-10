from contextlib import asynccontextmanager
import logging
import os
from pathlib import Path
from typing import AsyncIterator

from fastapi import FastAPI, HTTPException
from pydantic import BaseModel, Field

from browser_preview import BrowserPreview
from model_loader import ModelLoader
from roboflow_processor import RoboflowVideoProcessor
from video_processor import IncompleteVideoError, InvalidProcessingPath, VideoProcessingCancelled, VideoProcessingError, VideoProcessor


logger = logging.getLogger(__name__)
PROJECT_DIRECTORY = Path(__file__).resolve().parents[1]
PRIVATE_STORAGE_DIRECTORY = Path(
    os.getenv("FISHTRACK_PRIVATE_STORAGE", str(PROJECT_DIRECTORY / "storage" / "app" / "private"))
)


model_loader = ModelLoader()
video_processor = (
    RoboflowVideoProcessor(model_loader, PRIVATE_STORAGE_DIRECTORY)
    if model_loader.roboflow_enabled
    else VideoProcessor(model_loader, PRIVATE_STORAGE_DIRECTORY)
)
browser_preview = BrowserPreview(PRIVATE_STORAGE_DIRECTORY)


class ProcessVideoRequest(BaseModel):
    video_path: str = Field(min_length=1, max_length=1024)
    annotated_video_path: str = Field(min_length=1, max_length=1024)
    detections_path: str = Field(min_length=1, max_length=1024)
    confidence_threshold: float | None = Field(default=None, ge=0.0, le=1.0)


class BrowserPreviewRequest(BaseModel):
    video_path: str = Field(min_length=1, max_length=1024)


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


@app.get("/health")
def health_check() -> dict[str, str]:
    return {
        "status": "ok",
        "service": "fishtrack-python",
        "api_version": "1",
    }


@app.get("/model/status")
def model_status() -> dict[str, object]:
    return model_loader.status()


@app.post('/video-preview')
def prepare_video_preview(request: BrowserPreviewRequest) -> dict[str, str]:
    try:
        return {'status': browser_preview.prepare(request.video_path)}
    except (ValueError, OSError) as exception:
        raise HTTPException(status_code=400, detail='The source video could not be opened.') from exception


@app.post("/process")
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
