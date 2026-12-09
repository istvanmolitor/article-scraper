from pydantic import BaseModel


class AnalyzeRequest(BaseModel):
    text: str
    article_id: int | None = None


class Entity(BaseModel):
    text: str
    label: str
    count: int


class Keyword(BaseModel):
    lemma: str
    count: int


class Analysis(BaseModel):
    entities: list[Entity]
    keywords: list[Keyword]
    model: str
    pipeline_version: str


class AnalyzeResponse(BaseModel):
    language: str
    language_confidence: float
    analysis: Analysis | None


class DetectFacesRequest(BaseModel):
    image_base64: str


class FaceImage(BaseModel):
    image_base64: str


class DetectFacesResponse(BaseModel):
    has_face: bool
    faces: list[FaceImage]
