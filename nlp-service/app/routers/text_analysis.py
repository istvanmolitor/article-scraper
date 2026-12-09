from fastapi import APIRouter, Request

from app.pipelines import hungarian, language_detector
from app.schemas import AnalyzeRequest, AnalyzeResponse

router = APIRouter(prefix="/v1")

SUPPORTED_ANALYSIS_LANGUAGES = {"hu"}


@router.post("/analyze", response_model=AnalyzeResponse)
def analyze(payload: AnalyzeRequest, request: Request) -> AnalyzeResponse:
    language, confidence = language_detector.detect(payload.text)

    analysis = None
    if language in SUPPORTED_ANALYSIS_LANGUAGES:
        analysis = hungarian.analyze(request.app.state.hu_nlp, payload.text)

    return AnalyzeResponse(
        language=language,
        language_confidence=confidence,
        analysis=analysis,
    )
