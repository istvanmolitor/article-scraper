from collections.abc import AsyncIterator
from contextlib import asynccontextmanager

import spacy
from fastapi import FastAPI

from app.config import settings
from app.pipelines import face_detector
from app.routers import faces, text_analysis


@asynccontextmanager
async def lifespan(app: FastAPI) -> AsyncIterator[None]:
    app.state.hu_nlp = spacy.load(settings.hungarian_model)
    app.state.face_net = face_detector.load_net()
    yield


app = FastAPI(lifespan=lifespan)
app.include_router(text_analysis.router)
app.include_router(faces.router)


@app.get("/health")
def health() -> dict[str, str]:
    return {"status": "ok"}
